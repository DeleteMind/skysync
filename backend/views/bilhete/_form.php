<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="bilhete-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>

    <p><strong>Bilhete:</strong> <?= Html::encode($model->numero) ?></p>

    <p><strong>Data da compra:</strong> <?= Html::encode($model->data_compra) ?></p>

    <p><strong>Passageiro:</strong> <?= Html::encode($model->passageiro->nome) ?></p>

    <p><strong>Voo:</strong> <?= Html::encode($model->voo->numero) ?></p>

    <?php if ($model->check_in == 1): ?>
        <p><strong>Check-In:</strong> Feito</p>
    <?php else: ?>
        <?= $form->field($model, 'check_in')->dropDownList(['0' => 'Não Feito', '1' => 'Feito']) ?>
    <?php endif; ?>

        <?= $form->field($model, 'estado')->dropDownList(['reservado' => 'Reservado', 'pago' => 'Pago', 'cancelado' => 'Cancelado', 'utilizado' => 'Utilizado',]) ?>


    <?php if ($model->data_check_in != null): ?>
    <p><strong>Data Check IN:</strong> <?= Html::encode($model->data_check_in) ?></p>
    <?php endif; ?>

    <p><strong>Preço:</strong> <?= Html::encode($model->preco_total) ?></p>
    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
