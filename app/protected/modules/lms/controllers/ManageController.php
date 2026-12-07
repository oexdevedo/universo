<?php

namespace humhub\modules\lms\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\lms\Module;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\CourseShare;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\lms\models\Lesson;
use humhub\modules\lms\models\LessonCompletion;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Course and lesson management. Administrators can manage every course;
 * instructors can manage the courses assigned to them.
 */
class ManageController extends Controller
{
    public $subLayout = '@lms/views/_layout';

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;

        $query = Course::find()
            ->with(['instructor', 'lessons'])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);

        if (!$user->isSystemAdmin()) {
            $query->andWhere(['instructor_id' => (int)$user->id]);
        }

        $courses = $query->all();

        $this->view->setPageTitle('Gerenciar cursos');

        return $this->render('index', [
            'courses' => $courses,
            'isAdmin' => $user->isSystemAdmin(),
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
        ]);
    }

    public function actionCreate()
    {
        $user = Yii::$app->user->identity;

        if (!$user->isSystemAdmin()) {
            throw new ForbiddenHttpException('Somente administradores podem criar cursos.');
        }

        $course = new Course();
        $course->instructor_id = (int)$user->id;
        $course->category = 'organizacao_financeira';
        $course->level = Course::LEVEL_BEGINNER;
        $course->status = Course::STATUS_PUBLISHED;

        if ($course->load(Yii::$app->request->post()) && $course->save()) {
            return $this->redirect(['lessons', 'id' => $course->id, 'created' => '1']);
        }

        $this->view->setPageTitle('Novo curso');

        return $this->render('create', [
            'course' => $course,
            'instructors' => Course::instructorOptions(),
            'isAdmin' => true,
        ]);
    }

    public function actionUpdate($id)
    {
        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);
        $this->requireManage($course);

        if ($course->load(Yii::$app->request->post())) {
            if (!$user->isSystemAdmin()) {
                $course->instructor_id = (int)$user->id;
            }

            if ($course->save()) {
                return $this->redirect(['update', 'id' => $course->id, 'updated' => '1']);
            }
        }

        $this->view->setPageTitle('Editar curso');

        return $this->render('update', [
            'course' => $course,
            'instructors' => Course::instructorOptions(),
            'isAdmin' => $user->isSystemAdmin(),
            'updated' => Yii::$app->request->get('updated') === '1',
        ]);
    }

    public function actionDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para excluir o curso.');
        }

        $course = $this->findCourse((int)$id);
        $this->requireManage($course);

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $lessonIds = Lesson::find()
                ->select('id')
                ->where(['course_id' => (int)$course->id])
                ->column();

            if (!empty($lessonIds)) {
                LessonCompletion::deleteAll(['lesson_id' => $lessonIds]);
            }

            Enrollment::deleteAll(['course_id' => (int)$course->id]);
            Lesson::deleteAll(['course_id' => (int)$course->id]);
            $course->delete();

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return $this->redirect(['index', 'deleted' => '1']);
    }

    public function actionLessons($id)
    {
        $course = $this->findCourse((int)$id);
        $this->requireManage($course);

        $lessons = $course->getLessons()->all();
        $completedCounts = [];

        if (!empty($lessons)) {
            $rows = LessonCompletion::find()
                ->select(['lesson_id', 'total' => 'count(*)'])
                ->where(['lesson_id' => array_map(static fn(Lesson $lesson) => (int)$lesson->id, $lessons)])
                ->groupBy('lesson_id')
                ->asArray()
                ->all();

            foreach ($rows as $row) {
                $completedCounts[(int)$row['lesson_id']] = (int)$row['total'];
            }
        }

        $this->view->setPageTitle('Aulas — ' . $course->title);

        return $this->render('lessons', [
            'course' => $course,
            'lessons' => $lessons,
            'completedCounts' => $completedCounts,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
            'moved' => Yii::$app->request->get('moved') === '1',
        ]);
    }

    public function actionLessonCreate($id)
    {
        $course = $this->findCourse((int)$id);
        $this->requireManage($course);

        $lesson = new Lesson();
        $lesson->course_id = (int)$course->id;
        $lesson->duration_minutes = 10;

        if ($lesson->load(Yii::$app->request->post()) && $lesson->save()) {
            return $this->redirect(['lessons', 'id' => $course->id, 'created' => '1']);
        }

        $this->view->setPageTitle('Nova aula — ' . $course->title);

        return $this->render('lesson-create', [
            'course' => $course,
            'lesson' => $lesson,
        ]);
    }

    public function actionLessonUpdate($lessonId)
    {
        $lesson = $this->findLesson((int)$lessonId);
        $course = $lesson->course;

        if ($course === null) {
            throw new NotFoundHttpException('Curso da aula não encontrado.');
        }

        $this->requireManage($course);

        if ($lesson->load(Yii::$app->request->post()) && $lesson->save()) {
            return $this->redirect(['lessons', 'id' => $course->id, 'updated' => '1']);
        }

        $this->view->setPageTitle('Editar aula — ' . $course->title);

        return $this->render('lesson-update', [
            'course' => $course,
            'lesson' => $lesson,
        ]);
    }

    public function actionLessonDelete($lessonId)
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para excluir a aula.');
        }

        $lesson = $this->findLesson((int)$lessonId);
        $course = $lesson->course;

        if ($course === null) {
            throw new NotFoundHttpException('Curso da aula não encontrado.');
        }

        $this->requireManage($course);

        $courseId = (int)$course->id;
        $videoUrl = $lesson->video_url;
        $posterUrl = $lesson->video_poster;

        $transaction = Yii::$app->db->beginTransaction();

        try {
            LessonCompletion::deleteAll(['lesson_id' => (int)$lesson->id]);
            $lesson->delete();
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        $this->cleanupUnusedMedia($videoUrl, $posterUrl);

        return $this->redirect(['lessons', 'id' => $courseId, 'deleted' => '1']);
    }

    public function actionUploadVideo()
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para enviar vídeos.');
        }

        Yii::$app->response->format = Response::FORMAT_JSON;
        $this->requireCanManageUpload((int)Yii::$app->request->post('course_id', 0));

        $file = UploadedFile::getInstanceByName('video');

        if ($file === null) {
            $rawError = (int)($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($rawError === UPLOAD_ERR_INI_SIZE || $rawError === UPLOAD_ERR_FORM_SIZE) {
                return ['ok' => false, 'error' => 'O vídeo excede o tamanho máximo permitido pelo servidor (250 MB).'];
            }
            return ['ok' => false, 'error' => 'Nenhum arquivo de vídeo foi recebido.'];
        }

        if ($file->hasError) {
            return ['ok' => false, 'error' => $this->describeUploadError((int)$file->error)];
        }

        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, Module::ALLOWED_VIDEO_EXTENSIONS, true)) {
            return [
                'ok' => false,
                'error' => 'Formato não suportado. Use MP4, WebM, OGG, MOV ou M4V.',
            ];
        }

        if ($file->size <= 0 || $file->size > Module::MAX_VIDEO_BYTES) {
            return [
                'ok' => false,
                'error' => 'O arquivo deve ter entre 1 byte e 250 MB.',
            ];
        }

        $mime = $this->detectMimeType($file->tempName);
        if ($this->isForbiddenMime($mime)) {
            return [
                'ok' => false,
                'error' => 'Tipo de arquivo inválido para vídeo.',
            ];
        }

        $targetDir = Module::getVideoUploadPath();
        FileHelper::createDirectory($targetDir, 0775, true);

        $filename = 'vid_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($targetPath)) {
            return ['ok' => false, 'error' => 'Não foi possível salvar o vídeo no servidor.'];
        }

        @chmod($targetPath, 0664);

        $publicUrl = Module::getVideoUploadUrlPrefix() . $filename;

        return [
            'ok' => true,
            'url' => $publicUrl,
            'filename' => $file->name,
            'size' => (int)$file->size,
            'spec' => Lesson::resolveVideoSpec($publicUrl),
        ];
    }

    public function actionUploadPoster()
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para enviar a capa.');
        }

        Yii::$app->response->format = Response::FORMAT_JSON;
        $this->requireCanManageUpload((int)Yii::$app->request->post('course_id', 0));

        $file = UploadedFile::getInstanceByName('poster');

        if ($file === null) {
            return ['ok' => false, 'error' => 'Nenhuma imagem foi recebida.'];
        }

        if ($file->hasError) {
            return ['ok' => false, 'error' => $this->describeUploadError((int)$file->error)];
        }

        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, Module::ALLOWED_POSTER_EXTENSIONS, true)) {
            return ['ok' => false, 'error' => 'Formato de capa inválido. Use JPG, PNG, WebP ou GIF.'];
        }

        if ($file->size <= 0 || $file->size > Module::MAX_POSTER_BYTES) {
            return ['ok' => false, 'error' => 'A imagem de capa deve ter até 8 MB.'];
        }

        if (@getimagesize($file->tempName) === false) {
            return ['ok' => false, 'error' => 'O arquivo enviado não é uma imagem válida.'];
        }

        $targetDir = Module::getPosterUploadPath();
        FileHelper::createDirectory($targetDir, 0775, true);

        $filename = 'poster_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($targetPath)) {
            return ['ok' => false, 'error' => 'Não foi possível salvar a imagem de capa.'];
        }

        @chmod($targetPath, 0664);

        return [
            'ok' => true,
            'url' => Module::getPosterUploadUrlPrefix() . $filename,
            'filename' => $file->name,
        ];
    }

    public function actionLessonMove($lessonId)
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para mover a aula.');
        }

        $lesson = $this->findLesson((int)$lessonId);
        $course = $lesson->course;

        if ($course === null) {
            throw new NotFoundHttpException('Curso da aula não encontrado.');
        }

        $this->requireManage($course);

        $direction = Yii::$app->request->post('direction', 'up');
        $lesson->move($direction === 'down' ? 'down' : 'up');

        return $this->redirect(['lessons', 'id' => $course->id, 'moved' => '1']);
    }

    public function actionStudents($id)
    {
        $course = $this->findCourse((int)$id);
        $this->requireManage($course);

        $enrollments = Enrollment::find()
            ->where(['course_id' => (int)$course->id])
            ->with(['user', 'user.profile'])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $this->view->setPageTitle('Alunos — ' . $course->title);

        return $this->render('students', [
            'course' => $course,
            'enrollments' => $enrollments,
        ]);
    }

    private function findCourse(int $id): Course
    {
        $course = Course::find()
            ->where(['id' => $id])
            ->with(['instructor', 'lessons'])
            ->one();

        if ($course === null) {
            throw new NotFoundHttpException('Curso não encontrado.');
        }

        return $course;
    }

    private function findLesson(int $id): Lesson
    {
        $lesson = Lesson::find()->where(['id' => $id])->one();

        if ($lesson === null) {
            throw new NotFoundHttpException('Aula não encontrada.');
        }

        return $lesson;
    }

    private function requireManage(Course $course): void
    {
        $user = Yii::$app->user->identity;

        if (!$course->canManage($user)) {
            throw new ForbiddenHttpException('Você não pode gerenciar este curso.');
        }
    }

    private function requireCanManageUpload(int $courseId): void
    {
        if ($courseId > 0) {
            $course = $this->findCourse($courseId);
            $this->requireManage($course);
            return;
        }

        $user = Yii::$app->user->identity;
        if ($user !== null && $user->isSystemAdmin()) {
            return;
        }

        $isInstructor = $user !== null && Course::find()
            ->where(['instructor_id' => (int)$user->id])
            ->exists();

        if (!$isInstructor) {
            throw new ForbiddenHttpException('Você não tem permissão para enviar arquivos neste módulo.');
        }
    }

    private function detectMimeType(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string)@finfo_file($finfo, $path);
                @finfo_close($finfo);
                if ($mime !== '') {
                    return strtolower($mime);
                }
            }
        }

        return '';
    }

    private function isForbiddenMime(string $mime): bool
    {
        if ($mime === '') {
            return false;
        }

        $forbidden = [
            'text/html',
            'text/php',
            'text/x-php',
            'application/x-httpd-php',
            'application/x-php',
            'application/javascript',
            'text/javascript',
            'image/svg+xml',
            'application/x-executable',
            'application/x-sh',
        ];

        return in_array($mime, $forbidden, true);
    }

    private function describeUploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido (250 MB).',
            UPLOAD_ERR_PARTIAL => 'O envio foi interrompido. Tente novamente.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo selecionado.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Erro interno ao gravar o arquivo temporário.',
            default => 'Falha no envio do arquivo. Tente novamente.',
        };
    }

    private function cleanupUnusedMedia(?string $videoUrl, ?string $posterUrl): void
    {
        if (is_string($videoUrl) && str_starts_with($videoUrl, Module::getVideoUploadUrlPrefix()) && !str_contains($videoUrl, '..')) {
            $stillUsed = Lesson::find()->where(['video_url' => $videoUrl])->exists();
            if (!$stillUsed) {
                $file = Module::getVideoUploadPath() . DIRECTORY_SEPARATOR . basename($videoUrl);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }

        if (is_string($posterUrl) && str_starts_with($posterUrl, Module::getPosterUploadUrlPrefix()) && !str_contains($posterUrl, '..')) {
            $stillUsed = Lesson::find()->where(['video_poster' => $posterUrl])->exists();
            if (!$stillUsed) {
                $file = Module::getPosterUploadPath() . DIRECTORY_SEPARATOR . basename($posterUrl);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    /**
     * Returns available Spaces, Groups and active shares for a course.
     */
    public function actionShareList($courseId)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $course = $this->findCourse((int)$courseId);

        $spaces = [];
        foreach (Space::find()->where(['status' => Space::STATUS_ENABLED])->orderBy(['name' => SORT_ASC])->limit(150)->all() as $sp) {
            $spaces[] = ['id' => (int)$sp->id, 'name' => $sp->name];
        }

        $groups = [];
        foreach (Group::find()->orderBy(['name' => SORT_ASC])->limit(150)->all() as $gr) {
            $groups[] = ['id' => (int)$gr->id, 'name' => $gr->name];
        }

        $shares = [];
        if (CourseShare::tableExists()) {
            foreach (CourseShare::find()->where(['course_id' => (int)$course->id])->orderBy(['created_at' => SORT_DESC])->all() as $sh) {
                $shares[] = $sh->toArrayPayload();
            }
        }

        return [
            'ok' => true,
            'spaces' => $spaces,
            'groups' => $groups,
            'shares' => $shares,
        ];
    }

    /**
     * Shares a course with a Space (optionally posting to Space wall) or a Group (optionally auto-enrolling members).
     */
    public function actionShareAdd()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        if (!CourseShare::tableExists()) {
            return ['ok' => false, 'error' => 'Tabela lms_course_share ainda não foi migrada.'];
        }

        $course = $this->findCourse((int)Yii::$app->request->post('courseId', 0));
        $targetType = (string)Yii::$app->request->post('targetType', CourseShare::TYPE_SPACE);
        $targetId = (int)Yii::$app->request->post('targetId', 0);
        $postToSpace = !empty(Yii::$app->request->post('postToSpace'));
        $enrollGroup = !empty(Yii::$app->request->post('enrollGroup'));

        if (!in_array($targetType, [CourseShare::TYPE_SPACE, CourseShare::TYPE_GROUP], true) || $targetId <= 0) {
            return ['ok' => false, 'error' => 'Selecione um Espaço ou Grupo válido.'];
        }

        $space = null;
        $group = null;
        if ($targetType === CourseShare::TYPE_SPACE) {
            $space = Space::findOne(['id' => $targetId, 'status' => Space::STATUS_ENABLED]);
            if ($space === null) {
                return ['ok' => false, 'error' => 'Espaço não encontrado.'];
            }
        } else {
            $group = Group::findOne($targetId);
            if ($group === null) {
                return ['ok' => false, 'error' => 'Grupo não encontrado.'];
            }
        }

        $share = CourseShare::findOne([
            'course_id' => (int)$course->id,
            'target_type' => $targetType,
            'target_id' => $targetId,
        ]);
        if ($share === null) {
            $share = new CourseShare();
            $share->course_id = (int)$course->id;
            $share->target_type = $targetType;
            $share->target_id = $targetId;
            $share->shared_by = (int)Yii::$app->user->id;
            if (!$share->save()) {
                return ['ok' => false, 'error' => 'Não foi possível salvar o compartilhamento.'];
            }
        }

        $extraMsg = '';
        if ($space !== null && $postToSpace) {
            if (CourseShare::postAnnouncementToSpace($course, $space)) {
                $extraMsg = ' Aviso publicado no mural do espaço!';
            }
        }
        if ($group !== null && $enrollGroup) {
            $count = CourseShare::enrollGroupMembers($course, $group);
            $extraMsg = " ({$count} membro(s) do grupo matriculado(s))";
        }

        return [
            'ok' => true,
            'message' => 'Curso compartilhado com "' . $share->getTargetName() . '"!' . $extraMsg,
            'share' => $share->toArrayPayload(),
        ];
    }

    /**
     * Revokes a course share from a Space or Group.
     */
    public function actionShareRemove()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $id = (int)Yii::$app->request->post('id', 0);
        $share = CourseShare::findOne($id);
        if ($share === null) {
            return ['ok' => false, 'error' => 'Compartilhamento não encontrado.'];
        }
        $course = $this->findCourse((int)$share->course_id);
        $this->requireManage($course);
        $share->delete();
        return ['ok' => true, 'message' => 'Compartilhamento removido.'];
    }
}
