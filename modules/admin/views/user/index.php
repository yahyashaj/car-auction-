<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Manage Users';
?>
<div class="admin-user-index">
    <h1><?= Html::encode($this->title) ?></h1>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            'id',
            'username',
            'email:email',
            'role',
            'status',
            [
                'attribute' => 'created_at',
                'format' => ['datetime'],
            ],
            [
                'class' => yii\grid\ActionColumn::class,
                'template' => '{toggle}',
                'buttons' => [
                    'toggle' => fn($url, $model) => Html::a(
                        $model->status == \app\models\User::STATUS_ACTIVE ? 'Deactivate' : 'Activate',
                        ['toggle', 'id' => $model->id],
                        ['class' => 'btn btn-sm btn-outline-secondary', 'data-method' => 'post']
                    ),
                ],
            ],
        ],
    ]) ?>
</div>



