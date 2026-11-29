<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\CompanhiaAerea $model */

$this->title = $model->nome;
$this->params['breadcrumbs'][] = ['label' => 'Companhia Aereas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="companhia-aerea-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            //'id',
            'nome',
            'codigo',
        ],
    ]) ?>

</div>
