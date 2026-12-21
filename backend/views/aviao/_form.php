<?php

use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;
use common\models\CompanhiaAerea;

/** @var yii\web\View $this */
/** @var common\models\Aviao $model */
/** @var yii\widgets\ActiveForm $form */

$companhias = ArrayHelper::map(CompanhiaAerea::find()->orderBy('nome')->all(), 'id', 'nome');
?>


<div class="aviao-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho + informação -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>


    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'companhia_aerea_id')->dropDownList($companhias, ['prompt' => 'Escolha a companhia']) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'estado')->dropDownList([ 'ativo' => 'Ativo', 'manutencao' => 'Em manutenção', 'inativo' => 'Inativo', ]) ?>
        </div>
    </div>


    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'matricula')->textInput(['maxlength' => true])
                    ->label("Matrícula") ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'modelo')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'capacidade')->textInput() ?>
        </div>
    </div>



    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
