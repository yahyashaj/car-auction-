<?php

namespace app\modules\admin\controllers;

use app\models\Auction;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class AuctionController extends Controller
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
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'approve' => ['POST'],
                    'reject' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Auction::find()->with('car', 'seller')->orderBy(['created_at' => SORT_DESC]),
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionApprove($id): Response
    {
        $auction = $this->findModel($id);
        $auction->status = Auction::STATUS_ACTIVE;
        $auction->approved_by = Yii::$app->user->id;
        $auction->approved_at = time();
        $auction->save(false);
        Yii::$app->session->setFlash('success', 'Auction approved.');
        return $this->redirect(['index']);
    }

    public function actionReject($id): Response
    {
        $auction = $this->findModel($id);
        $auction->status = Auction::STATUS_CANCELED;
        $auction->save(false);
        Yii::$app->session->setFlash('warning', 'Auction rejected.');
        return $this->redirect(['index']);
    }

    protected function findModel($id): Auction
    {
        if (($model = Auction::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Auction not found');
    }
}



