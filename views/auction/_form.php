<?php

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

/** @var app\models\forms\AuctionForm $model */
?>

<?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

<div class="row">
    <div class="col-md-6">
        <h4>Car Details</h4>
        <?= $form->field($model, 'make') ?>
        <?= $form->field($model, 'model') ?>
        <?= $form->field($model, 'year') ?>
        <?= $form->field($model, 'mileage') ?>
        <?= $form->field($model, 'vin') ?>
        <?= $form->field($model, 'condition') ?>
    </div>
    <div class="col-md-6">
        <h4>Auction Settings</h4>
        <?= $form->field($model, 'start_time')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM']) ?>
        <?= $form->field($model, 'end_time')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM']) ?>
        <?= $form->field($model, 'starting_price') ?>
        <?= $form->field($model, 'reserve_price') ?>
    </div>
</div>

<?= $form->field($model, 'description')->textarea(['rows' => 4]) ?>
<?= $form->field($model, 'images[]')->fileInput(['multiple' => true, 'accept' => 'image/*']) ?>

<div class="form-group mt-3">
    <?= Html::submitButton('Save Auction', ['class' => 'btn btn-primary']) ?>
</div>

<?php ActiveForm::end(); ?>



