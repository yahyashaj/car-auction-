<?php

namespace app\controllers;

use app\models\Auction;
use app\models\Bid;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;

class DashboardController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['index', 'bids'],
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $userId = Yii::$app->user->id;
        $stats = [
            'activeAuctions' => Auction::find()->where(['user_id' => $userId, 'status' => Auction::STATUS_ACTIVE])->count(),
            'pendingAuctions' => Auction::find()->where(['user_id' => $userId, 'status' => Auction::STATUS_PENDING])->count(),
            'bidsPlaced' => Bid::find()->where(['user_id' => $userId])->count(),
        ];

        $auctionProvider = new ActiveDataProvider([
            'query' => Auction::find()->where(['user_id' => $userId])->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 5],
        ]);

        return $this->render('index', [
            'stats' => $stats,
            'auctionProvider' => $auctionProvider,
        ]);
    }

    public function actionBids(): string
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Bid::find()->where(['user_id' => Yii::$app->user->id])->with('auction.car')->orderBy(['created_at' => SORT_DESC]),
        ]);

        return $this->render('bids', [
            'dataProvider' => $dataProvider,
        ]);
    }
}



