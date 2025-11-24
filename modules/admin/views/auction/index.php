<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Manage Auctions';
?>
<div class="admin-auction-index">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            'id',
            [
                'label' => 'Vehicle',
                'value' => fn($model) => $model->car->year . ' ' . $model->car->make . ' ' . $model->car->model,
            ],
            [
                'label' => 'Seller',
                'value' => fn($model) => $model->seller->username,
            ],
            'status',
            [
                'attribute' => 'current_price',
                'format' => ['currency'],
            ],
            [
                'class' => yii\grid\ActionColumn::class,
                'template' => '{view} {approve} {reject}',
                'buttons' => [
                    'view' => fn($url, $model) => Html::a('View', ['/' . 'auction/view', 'id' => $model->id]),
                    'approve' => fn($url, $model) => Html::a(
                        'Approve',
                        ['approve', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-success', 'data-method' => 'post']
                    ),
                    'reject' => fn($url, $model) => Html::a(
                        'Reject',
                        ['reject', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-danger', 'data-method' => 'post']
                    ),
                ],
            ],
        ],
    ]) ?>
</div>



