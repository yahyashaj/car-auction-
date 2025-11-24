<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $car_id
 * @property string $path
 * @property string|null $thumbnail_path
 * @property string $storage_driver
 * @property int $sort_order
 * @property int $created_at
 */
class CarImage extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%car_image}}';
    }

    public function rules(): array
    {
        return [
            [['car_id', 'path'], 'required'],
            [['car_id', 'sort_order', 'created_at'], 'integer'],
            [['path', 'thumbnail_path'], 'string', 'max' => 255],
            [['storage_driver'], 'string', 'max' => 32],
        ];
    }

    public function getCar()
    {
        return $this->hasOne(Car::class, ['id' => 'car_id']);
    }
}



