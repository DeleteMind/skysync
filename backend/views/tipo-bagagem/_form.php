<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\TipoBagagem $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="tipo-bagagem-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>

    <?= $form->field($model, 'nome')->textInput(['maxlength' => true]) ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'peso_maximo')->textInput(['maxlength' => true])
                    ->label("Peso") ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'preco')->textInput(['maxlength' => true])
                    ->label("Preço") ?>
        </div>
    </div>



    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
