<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\forms\AuctionForm $model */

$this->title = 'Create Auction';
?>

<div class="auction-create">
    <h1><?= Html::encode($this->title) ?></h1>
    <p class="text-muted">Provide car information, upload photos, and schedule the auction window.</p>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>



