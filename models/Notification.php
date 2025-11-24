<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $message
 * @property array|null $payload
 * @property bool $is_read
 * @property int $created_at
 */
class Notification extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%notification}}';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'type', 'message'], 'required'],
            [['user_id', 'created_at'], 'integer'],
            ['payload', 'safe'],
            ['is_read', 'boolean'],
            [['type'], 'string', 'max' => 32],
            [['message'], 'string'],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}



