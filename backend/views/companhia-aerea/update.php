<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\CompanhiaAerea $model */

$this->title = 'Alterar dados de: ' .  $model->nome;
$this->params['breadcrumbs'][] = ['label' => 'Companhia Aereas', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="companhia-aerea-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
