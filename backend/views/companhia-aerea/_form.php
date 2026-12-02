<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\CompanhiaAerea $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="companhia-aerea-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>

    <?= $form->field($model, 'nome')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'codigo')->textInput(['maxlength' => true]) ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
