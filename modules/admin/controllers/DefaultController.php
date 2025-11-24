<?php

namespace app\modules\admin\controllers;

use app\models\Auction;
use app\models\Bid;
use app\models\User;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

class DefaultController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['admin'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $stats = [
            'users' => User::find()->count(),
            'auctionsActive' => Auction::find()->where(['status' => Auction::STATUS_ACTIVE])->count(),
            'auctionsPending' => Auction::find()->where(['status' => Auction::STATUS_PENDING])->count(),
            'bids' => Bid::find()->count(),
        ];

        return $this->render('index', [
            'stats' => $stats,
        ]);
    }
}



