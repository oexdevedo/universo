<?php

namespace humhub\modules\spaceAssign\widgets;

/**
 * Space picker that honours both configured placeholders.
 *
 * The core SpacePickerField always replaces the "placeholder more" text with
 * its own "Add Space" translation, which is misleading on a selection form
 * that only accepts a single space. This subclass keeps the configured
 * placeholder for both the empty and the "type to search" states.
 */
class SpacePickerField extends \humhub\modules\space\widgets\SpacePickerField
{
    /**
     * @inheritdoc
     */
    protected function getData()
    {
        $data = parent::getData();

        if ($this->placeholder !== null && $this->placeholder !== '') {
            $data['placeholder'] = $this->placeholder;
        }

        if ($this->placeholderMore !== null && $this->placeholderMore !== '') {
            $data['placeholder-more'] = $this->placeholderMore;
        } elseif (!empty($data['placeholder'])) {
            $data['placeholder-more'] = $data['placeholder'];
        }

        return $data;
    }
}
