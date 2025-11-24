<?php

namespace app\jobs;

use app\models\Auction;
use app\models\Bid;
use app\services\NotificationService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class AuctionCloseJob extends BaseObject implements JobInterface
{
    public int $auctionId;

    public function execute($queue)
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            /** @var Auction|null $auction */
            $auction = Auction::find()->where(['id' => $this->auctionId])->forUpdate()->one();
            if (!$auction || $auction->status !== Auction::STATUS_ACTIVE) {
                $transaction->rollBack();
                return;
            }

            /** @var Bid|null $winningBid */
            $winningBid = $auction->getBids()->orderBy(['price' => SORT_DESC, 'created_at' => SORT_ASC])->one();
            if ($winningBid) {
                $auction->winner_bid_id = $winningBid->id;
            }
            $auction->status = Auction::STATUS_ENDED;
            $auction->save(false);

            $transaction->commit();

            /** @var NotificationService $notifier */
            $notifier = Yii::$container->get(NotificationService::class);
            if ($winningBid) {
                $notifier->notifyWinner($auction, $winningBid);
            }
            $notifier->notifySeller($auction, $winningBid);
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error('Failed to close auction ' . $this->auctionId . ': ' . $e->getMessage(), __METHOD__);
            throw $e;
        }
    }
}



