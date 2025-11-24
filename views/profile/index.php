<?php

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

/** @var yii\web\View $this */
/** @var app\models\User $model */

$this->title = 'Profile';
?>
<div class="profile-index col-md-6">
    <h1><?= Html::encode($this->title) ?></h1>
    <p>Update your contact details used for notifications.</p>

    <?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'username')->textInput(['readonly' => true]) ?>
    <?= $form->field($model, 'email') ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-primary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>



