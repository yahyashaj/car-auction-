<?php

use yii\helpers\Html;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'DriveBid Auctions';
?>
<div class="site-index">
    <div class="hero bg-light p-4 rounded mt-4 mb-5 text-center">
        <h1 class="display-5 mb-3">Buy & Sell Cars with Confidence</h1>
        <p class="lead">List your car in minutes and watch real-time bids roll in. Search hundreds of live auctions from trusted sellers.</p>
        <div class="d-flex justify-content-center gap-3 mt-3 flex-wrap">
            <?= Html::a('Browse Auctions', ['auction/index'], ['class' => 'btn btn-primary btn-lg']) ?>
            <?= Html::a('Sell Your Car', ['auction/create'], ['class' => 'btn btn-outline-primary btn-lg']) ?>
        </div>
    </div>

    <h2 class="mb-4">Live Auctions</h2>
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '@app/views/auction/_card',
        'layout' => "<div class=\"row g-4\">{items}</div>\n{pager}",
        'itemOptions' => ['class' => 'col-md-4'],
        'emptyText' => '<div class="alert alert-info">No live auctions yet. Be the first to create one!</div>',
    ]) ?>
</div>
