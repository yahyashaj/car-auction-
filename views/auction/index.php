<?php

use yii\helpers\Html;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Live Auctions';
?>
<div class="auction-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="text-muted">Bid on vehicles from verified sellers. Listings auto-refresh as auctions end.</p>
        </div>
        <?= Html::a('Create Auction', ['create'], ['class' => 'btn btn-primary']) ?>
    </div>

    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '_card',
        'layout' => "<div class=\"row g-4\">{items}</div>\n{pager}",
        'itemOptions' => ['class' => 'col-md-4'],
    ]) ?>
</div>



