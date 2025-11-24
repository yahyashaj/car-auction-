<?php

namespace app\services;

use app\models\Auction;
use app\models\Bid;
use app\models\Notification;
use Yii;
use yii\base\Component;

class NotificationService extends Component
{
    public function notifyBidPlaced(Bid $bid): void
    {
        $sellerId = $bid->auction->user_id;
        if ($sellerId === $bid->user_id) {
            return;
        }

        $this->createNotification($sellerId, 'bid', sprintf(
            '%s placed a bid of %s on %s %s.',
            $bid->bidder->username,
            Yii::$app->formatter->asCurrency($bid->price),
            $bid->auction->car->make,
            $bid->auction->car->model
        ), [
            'auctionId' => $bid->auction_id,
            'bidId' => $bid->id,
        ]);
    }

    public function notifyWinner(Auction $auction, Bid $winningBid): void
    {
        $this->createNotification($winningBid->user_id, 'winner', sprintf(
            'Congrats! You won the auction for %s %s at %s.',
            $auction->car->make,
            $auction->car->model,
            Yii::$app->formatter->asCurrency($winningBid->price)
        ), ['auctionId' => $auction->id]);
    }

    public function notifySeller(Auction $auction, ?Bid $winningBid): void
    {
        $message = $winningBid
            ? sprintf(
                'Your auction for %s %s ended. Winning bid: %s.',
                $auction->car->make,
                $auction->car->model,
                Yii::$app->formatter->asCurrency($winningBid->price)
            )
            : sprintf('Your auction for %s %s ended without bids.', $auction->car->make, $auction->car->model);

        $this->createNotification($auction->user_id, 'auction_end', $message, [
            'auctionId' => $auction->id,
            'bidId' => $winningBid?->id,
        ]);
    }

    protected function createNotification(int $userId, string $type, string $message, array $payload = []): void
    {
        $notification = new Notification([
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'payload' => $payload,
            'is_read' => false,
            'created_at' => time(),
        ]);
        $notification->save(false);
    }
}



