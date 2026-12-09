<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\CompanhiaAerea $model */

$this->title = 'Companhia Aérea';
$this->params['breadcrumbs'][] = ['label' => 'Companhia Aereas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="companhia-aerea-create">



    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
