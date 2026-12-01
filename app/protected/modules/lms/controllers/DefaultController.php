<?php

namespace humhub\modules\lms\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\lms\models\Lesson;
use humhub\modules\lms\notifications\LmsCourseCompleted;
use humhub\modules\lms\notifications\LmsStudentCompleted;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;

/**
 * Course catalog, lesson player, enrollment and certificate pages.
 */
class DefaultController extends Controller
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

    public function actionIndex($q = null, $category = null, $level = null)
    {
        $user = Yii::$app->user->identity;
        $q = is_string($q) ? trim($q) : '';
        $category = is_string($category) && isset(Course::CATEGORIES[$category]) ? $category : '';
        $level = is_string($level) && isset(Course::LEVELS[$level]) ? $level : '';

        $query = Course::findPublished()->with(['instructor', 'lessons']);

        if ($q !== '') {
            $query->andWhere([
                'or',
                ['like', 'title', $q],
                ['like', 'summary', $q],
                ['like', 'description', $q],
            ]);
        }

        if ($category !== '') {
            $query->andWhere(['category' => $category]);
        }

        if ($level !== '') {
            $query->andWhere(['level' => $level]);
        }

        $courses = $query->all();

        $enrollments = Enrollment::find()
            ->where(['user_id' => (int)$user->id])
            ->with(['course', 'course.instructor'])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $enrollmentMap = [];
        $activeEnrollments = [];
        $completedEnrollments = [];

        foreach ($enrollments as $enrollment) {
            if ($enrollment->course === null) {
                continue;
            }

            $enrollmentMap[(int)$enrollment->course_id] = $enrollment;

            if ($enrollment->isCompleted()) {
                $completedEnrollments[] = $enrollment;
            } else {
                $activeEnrollments[] = $enrollment;
            }
        }

        $canManageAny = $user->isSystemAdmin();

        if (!$canManageAny) {
            foreach ($courses as $course) {
                if ($course->canManage($user)) {
                    $canManageAny = true;
                    break;
                }
            }
        }

        $stats = [
            'published' => (int)Course::findPublished()->count(),
            'active' => count($activeEnrollments),
            'completed' => count($completedEnrollments),
            'certificates' => count($completedEnrollments),
        ];

        $trackCourses = Course::findPublished()->with(['instructor', 'lessons'])->limit(6)->all();
        $completedByCourse = [];
        foreach ($enrollmentMap as $cid => $enr) {
            $completedByCourse[(int)$cid] = $enr->getCompletedLessonIds();
        }

        // Choose featured course & lesson for the top studio stage
        $featuredCourse = null;
        $featuredLesson = null;
        if (!empty($activeEnrollments)) {
            $featuredCourse = $activeEnrollments[0]->course;
            $featuredLesson = $activeEnrollments[0]->getNextLesson();
        }
        if ($featuredCourse === null && !empty($trackCourses)) {
            foreach ($trackCourses as $tc) {
                $tcLessons = $tc->lessons;
                if (!empty($tcLessons)) {
                    $featuredCourse = $tc;
                    foreach ($tcLessons as $tl) {
                        if ($tl->hasVideo()) {
                            $featuredLesson = $tl;
                            break;
                        }
                    }
                    if ($featuredLesson === null) {
                        $featuredLesson = $tcLessons[0];
                    }
                    break;
                }
            }
        }

        $this->view->setPageTitle('Cursos');

        return $this->render('index', [
            'courses' => $courses,
            'trackCourses' => $trackCourses,
            'enrollmentMap' => $enrollmentMap,
            'completedByCourse' => $completedByCourse,
            'featuredCourse' => $featuredCourse,
            'featuredLesson' => $featuredLesson,
            'activeEnrollments' => $activeEnrollments,
            'completedEnrollments' => $completedEnrollments,
            'stats' => $stats,
            'q' => $q,
            'category' => $category,
            'level' => $level,
            'canManageAny' => $canManageAny,
        ]);
    }

    public function actionView($id)
    {
        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);

        if (!$course->isPublished() && !$course->canManage($user)) {
            throw new ForbiddenHttpException('Este curso ainda não foi publicado.');
        }

        $enrollment = $course->getEnrollmentFor($user);
        $lessons = $course->getLessons()->all();
        $completedIds = $enrollment !== null ? $enrollment->getCompletedLessonIds() : [];
        $nextLesson = $enrollment !== null
            ? $enrollment->getNextLesson()
            : (!empty($lessons) ? $lessons[0] : null);
        $canManage = $course->canManage($user);

        $this->view->setPageTitle($course->title);

        return $this->render('view', [
            'course' => $course,
            'lessons' => $lessons,
            'enrollment' => $enrollment,
            'completedIds' => $completedIds,
            'nextLesson' => $nextLesson,
            'canManage' => $canManage,
            'enrolled' => Yii::$app->request->get('enrolled') === '1',
            'lessonDone' => Yii::$app->request->get('done') === '1',
            'notCompleted' => Yii::$app->request->get('notcompleted') === '1',
        ]);
    }

    public function actionEnroll($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para se matricular.');
        }

        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);

        if (!$course->isPublished()) {
            throw new ForbiddenHttpException('Este curso ainda não está disponível para matrícula.');
        }

        $enrollment = Enrollment::findOrCreate($course, $user);
        $lesson = $enrollment->getNextLesson();

        if ($lesson !== null) {
            return $this->redirect(['lesson', 'id' => $course->id, 'lessonId' => $lesson->id, 'enrolled' => '1']);
        }

        return $this->redirect(['view', 'id' => $course->id, 'enrolled' => '1']);
    }

    public function actionLesson($id, $lessonId, $wrong = null, $done = null, $enrolled = null)
    {
        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);

        if (!$course->isPublished() && !$course->canManage($user)) {
            throw new ForbiddenHttpException('Este curso ainda não foi publicado.');
        }

        $lesson = $this->findLesson($course, (int)$lessonId);
        $enrollment = Enrollment::findOrCreate($course, $user);

        if ((int)$enrollment->last_lesson_id !== (int)$lesson->id) {
            $enrollment->last_lesson_id = (int)$lesson->id;
            $enrollment->save(false);
        }

        $lessons = $course->getLessons()->all();
        $completedIds = $enrollment->getCompletedLessonIds();
        $alreadyCompleted = in_array((int)$lesson->id, $completedIds, true);

        $trackCourses = Course::findPublished()->with(['lessons'])->limit(6)->all();
        $hasCurrentInTrack = false;
        foreach ($trackCourses as $tc) {
            if ((int)$tc->id === (int)$course->id) {
                $hasCurrentInTrack = true;
                break;
            }
        }
        if (!$hasCurrentInTrack) {
            array_unshift($trackCourses, $course);
        }

        $userEnrollments = Enrollment::find()->where(['user_id' => (int)$user->id])->all();
        $trackEnrollmentMap = [];
        $completedByCourse = [];
        foreach ($userEnrollments as $enr) {
            $cid = (int)$enr->course_id;
            $trackEnrollmentMap[$cid] = $enr;
            $completedByCourse[$cid] = $enr->getCompletedLessonIds();
        }
        $trackEnrollmentMap[(int)$course->id] = $enrollment;
        $completedByCourse[(int)$course->id] = $completedIds;

        $canManageAny = $user->isSystemAdmin()
            || $course->canManage($user)
            || Course::find()->where(['instructor_id' => (int)$user->id])->exists();

        $this->view->setPageTitle($lesson->title . ' — ' . $course->title);

        return $this->render('lesson', [
            'course' => $course,
            'lesson' => $lesson,
            'lessons' => $lessons,
            'trackCourses' => $trackCourses,
            'trackEnrollmentMap' => $trackEnrollmentMap,
            'completedByCourse' => $completedByCourse,
            'enrollment' => $enrollment,
            'completedIds' => $completedIds,
            'alreadyCompleted' => $alreadyCompleted,
            'previousLesson' => $lesson->getPreviousLesson(),
            'nextLesson' => $lesson->getNextLesson(),
            'canManage' => $course->canManage($user),
            'canManageAny' => $canManageAny,
            'wrong' => $wrong === '1',
            'justDone' => $done === '1',
            'justEnrolled' => $enrolled === '1',
        ]);
    }

    public function actionComplete($id, $lessonId)
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Use POST para concluir a aula.');
        }

        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);

        if (!$course->isPublished() && !$course->canManage($user)) {
            throw new ForbiddenHttpException('Este curso ainda não foi publicado.');
        }

        $lesson = $this->findLesson($course, (int)$lessonId);
        $enrollment = Enrollment::findOrCreate($course, $user);
        $alreadyCompleted = $enrollment->isLessonCompleted((int)$lesson->id);

        if (!$alreadyCompleted && $lesson->hasCheck()) {
            $answer = (int)Yii::$app->request->post('answer', 0);

            if (!$lesson->isAnswerCorrect($answer)) {
                return $this->redirect([
                    'lesson',
                    'id' => $course->id,
                    'lessonId' => $lesson->id,
                    'wrong' => '1',
                ]);
            }
        }

        $courseJustCompleted = $enrollment->completeLesson($lesson);

        if ($courseJustCompleted) {
            $this->sendCompletionNotifications($enrollment);
            return $this->redirect(['certificate', 'id' => $course->id, 'completed' => '1']);
        }

        $next = $enrollment->getNextLesson();

        if ($next !== null && (int)$next->id !== (int)$lesson->id) {
            return $this->redirect([
                'lesson',
                'id' => $course->id,
                'lessonId' => $next->id,
                'done' => '1',
            ]);
        }

        return $this->redirect(['view', 'id' => $course->id, 'done' => '1']);
    }

    public function actionCertificate($id)
    {
        $user = Yii::$app->user->identity;
        $course = $this->findCourse((int)$id);
        $enrollment = $course->getEnrollmentFor($user);

        if ($enrollment === null || !$enrollment->isCompleted() || empty($enrollment->certificate_code)) {
            return $this->redirect(['view', 'id' => $course->id, 'notcompleted' => '1']);
        }

        $this->view->setPageTitle('Certificado — ' . $course->title);

        $siteName = trim((string)Yii::$app->settings->get('name', 'HumHub')) ?: 'HumHub';

        return $this->render('certificate', [
            'course' => $course,
            'enrollment' => $enrollment,
            'siteName' => $siteName,
            'completed' => Yii::$app->request->get('completed') === '1',
        ]);
    }

    public function actionMine()
    {
        $user = Yii::$app->user->identity;

        $enrollments = Enrollment::find()
            ->where(['user_id' => (int)$user->id])
            ->with(['course', 'course.instructor', 'course.lessons'])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $active = [];
        $completed = [];
        $enrolledCourseIds = [];

        foreach ($enrollments as $enrollment) {
            if ($enrollment->course === null) {
                continue;
            }

            $enrolledCourseIds[] = (int)$enrollment->course_id;

            if ($enrollment->isCompleted()) {
                $completed[] = $enrollment;
            } else {
                $active[] = $enrollment;
            }
        }

        $recommendedQuery = Course::findPublished()->with(['instructor', 'lessons']);

        if (!empty($enrolledCourseIds)) {
            $recommendedQuery->andWhere(['not in', 'id', $enrolledCourseIds]);
        }

        $recommended = $recommendedQuery->limit(3)->all();
        $canManageAny = $user->isSystemAdmin()
            || Course::find()->where(['instructor_id' => (int)$user->id])->exists();

        $this->view->setPageTitle('Meus cursos');

        return $this->render('mine', [
            'active' => $active,
            'completed' => $completed,
            'recommended' => $recommended,
            'canManageAny' => $canManageAny,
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

    private function findLesson(Course $course, int $lessonId): Lesson
    {
        $lesson = Lesson::find()
            ->where(['id' => $lessonId, 'course_id' => (int)$course->id])
            ->one();

        if ($lesson === null) {
            throw new NotFoundHttpException('Aula não encontrada neste curso.');
        }

        return $lesson;
    }

    /**
     * Notifies the student about the certificate and the instructor about the
     * student's achievement.
     */
    private function sendCompletionNotifications(Enrollment $enrollment): void
    {
        $user = Yii::$app->user->identity;
        $course = $enrollment->course;

        if ($user === null || $course === null) {
            return;
        }

        (new LmsCourseCompleted(['source' => $enrollment]))
            ->from($user)
            ->send($user);

        $instructor = $course->instructor;

        if ($instructor !== null && (int)$instructor->id !== (int)$user->id) {
            (new LmsStudentCompleted(['source' => $enrollment]))
                ->from($user)
                ->send($instructor);
        }
    }
}
