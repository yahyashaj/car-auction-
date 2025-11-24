<?php

namespace app\controllers;

use app\models\Auction;
use app\models\forms\AuctionForm;
use app\models\forms\BidForm;
use app\services\AuctionService;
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
                'only' => ['create', 'update', 'delete', 'publish', 'my'],
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'publish' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $query = Auction::find()
            ->where(['status' => Auction::STATUS_ACTIVE])
            ->with(['car.images'])
            ->orderBy(['end_time' => SORT_ASC]);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 12],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionMy(): string
    {
        $query = Auction::find()->where(['user_id' => Yii::$app->user->id])->with('car')->orderBy(['created_at' => SORT_DESC]);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        return $this->render('my', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id): string
    {
        $auction = $this->findModel($id);
        $bidForm = new BidForm();
        $bidProvider = new ActiveDataProvider([
            'query' => $auction->getBids()->with('bidder'),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('view', [
            'model' => $auction,
            'bidForm' => $bidForm,
            'bidProvider' => $bidProvider,
        ]);
    }

    public function actionCreate()
    {
        $form = new AuctionForm(['scenario' => AuctionForm::SCENARIO_CREATE]);
        if ($form->load(Yii::$app->request->post())) {
            $form->loadImages();
            if ($form->validate()) {
                $service = Yii::createObject(AuctionService::class);
                $auction = $service->create($form, Yii::$app->user->identity);
                Yii::$app->session->setFlash('success', 'Auction created! Awaiting approval.');
                return $this->redirect(['view', 'id' => $auction->id]);
            }
        }

        return $this->render('create', [
            'model' => $form,
        ]);
    }

    public function actionUpdate($id)
    {
        $auction = $this->findModel($id);
        if ($auction->user_id !== Yii::$app->user->id) {
            throw new NotFoundHttpException();
        }

        $form = new AuctionForm([
            'make' => $auction->car->make,
            'model' => $auction->car->model,
            'year' => $auction->car->year,
            'mileage' => $auction->car->mileage,
            'vin' => $auction->car->vin,
            'description' => $auction->car->description,
            'condition' => $auction->car->condition,
            'start_time' => date('Y-m-d H:i', $auction->start_time),
            'end_time' => date('Y-m-d H:i', $auction->end_time),
            'starting_price' => $auction->starting_price,
            'reserve_price' => $auction->reserve_price,
        ]);
        $form->scenario = AuctionForm::SCENARIO_UPDATE;

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            $auction->start_time = $form->getStartTimestamp();
            $auction->end_time = $form->getEndTimestamp();
            $auction->starting_price = $form->starting_price;
            $auction->reserve_price = $form->reserve_price;
            if ($auction->save()) {
                $car = $auction->car;
                $car->setAttributes([
                    'make' => $form->make,
                    'model' => $form->model,
                    'year' => $form->year,
                    'mileage' => $form->mileage,
                    'vin' => $form->vin,
                    'description' => $form->description,
                    'condition' => $form->condition,
                ], false);
                $car->save(false);
                Yii::$app->session->setFlash('success', 'Auction updated.');
                return $this->redirect(['view', 'id' => $auction->id]);
            }
        }

        return $this->render('update', [
            'model' => $form,
            'auction' => $auction,
        ]);
    }

    public function actionPublish($id): Response
    {
        $auction = $this->findModel($id);
        if (!Yii::$app->user->can('approveAuction')) {
            throw new NotFoundHttpException();
        }
        $auction->status = Auction::STATUS_ACTIVE;
        $auction->start_time = time();
        $auction->save(false);
        Yii::$app->session->setFlash('success', 'Auction published.');
        return $this->redirect(['view', 'id' => $auction->id]);
    }

    public function actionDelete($id): Response
    {
        $auction = $this->findModel($id);
        if ($auction->user_id !== Yii::$app->user->id) {
            throw new NotFoundHttpException();
        }
        $auction->status = Auction::STATUS_CANCELED;
        $auction->save(false);
        Yii::$app->session->setFlash('info', 'Auction cancelled.');
        return $this->redirect(['my']);
    }

    protected function findModel($id): Auction
    {
        $model = Auction::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Auction not found.');
        }
        return $model;
    }
}

