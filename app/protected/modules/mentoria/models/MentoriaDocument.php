<?php

namespace humhub\modules\mentoria\models;

use humhub\modules\mentoria\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $encounter_id
 * @property string $category
 * @property string $title
 * @property string|null $description
 * @property string $file_name
 * @property string $file_path
 * @property int $file_size
 * @property string|null $mime_type
 * @property float $impact_debt_settled
 * @property float $impact_savings
 * @property int|null $uploaded_by
 * @property int $created_at
 *
 * @property MentoriaStudent $student
 * @property User|null $uploader
 */
class MentoriaDocument extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'mentoria_document';
    }

    public function rules(): array
    {
        return [
            [['student_id', 'title', 'file_name', 'file_path'], 'required'],
            [['student_id', 'encounter_id', 'file_size', 'uploaded_by', 'created_at'], 'integer'],
            [['category'], 'in', 'range' => array_keys(Module::getDocumentCategories())],
            [['title'], 'string', 'max' => 190],
            [['file_name'], 'string', 'max' => 255],
            [['file_path'], 'string', 'max' => 500],
            [['mime_type'], 'string', 'max' => 120],
            [['description'], 'string'],
            [['impact_debt_settled', 'impact_savings'], 'number', 'min' => 0],
        ];
    }

    public function getStudent(): ActiveQuery
    {
        return $this->hasOne(MentoriaStudent::class, ['id' => 'student_id']);
    }

    public function getUploader(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'uploaded_by']);
    }

    public static function getUploadBaseDir(): string
    {
        return Yii::getAlias('@webroot/uploads/mentoria');
    }

    public function getAbsoluteFilePath(): string
    {
        return self::getUploadBaseDir() . '/' . ltrim((string)$this->file_path, '/');
    }

    public function getFormattedSize(): string
    {
        $bytes = (int)$this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }
}
