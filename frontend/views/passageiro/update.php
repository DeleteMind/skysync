<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Passageiro $model */

//Alterar o título para estar mais compatível com o FrontEnd
$this->title = 'Editar os meus dados';
$this->params['breadcrumbs'][] = ['label' => 'Perfil', 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="passageiro-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
            'model' => $model,
    ]) ?>

</div>