<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'My Bids';
?>
<div class="dashboard-bids">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            [
                'label' => 'Auction',
                'value' => fn($bid) => $bid->auction->car->year . ' ' . $bid->auction->car->make . ' ' . $bid->auction->car->model,
            ],
            [
                'label' => 'Amount',
                'value' => fn($bid) => Yii::$app->formatter->asCurrency($bid->price),
            ],
            [
                'label' => 'Placed',
                'value' => fn($bid) => Yii::$app->formatter->asRelativeTime($bid->created_at),
            ],
            [
                'class' => yii\grid\ActionColumn::class,
                'controller' => 'auction',
                'template' => '{view}',
                'buttons' => [
                    'view' => fn($url, $bid) => Html::a('Open', ['auction/view', 'id' => $bid->auction_id], ['class' => 'btn btn-sm btn-outline-primary']),
                ],
            ],
        ],
    ]) ?>
</div>



