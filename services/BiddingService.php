<?php

namespace app\services;

use app\models\Auction;
use app\models\Bid;
use app\models\User;
use Yii;
use yii\base\Component;
use yii\db\StaleObjectException;

class BiddingService extends Component
{
    public NotificationService $notificationService;

    public function init(): void
    {
        parent::init();
        if (!isset($this->notificationService)) {
            $this->notificationService = Yii::$container->get(NotificationService::class);
        }
    }

    /**
     * @throws \Throwable
     */
    public function placeBid(Auction $auction, User $user, float $amount, ?string $ip = null, ?string $userAgent = null): Bid
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $lockedAuction = Auction::find()->where(['id' => $auction->id])->forUpdate()->one();
            if (!$lockedAuction) {
                throw new StaleObjectException('Auction not found');
            }

            if ($lockedAuction->user_id === $user->id) {
                throw new \RuntimeException('You cannot bid on your own auction.');
            }

            if ($lockedAuction->isEnded()) {
                throw new \RuntimeException('Auction already ended.');
            }

            $minIncrement = (float) (Yii::$app->params['bidMinIncrement'] ?? 0);
            $minAllowed = max($lockedAuction->current_price + $minIncrement, $lockedAuction->starting_price);
            if ($amount < $minAllowed) {
                throw new \RuntimeException('Bid must be at least ' . Yii::$app->formatter->asCurrency($minAllowed));
            }

            $bid = new Bid([
                'auction_id' => $lockedAuction->id,
                'user_id' => $user->id,
                'price' => $amount,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            if (!$bid->save()) {
                throw new \RuntimeException('Unable to save bid');
            }

            $lockedAuction->updateAttributes([
                'current_price' => $amount,
                'updated_at' => time(),
            ]);

            $transaction->commit();

            $this->broadcastBid($bid);
            $this->notificationService->notifyBidPlaced($bid);

            return $bid;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    protected function broadcastBid(Bid $bid): void
    {
        try {
            Yii::$app->realtime->trigger(
                'auction-' . $bid->auction_id,
                'bid.created',
                [
                    'bidId' => $bid->id,
                    'user' => $bid->bidder->username,
                    'amount' => (float) $bid->price,
                    'createdAt' => Yii::$app->formatter->asDatetime($bid->created_at),
                ]
            );
        } catch (\Throwable $e) {
            Yii::warning('Failed to broadcast bid: ' . $e->getMessage(), __METHOD__);
        }
    }
}

