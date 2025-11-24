<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $auction_id
 * @property int $user_id
 * @property float $price
 * @property int $created_at
 * @property string|null $ip_address
 * @property string|null $user_agent
 */
class Bid extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%bid}}';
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
            [['auction_id', 'user_id', 'price'], 'required'],
            [['auction_id', 'user_id'], 'integer'],
            ['price', 'number', 'min' => 0],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 255],
        ];
    }

    public function getAuction()
    {
        return $this->hasOne(Auction::class, ['id' => 'auction_id']);
    }

    public function getBidder()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}



