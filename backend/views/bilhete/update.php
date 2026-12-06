<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */

$this->title = 'Update Bilhete: ' . $model->numero;
$this->params['breadcrumbs'][] = ['label' => 'Bilhetes', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="bilhete-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
