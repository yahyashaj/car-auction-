<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var app\models\Auction $model */

$car = $model->car;
$image = $car->images[0]->thumbnail_path ?? $car->images[0]->path ?? null;
$imageUrl = $image ? Yii::$app->storage->getUrl($image) : 'https://via.placeholder.com/600x400?text=Car';
?>
<div class="card h-100 auction-card">
    <img src="<?= Html::encode($imageUrl) ?>" class="card-img-top" alt="<?= Html::encode($car->make . ' ' . $car->model) ?>">
    <div class="card-body d-flex flex-column">
        <h5 class="card-title"><?= Html::encode($car->year . ' ' . $car->make . ' ' . $car->model) ?></h5>
        <p class="card-text flex-grow-1">
            Current bid: <strong><?= Yii::$app->formatter->asCurrency($model->current_price) ?></strong><br>
            Ends <?= Yii::$app->formatter->asRelativeTime($model->end_time) ?>
        </p>
        <?= Html::a('View Auction', ['auction/view', 'id' => $model->id], ['class' => 'btn btn-outline-primary w-100']) ?>
    </div>
</div>



