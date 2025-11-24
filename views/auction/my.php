<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'My Auctions';
?>
<div class="auction-my">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><?= Html::encode($this->title) ?></h1>
        <?= Html::a('Create Auction', ['create'], ['class' => 'btn btn-primary']) ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            [
                'attribute' => 'car.make',
                'label' => 'Car',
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
                'class' => \yii\grid\ActionColumn::class,
                'template' => '{view} {update} {delete}',
            ],
        ],
    ]) ?>
</div>



