<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $make
 * @property string $model
 * @property int $year
 * @property int $mileage
 * @property string|null $vin
 * @property string|null $description
 * @property string|null $condition
 * @property int $created_at
 * @property int $updated_at
 * @property bool $is_deleted
 *
 * @property User $owner
 * @property CarImage[] $images
 * @property Auction $auction
 */
class Car extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%car}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['make', 'model', 'year', 'user_id'], 'required'],
            [['year', 'mileage', 'user_id'], 'integer'],
            ['year', 'integer', 'min' => 1950, 'max' => (int) date('Y') + 1],
            [['description'], 'string'],
            [['make', 'model'], 'string', 'max' => 64],
            [['vin'], 'string', 'max' => 32],
            [['condition'], 'string', 'max' => 32],
            ['is_deleted', 'boolean'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'make' => 'Make',
            'model' => 'Model',
            'year' => 'Year',
            'mileage' => 'Mileage',
            'vin' => 'VIN',
            'condition' => 'Condition',
        ];
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getImages()
    {
        return $this->hasMany(CarImage::class, ['car_id' => 'id'])->orderBy(['sort_order' => SORT_ASC]);
    }

    public function getAuction()
    {
        return $this->hasOne(Auction::class, ['car_id' => 'id']);
    }
}

