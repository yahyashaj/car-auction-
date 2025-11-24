<?php

namespace app\controllers;

use app\models\Auction;
use app\models\forms\BidForm;
use app\services\BiddingService;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class BidController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['create'],
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionCreate($id): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auction = Auction::findOne($id);
        if (!$auction) {
            throw new NotFoundHttpException();
        }

        $form = new BidForm();
        if ($form->load(Yii::$app->request->post(), '') && $form->validate()) {
            try {
                /** @var BiddingService $service */
                $service = Yii::$container->get(BiddingService::class);
                $bid = $service->placeBid(
                    $auction,
                    Yii::$app->user->identity,
                    $form->amount,
                    Yii::$app->request->userIP,
                    Yii::$app->request->userAgent
                );
                return [
                    'success' => true,
                    'amount' => (float) $bid->price,
                    'message' => 'Bid placed.',
                ];
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return [
            'success' => false,
            'message' => current($form->getFirstErrors()),
        ];
    }
}

