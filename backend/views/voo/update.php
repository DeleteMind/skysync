<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */

$this->title = 'Alterar dados do voo: ' . $model->numero;
$this->params['breadcrumbs'][] = ['label' => 'Voos', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="voo-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
