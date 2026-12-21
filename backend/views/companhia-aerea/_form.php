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


    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'nome')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'codigo')->textInput(['maxlength' => true])->label("Código") ?>
        </div>
    </div>


    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
