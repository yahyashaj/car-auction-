<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $stats */
/** @var yii\data\ActiveDataProvider $auctionProvider */

$this->title = 'Dashboard';
?>
<div class="dashboard-index">
    <h1><?= Html::encode($this->title) ?></h1>
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <p class="text-muted">Active Auctions</p>
                    <h3><?= Html::encode($stats['activeAuctions']) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <p class="text-muted">Pending Approval</p>
                    <h3><?= Html::encode($stats['pendingAuctions']) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <p class="text-muted">Bids Placed</p>
                    <h3><?= Html::encode($stats['bidsPlaced']) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4">Recent Auctions</h2>
        <?= Html::a('Create Auction', ['auction/create'], ['class' => 'btn btn-primary']) ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $auctionProvider,
        'columns' => [
            [
                'label' => 'Vehicle',
                'value' => fn($model) => $model->car->year . ' ' . $model->car->make . ' ' . $model->car->model,
            ],
            'status',
            [
                'attribute' => 'current_price',
                'format' => ['currency'],
            ],
            [
                'attribute' => 'end_time',
                'format' => ['datetime'],
            ],
            [
                'class' => yii\grid\ActionColumn::class,
                'controller' => 'auction',
                'template' => '{view}',
            ],
        ],
    ]) ?>
</div>



