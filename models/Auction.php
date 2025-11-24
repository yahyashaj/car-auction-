<?php

namespace app\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $car_id
 * @property int $user_id
 * @property int $start_time
 * @property int $end_time
 * @property float $starting_price
 * @property float $current_price
 * @property float|null $reserve_price
 * @property string $status
 * @property int|null $winner_bid_id
 * @property int|null $approved_by
 * @property int|null $approved_at
 * @property int|null $deleted_at
 * @property int $created_at
 * @property int $updated_at
 */
class Auction extends ActiveRecord
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDED = 'ended';
    public const STATUS_CANCELED = 'canceled';

    public static function tableName(): string
    {
        return '{{%auction}}';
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
            [['car_id', 'user_id', 'start_time', 'end_time', 'starting_price'], 'required'],
            [['car_id', 'user_id', 'start_time', 'end_time', 'winner_bid_id'], 'integer'],
            [['starting_price', 'current_price', 'reserve_price'], 'number', 'min' => 0],
            ['status', 'in', 'range' => [
                self::STATUS_PENDING,
                self::STATUS_SCHEDULED,
                self::STATUS_ACTIVE,
                self::STATUS_ENDED,
                self::STATUS_CANCELED,
            ]],
            ['end_time', 'compare', 'compareAttribute' => 'start_time', 'operator' => '>', 'type' => 'number'],
            ['start_time', 'validateStartTime'],
        ];
    }

    public function validateStartTime(): void
    {
        $minLeadTime = Yii::$app->params['auctionGracePeriod'] ?? 60;
        if ($this->isNewRecord && $this->start_time < (time() + $minLeadTime)) {
            $this->addError('start_time', 'Start time must be at least ' . $minLeadTime . ' seconds from now.');
        }
    }

    public function getCar()
    {
        return $this->hasOne(Car::class, ['id' => 'car_id']);
    }

    public function getSeller()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getBids()
    {
        return $this->hasMany(Bid::class, ['auction_id' => 'id'])->orderBy(['created_at' => SORT_DESC]);
    }

    public function getWinnerBid()
    {
        return $this->hasOne(Bid::class, ['id' => 'winner_bid_id']);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->end_time > time();
    }

    public function isEnded(): bool
    {
        return $this->status === self::STATUS_ENDED || $this->end_time <= time();
    }

    public function isUpcoming(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_SCHEDULED], true);
    }
}

