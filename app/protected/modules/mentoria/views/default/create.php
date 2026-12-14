<?php
/** @var humhub\modules\mentoria\models\MentoriaStudent $model */
/** @var array<int, string> $mentors */

echo $this->render('_form', [
    'model' => $model,
    'mentors' => $mentors,
    'isEdit' => false,
]);
