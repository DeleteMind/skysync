<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\TipoBagagem $model */

$this->title = 'Alterar dados do tipo de bagagem: ' . $model->nome;
$this->params['breadcrumbs'][] = ['label' => 'Tipo Bagagems', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="tipo-bagagem-update">
    

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
