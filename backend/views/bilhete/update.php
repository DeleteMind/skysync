<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */

$this->title = 'Alterar dados do bilhete: ' . $model->numero;
$this->params['breadcrumbs'][] = ['label' => 'Bilhetes', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="bilhete-update">



    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
