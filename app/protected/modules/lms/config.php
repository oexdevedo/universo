<?php

use humhub\modules\lms\Module;

return [
    'id' => 'lms',
    'class' => Module::class,
    'namespace' => 'humhub\modules\lms',
    'urlManagerRules' => [
        'lms' => 'lms/default/index',
        'lms/my' => 'lms/default/mine',
        'lms/course/<id:\d+>' => 'lms/default/view',
        'lms/course/<id:\d+>/enroll' => 'lms/default/enroll',
        'lms/course/<id:\d+>/lesson/<lessonId:\d+>' => 'lms/default/lesson',
        'lms/course/<id:\d+>/lesson/<lessonId:\d+>/complete' => 'lms/default/complete',
        'lms/course/<id:\d+>/certificate' => 'lms/default/certificate',
        'lms/manage' => 'lms/manage/index',
        'lms/manage/create' => 'lms/manage/create',
        'lms/manage/update/<id:\d+>' => 'lms/manage/update',
        'lms/manage/delete/<id:\d+>' => 'lms/manage/delete',
        'lms/manage/<id:\d+>/lessons' => 'lms/manage/lessons',
        'lms/manage/<id:\d+>/lessons/create' => 'lms/manage/lesson-create',
        'lms/manage/<id:\d+>/students' => 'lms/manage/students',
        'lms/manage/lesson/<lessonId:\d+>/update' => 'lms/manage/lesson-update',
        'lms/manage/lesson/<lessonId:\d+>/delete' => 'lms/manage/lesson-delete',
        'lms/manage/lesson/<lessonId:\d+>/move' => 'lms/manage/lesson-move',
        'lms/manage/upload-video' => 'lms/manage/upload-video',
        'lms/manage/upload-poster' => 'lms/manage/upload-poster',
        'lms/share/list' => 'lms/manage/share-list',
        'lms/share/add' => 'lms/manage/share-add',
        'lms/share/remove' => 'lms/manage/share-remove',
    ],
];
