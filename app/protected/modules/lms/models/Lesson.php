<?php

namespace humhub\modules\lms\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * A lesson of a course.
 *
 * A lesson may end with an optional knowledge check: a single question with
 * multiple options. The student has to pick the right option to complete the
 * lesson; lessons without a check are completed directly.
 *
 * @property int $id
 * @property int $course_id
 * @property string $title
 * @property string|null $module_title
 * @property string $summary
 * @property string|null $video_url
 * @property string|null $video_poster
 * @property string|null $content
 * @property int $duration_minutes
 * @property int $position
 * @property string|null $check_question
 * @property string|null $check_options JSON encoded list of options
 * @property int|null $check_answer 1-based index of the correct option
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read Course $course
 */
class Lesson extends ActiveRecord
{
    /**
     * @var string one option per line, used by the management form.
     */
    public $check_options_text = '';

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'lms_lesson';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 180],
            [['module_title'], 'trim'],
            [['module_title'], 'default', 'value' => null],
            [['module_title'], 'string', 'max' => 140],
            [['summary'], 'string', 'max' => 300],
            [['video_url', 'video_poster', 'live_url'], 'trim'],
            [['video_url', 'video_poster', 'live_url', 'live_scheduled_at'], 'default', 'value' => null],
            [['video_url', 'video_poster', 'live_url'], 'string', 'max' => 500],
            [['live_scheduled_at'], 'string', 'max' => 40],
            [['video_url'], 'validateVideoUrl'],
            [['video_poster'], 'validatePosterUrl'],
            [['live_url'], 'validateLiveUrl'],
            [['content'], 'string', 'max' => 20000],
            [['check_question'], 'string', 'max' => 300],
            [['duration_minutes', 'position'], 'integer', 'min' => 0, 'max' => 10000],
            [['check_answer'], 'integer', 'min' => 1, 'max' => 20],
            [['check_options_text'], 'validateCheck'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'title' => 'Título da aula',
            'module_title' => 'Módulo / Etapa (opcional)',
            'summary' => 'Resumo',
            'video_url' => 'Vídeo da aula (link ou arquivo)',
            'video_poster' => 'Capa do vídeo (opcional)',
            'live_url' => 'Link da aula ao vivo (Meet, Zoom, Talk, YouTube Live...)',
            'live_scheduled_at' => 'Data e horário da aula ao vivo (opcional)',
            'content' => 'Conteúdo',
            'duration_minutes' => 'Duração (minutos)',
            'check_question' => 'Pergunta de verificação',
            'check_options_text' => 'Alternativas (uma por linha)',
            'check_answer' => 'Alternativa correta',
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        $rawVideo = trim((string)$this->video_url);
        if ($rawVideo !== '' && preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $rawVideo, $matches)) {
            $rawVideo = trim($matches[1]);
        }
        $this->video_url = $rawVideo !== '' ? $rawVideo : null;

        $rawPoster = trim((string)$this->video_poster);
        $this->video_poster = $rawPoster !== '' ? $rawPoster : null;

        $rawLive = trim((string)$this->live_url);
        if ($rawLive !== '' && !preg_match('#^https?://#i', $rawLive)) {
            $rawLive = 'https://' . $rawLive;
        }
        $this->live_url = $rawLive !== '' ? $rawLive : null;

        $rawSched = trim((string)$this->live_scheduled_at);
        $this->live_scheduled_at = $rawSched !== '' ? $rawSched : null;

        $this->check_options_text = trim((string)$this->check_options_text);

        if ($this->check_options_text === '') {
            $this->check_options = null;
            $this->check_question = null;
            $this->check_answer = null;
        } else {
            $this->check_options = Json::encode($this->parseOptions($this->check_options_text));
        }

        return parent::beforeValidate();
    }

    /**
     * @inheritdoc
     */
    public function afterFind()
    {
        parent::afterFind();
        $this->check_options_text = implode("\n", $this->getCheckOptions());
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $now = time();

        if ($insert) {
            $this->created_at = $this->created_at ?: $now;

            if (!$this->position) {
                $this->position = static::nextPosition((int)$this->course_id);
            }
        }

        $this->updated_at = $now;

        return true;
    }

    /**
     * @return ActiveQuery
     */
    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getCompletions()
    {
        return $this->hasMany(LessonCompletion::class, ['lesson_id' => 'id']);
    }

    /**
     * @return string[]
     */
    public function getCheckOptions(): array
    {
        if (empty($this->check_options)) {
            return [];
        }

        try {
            $decoded = Json::decode($this->check_options);
        } catch (\Throwable $e) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($option) {
            return trim((string)$option);
        }, $decoded), static function ($option) {
            return $option !== '';
        }));
    }

    /**
     * @param string[] $options
     */
    public function setCheckOptions(array $options): void
    {
        $this->check_options_text = implode("\n", $options);
    }

    /**
     * @return string[]
     */
    private function parseOptions(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $options = [];

        foreach ($lines as $line) {
            $line = trim((string)$line);

            if ($line !== '') {
                $options[] = mb_substr($line, 0, 300);
            }
        }

        return array_values(array_unique($options));
    }

    /**
     * A valid check needs a question, at least two options and an answer that
     * points to one of them.
     */
    public function validateCheck($attribute)
    {
        $question = trim((string)$this->check_question);

        if ($question === '' && $this->check_options_text === '') {
            return;
        }

        if ($question === '') {
            $this->addError($attribute, 'Informe a pergunta de verificação ou remova as alternativas.');
            return;
        }

        $options = $this->getCheckOptions();

        if (count($options) < 2) {
            $this->addError($attribute, 'Informe pelo menos duas alternativas.');
            return;
        }

        $answer = (int)$this->check_answer;

        if ($answer < 1 || $answer > count($options)) {
            $this->addError('check_answer', 'Escolha uma alternativa correta válida.');
        }
    }

    public function hasCheck(): bool
    {
        return trim((string)$this->check_question) !== ''
            && count($this->getCheckOptions()) >= 2
            && (int)$this->check_answer >= 1
            && (int)$this->check_answer <= count($this->getCheckOptions());
    }

    public function validateVideoUrl($attribute): void
    {
        $value = trim((string)$this->$attribute);

        if ($value === '') {
            return;
        }

        if (preg_match('#^/uploads/(?:lms/videos|drive)/[A-Za-z0-9._-]+$#', $value) && !str_contains($value, '..')) {
            return;
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return;
            }
        }

        $this->addError(
            $attribute,
            'Informe um link de vídeo válido (YouTube, Vimeo, Loom, Google Drive ou MP4/WebM) ou envie um arquivo.'
        );
    }

    public function validatePosterUrl($attribute): void
    {
        $value = trim((string)$this->$attribute);

        if ($value === '') {
            return;
        }

        if (preg_match('#^/uploads/(?:lms/posters|drive)/[A-Za-z0-9._-]+$#', $value) && !str_contains($value, '..')) {
            return;
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return;
            }
        }

        $this->addError($attribute, 'Informe uma URL de imagem válida ou envie uma capa.');
    }

    public function validateLiveUrl($attribute): void
    {
        $value = trim((string)$this->$attribute);
        if ($value === '') {
            return;
        }
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return;
            }
        }
        $this->addError($attribute, 'Informe um link válido para a aula ao vivo (Google Meet, Zoom, Nextcloud Talk, YouTube Live, etc.).');
    }

    public function hasLiveLink(): bool
    {
        return trim((string)$this->live_url) !== '' && filter_var($this->live_url, FILTER_VALIDATE_URL) !== false;
    }

    public function getLivePlatformLabel(): string
    {
        $host = strtolower((string)parse_url((string)$this->live_url, PHP_URL_HOST));
        if (str_contains($host, 'meet.google.com')) {
            return 'Google Meet';
        }
        if (str_contains($host, 'zoom.us')) {
            return 'Zoom';
        }
        if (str_contains($host, 'teams.microsoft.com') || str_contains($host, 'teams.live.com')) {
            return 'Microsoft Teams';
        }
        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            return 'YouTube Live';
        }
        if (str_contains($host, 'meet.jit.si') || str_contains($host, 'jitsi')) {
            return 'Jitsi Meet';
        }
        if (str_contains($host, 'nextcloud') || str_contains((string)$this->live_url, '/call/')) {
            return 'Nextcloud Talk';
        }
        return 'Sala ao vivo';
    }

    public function getLiveScheduledLabel(): ?string
    {
        $raw = trim((string)$this->live_scheduled_at);
        if ($raw === '') {
            return null;
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('d/m/Y \à\s H:i', $ts) : $raw;
    }

    public function hasVideo(): bool
    {
        return $this->getVideoSpec() !== null;
    }

    public function isLocalVideo(): bool
    {
        return is_string($this->video_url)
            && (str_starts_with($this->video_url, '/uploads/lms/videos/') || str_starts_with($this->video_url, '/uploads/drive/'));
    }

    /**
     * Resolves this lesson's video into a renderable specification.
     *
     * @return array{type:string,src:string,mime:?string,provider:string,providerLabel:string,providerIcon:string,originalUrl:string}|null
     */
    public function getVideoSpec(): ?array
    {
        return static::resolveVideoSpec($this->video_url);
    }

    /**
     * Resolves a raw video URL or uploaded local path into a normalized
     * HTML5 video or iframe embed specification.
     *
     * @return array{type:string,src:string,mime:?string,provider:string,providerLabel:string,providerIcon:string,originalUrl:string}|null
     */
    public static function resolveVideoSpec(?string $rawUrl): ?array
    {
        $url = trim((string)$rawUrl);

        if ($url === '') {
            return null;
        }

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $url, $iframeMatch)) {
            $url = trim($iframeMatch[1]);
        }

        // Local uploaded video file (LMS upload or Drive file)
        if (preg_match('#^/uploads/(?:lms/videos|drive)/[A-Za-z0-9._-]+$#', $url) && !str_contains($url, '..')) {
            $ext = strtolower((string)pathinfo($url, PATHINFO_EXTENSION));
            $fromDrive = str_starts_with($url, '/uploads/drive/');
            return [
                'type' => 'html5',
                'src' => $url,
                'mime' => static::videoMimeForExtension($ext),
                'provider' => $fromDrive ? 'drive' : 'upload',
                'providerLabel' => $fromDrive ? 'Arquivos (Drive)' : 'Vídeo enviado',
                'providerIcon' => $fromDrive ? 'fa-folder-open-o' : 'fa-film',
                'originalUrl' => $url,
            ];
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string)($parts['host'] ?? ''));
        $path = (string)($parts['path'] ?? '');
        $query = [];

        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        // Direct HTML5 video URL
        $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'], true)) {
            return [
                'type' => 'html5',
                'src' => $url,
                'mime' => static::videoMimeForExtension($ext),
                'provider' => 'file',
                'providerLabel' => 'Vídeo direto',
                'providerIcon' => 'fa-play-circle',
                'originalUrl' => $url,
            ];
        }

        // YouTube
        if (preg_match('/^(?:www\.|m\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)$/', $host)) {
            $videoId = null;

            if ($host === 'youtu.be' || str_ends_with($host, '.youtu.be')) {
                if (preg_match('#^/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
                    $videoId = $m[1];
                }
            } elseif (!empty($query['v']) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string)$query['v'])) {
                $videoId = (string)$query['v'];
            } elseif (preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
                $videoId = $m[1];
            }

            if ($videoId !== null) {
                $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $videoId . '?rel=0';
                $startSeconds = static::parseStartSeconds((string)($query['start'] ?? ($query['t'] ?? '')));
                if ($startSeconds > 0) {
                    $embedUrl .= '&start=' . $startSeconds;
                }

                return [
                    'type' => 'iframe',
                    'src' => $embedUrl,
                    'mime' => null,
                    'provider' => 'youtube',
                    'providerLabel' => 'YouTube',
                    'providerIcon' => 'fa-youtube-play',
                    'originalUrl' => $url,
                ];
            }
        }

        // Vimeo
        if (preg_match('/^(?:www\.|player\.)?vimeo\.com$/', $host)) {
            if (preg_match('#^/(?:video/|channels/[^/]+/|groups/[^/]+/videos/|album/\d+/video/|manage/videos/)?(\d+)(?:/([A-Za-z0-9]+))?#', $path, $m)) {
                $videoId = $m[1];
                $hash = !empty($m[2]) ? $m[2] : (isset($query['h']) ? preg_replace('/[^A-Za-z0-9]/', '', (string)$query['h']) : '');
                $embedUrl = 'https://player.vimeo.com/video/' . $videoId . ($hash !== '' ? '?h=' . $hash : '');

                return [
                    'type' => 'iframe',
                    'src' => $embedUrl,
                    'mime' => null,
                    'provider' => 'vimeo',
                    'providerLabel' => 'Vimeo',
                    'providerIcon' => 'fa-vimeo',
                    'originalUrl' => $url,
                ];
            }
        }

        // Loom
        if (preg_match('/^(?:www\.)?loom\.com$/', $host)) {
            if (preg_match('#^/(?:share|embed)/([A-Za-z0-9]+)#', $path, $m)) {
                return [
                    'type' => 'iframe',
                    'src' => 'https://www.loom.com/embed/' . $m[1],
                    'mime' => null,
                    'provider' => 'loom',
                    'providerLabel' => 'Loom',
                    'providerIcon' => 'fa-video-camera',
                    'originalUrl' => $url,
                ];
            }
        }

        // Google Drive
        if ($host === 'drive.google.com') {
            $driveId = null;
            if (preg_match('#^/file/d/([A-Za-z0-9_-]+)#', $path, $m)) {
                $driveId = $m[1];
            } elseif (!empty($query['id']) && preg_match('/^[A-Za-z0-9_-]+$/', (string)$query['id'])) {
                $driveId = (string)$query['id'];
            }

            if ($driveId !== null) {
                return [
                    'type' => 'iframe',
                    'src' => 'https://drive.google.com/file/d/' . $driveId . '/preview',
                    'mime' => null,
                    'provider' => 'gdrive',
                    'providerLabel' => 'Google Drive',
                    'providerIcon' => 'fa-play-circle',
                    'originalUrl' => $url,
                ];
            }
        }

        // Generic external embed URL (Panda Video, Bunny Stream, Wistia, Hotmart, etc.)
        return [
            'type' => 'iframe',
            'src' => $url,
            'mime' => null,
            'provider' => 'embed',
            'providerLabel' => 'Vídeo incorporado',
            'providerIcon' => 'fa-play-circle',
            'originalUrl' => $url,
        ];
    }

    private static function videoMimeForExtension(string $ext): ?string
    {
        return match ($ext) {
            'mp4', 'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'ogg', 'ogv' => 'video/ogg',
            'mov' => 'video/mp4',
            default => null,
        };
    }

    private static function parseStartSeconds(string $raw): int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0;
        }
        if (ctype_digit($raw)) {
            return (int)$raw;
        }
        if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/i', $raw, $m)) {
            $hours = (int)($m[1] ?? 0);
            $minutes = (int)($m[2] ?? 0);
            $seconds = (int)($m[3] ?? 0);
            return ($hours * 3600) + ($minutes * 60) + $seconds;
        }
        return 0;
    }

    public function isAnswerCorrect(int $answer): bool
    {
        return $this->hasCheck() && $answer === (int)$this->check_answer;
    }

    public function getDurationLabel(): string
    {
        return Course::formatMinutes((int)$this->duration_minutes);
    }

    public function getUrl($absolute = false): string
    {
        return Url::to([
            '/lms/default/lesson',
            'id' => $this->course_id,
            'lessonId' => $this->id,
        ], $absolute);
    }

    public function canManage(?User $user = null): bool
    {
        $course = $this->course;

        return $course !== null && $course->canManage($user);
    }

    /**
     * @return Lesson[] lessons of the same course ordered by position
     */
    public function siblings(): array
    {
        return static::find()
            ->where(['course_id' => (int)$this->course_id])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    public function getPreviousLesson(): ?self
    {
        $previous = null;

        foreach ($this->siblings() as $lesson) {
            if ((int)$lesson->id === (int)$this->id) {
                return $previous;
            }

            $previous = $lesson;
        }

        return null;
    }

    public function getNextLesson(): ?self
    {
        $found = false;

        foreach ($this->siblings() as $lesson) {
            if ($found) {
                return $lesson;
            }

            if ((int)$lesson->id === (int)$this->id) {
                $found = true;
            }
        }

        return null;
    }

    public function getPositionNumber(): int
    {
        $number = 0;

        foreach ($this->siblings() as $index => $lesson) {
            if ((int)$lesson->id === (int)$this->id) {
                return $index + 1;
            }

            $number = $index + 1;
        }

        return $number;
    }

    public static function nextPosition(int $courseId): int
    {
        return (int)static::find()
            ->where(['course_id' => $courseId])
            ->max('position') + 1;
    }

    /**
     * Swaps this lesson with its previous or next sibling.
     */
    public function move(string $direction): bool
    {
        $siblings = $this->siblings();
        $index = null;

        foreach ($siblings as $position => $lesson) {
            if ((int)$lesson->id === (int)$this->id) {
                $index = $position;
                break;
            }
        }

        if ($index === null) {
            return false;
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if (!isset($siblings[$targetIndex])) {
            return false;
        }

        $target = $siblings[$targetIndex];

        // Normalize positions before swapping so gaps or duplicate values do
        // not break the order.
        foreach ($siblings as $position => $lesson) {
            $lesson->position = $position + 1;
            $lesson->save(false);
        }

        $this->position = $targetIndex + 1;
        $target->position = $index + 1;

        $this->save(false);
        $target->save(false);

        return true;
    }
}
