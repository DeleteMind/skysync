<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Aviao $model */

$this->title = 'Alterar dados do avião: ' . $model->matricula;
$this->params['breadcrumbs'][] = ['label' => 'Aviões', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="aviao-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
