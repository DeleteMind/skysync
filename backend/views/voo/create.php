<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */

$this->title = 'Criar Voo';
$this->params['breadcrumbs'][] = ['label' => 'Voos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="voo-create">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
