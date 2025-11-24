<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $stats */

$this->title = 'Admin Dashboard';
?>
<div class="admin-dashboard">
    <h1><?= Html::encode($this->title) ?></h1>
    <div class="row">
        <?php foreach ($stats as $label => $value): ?>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <p class="text-muted text-uppercase"><?= Html::encode($label) ?></p>
                        <h3><?= Html::encode($value) ?></h3>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>



