<?php

namespace app\commands;

use app\jobs\AuctionCloseJob;
use app\models\Auction;
use Yii;
use yii\console\Controller;

class AuctionController extends Controller
{
    /**
     * Finds ended auctions and pushes queue jobs to close them.
     */
    public function actionCloseExpired(): int
    {
        $ids = Auction::find()
            ->select('id')
            ->where(['status' => Auction::STATUS_ACTIVE])
            ->andWhere(['<=', 'end_time', time()])
            ->column();

        foreach ($ids as $id) {
            Yii::$app->queue->push(new AuctionCloseJob(['auctionId' => (int) $id]));
        }

        $this->stdout("Queued " . count($ids) . " auctions for closure.\n");
        return Controller::EXIT_CODE_NORMAL;
    }
}



