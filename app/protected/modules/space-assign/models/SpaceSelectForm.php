<?php

namespace humhub\modules\spaceAssign\models;

use humhub\modules\space\models\Space;
use yii\base\Model;

/**
 * Small form used by the global administration page to pick any space.
 *
 * SpacePickerField always submits an array, even when limited to one space.
 */
class SpaceSelectForm extends Model
{
    /**
     * @var array|string
     */
    public $spaceGuid = [];

    public function rules()
    {
        return [
            [['spaceGuid'], 'required'],
            [['spaceGuid'], 'validateSpace'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'spaceGuid' => 'Espaço',
        ];
    }

    public function validateSpace($attribute): void
    {
        if ($this->getSpace() === null) {
            $this->addError($attribute, 'Selecione um espaço válido.');
        }
    }

    public function getSpace(): ?Space
    {
        $guids = is_array($this->spaceGuid) ? array_values(array_filter($this->spaceGuid)) : [$this->spaceGuid];
        $guid = reset($guids);

        if (empty($guid)) {
            return null;
        }

        return Space::findOne(['guid' => $guid]);
    }
}
