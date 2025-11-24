<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\forms\AuctionForm $model */
/** @var app\models\Auction $auction */

$this->title = 'Update Auction #' . $auction->id;
?>

<div class="auction-update">
    <h1><?= Html::encode($this->title) ?></h1>
    <p class="text-muted">Adjust timing, pricing, or vehicle information. Images can be managed separately.</p>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>



