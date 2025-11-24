<?php

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\widgets\DetailView;
use yii\widgets\Pjax;
use yii\helpers\HtmlPurifier;

/** @var yii\web\View $this */
/** @var app\models\Auction $model */
/** @var app\models\forms\BidForm $bidForm */
/** @var yii\data\ActiveDataProvider $bidProvider */

$this->title = $model->car->year . ' ' . $model->car->make . ' ' . $model->car->model;
$countdownId = 'countdown-' . $model->id;
?>

<div class="auction-view row">
    <div class="col-md-7">
        <div id="gallery" class="mb-4">
            <?php foreach ($model->car->images as $image): ?>
                <img class="img-fluid mb-2" src="<?= Html::encode(Yii::$app->storage->getUrl($image->path)) ?>" alt="Car image">
            <?php endforeach; ?>
        </div>

        <?= DetailView::widget([
            'model' => $model,
            'attributes' => [
                [
                    'label' => 'Status',
                    'value' => ucfirst($model->status),
                ],
                [
                    'label' => 'Current Price',
                    'value' => Yii::$app->formatter->asCurrency($model->current_price),
                ],
                [
                    'label' => 'Ends',
                    'value' => Yii::$app->formatter->asDatetime($model->end_time),
                ],
                [
                    'label' => 'Mileage',
                    'value' => Yii::$app->formatter->asInteger($model->car->mileage) . ' miles',
                ],
                [
                    'label' => 'Description',
                    'format' => 'html',
                    'value' => HtmlPurifier::process(nl2br(Html::encode($model->car->description ?? ''))),
                ],
            ],
        ]) ?>
    </div>
    <div class="col-md-5">
        <div class="card mb-4">
            <div class="card-body">
                <h4 class="card-title">Current bid</h4>
                <p class="display-6"><?= Yii::$app->formatter->asCurrency($model->current_price) ?></p>
                <p class="text-muted mb-1">Auction ends in:</p>
                <div id="<?= $countdownId ?>" data-countdown="<?= $model->end_time ?>" class="h4"></div>

                <?php if (Yii::$app->user->isGuest): ?>
                    <p><?= Html::a('Login to bid', ['site/login'], ['class' => 'btn btn-primary w-100']) ?></p>
                <?php else: ?>
                    <?php $form = ActiveForm::begin([
                        'id' => 'bid-form',
                        'action' => ['bid/create', 'id' => $model->id],
                        'options' => ['data-pjax' => 0],
                    ]); ?>
                    <?= $form->field($bidForm, 'amount')->input('number', ['step' => '0.01', 'min' => $model->current_price]) ?>
                    <div class="d-grid">
                        <?= Html::submitButton('Place Bid', ['class' => 'btn btn-success']) ?>
                    </div>
                    <?php ActiveForm::end(); ?>
                <?php endif; ?>
            </div>
        </div>

        <h4>Bid History</h4>
        <?php Pjax::begin(['id' => 'bid-list', 'timeout' => 0]); ?>
        <?= GridView::widget([
            'dataProvider' => $bidProvider,
            'tableOptions' => ['class' => 'table'],
            'columns' => [
                [
                    'label' => 'Bidder',
                    'value' => fn($bid) => $bid->bidder->username,
                ],
                [
                    'label' => 'Amount',
                    'value' => fn($bid) => Yii::$app->formatter->asCurrency($bid->price),
                ],
                [
                    'label' => 'Time',
                    'value' => fn($bid) => Yii::$app->formatter->asRelativeTime($bid->created_at),
                ],
            ],
        ]) ?>
        <?php Pjax::end(); ?>
    </div>
</div>

<?php
$js = <<<JS
const countdownEl = document.getElementById('$countdownId');
if (countdownEl) {
    const interval = setInterval(() => {
        const endsAt = parseInt(countdownEl.dataset.countdown) * 1000;
        const diff = endsAt - Date.now();
        if (diff <= 0) {
            countdownEl.textContent = 'Auction ended';
            clearInterval(interval);
            return;
        }
        const minutes = Math.floor(diff / 60000);
        const seconds = Math.floor((diff % 60000) / 1000);
        countdownEl.textContent = minutes + 'm ' + seconds + 's';
    }, 1000);
}
const bidForm = document.getElementById('bid-form');
if (bidForm) {
    bidForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const formData = new FormData(bidForm);
        fetch(bidForm.action, {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: formData
        }).then(resp => resp.json()).then(data => {
            if (data.success) {
               bidForm.reset();
               $.pjax.reload({container: '#bid-list'});
            } else {
               alert(data.message || 'Unable to place bid.');
            }
        });
    });
    setInterval(() => $.pjax.reload({container: '#bid-list'}), 2000);
}
JS;
$this->registerJs($js);

