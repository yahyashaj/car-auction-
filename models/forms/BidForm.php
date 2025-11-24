<?php

namespace app\models\forms;

use Yii;
use yii\base\Model;

class BidForm extends Model
{
    public $amount;

    public function rules(): array
    {
        return [
            ['amount', 'required'],
            ['amount', 'number', 'min' => 0],
        ];
    }

    public function getMinimumIncrement(): float
    {
        return (float) (Yii::$app->params['bidMinIncrement'] ?? 0);
    }
}



