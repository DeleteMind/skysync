<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Aviao $model */

$this->title = $model->matricula;
$this->params['breadcrumbs'][] = ['label' => 'Aviaos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="aviao-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            //'id',
            'matricula',
            'modelo',
            'capacidade',
            'companhiaAerea.nome:text:Companhia Aérea',
            'estado',
        ],
    ]) ?>

</div>
