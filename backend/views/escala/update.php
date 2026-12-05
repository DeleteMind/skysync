<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Escala $model */

$this->title = "Alterar dados da escala";
$this->params['breadcrumbs'][] = ['label' => 'Voos', 'url' => ['voo/index']];
$this->params['breadcrumbs'][] = ['label' => 'Voo ' . $model->voo->numero, 'url' => ['voo/view', 'id' => $model->voo_id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="escala-update">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
