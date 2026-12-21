<?php

use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;
use common\models\Aviao;
use common\models\Aeroporto;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */
/** @var common\models\Aviao $model */
/** @var common\models\Aeroporto $model */
/** @var yii\widgets\ActiveForm $form */

    // transforma uma lista de objetos num array
    $avioes = ArrayHelper::map(
        Aviao::find()->where(['estado' => 'ativo'])->all(),
        'id',
        fn($a) => $a->matricula . ' — ' . $a->modelo . ' (' . $a->companhiaAerea->nome . ')' // recebe cada aviao
    );


    $aeroportos = ArrayHelper::map(
        Aeroporto::find()->where(['not', ['codigo_iata' => null]])->orderBy('nome')->all(),
        'id',
        fn($a) => $a->codigo_iata . ' — ' . $a->nome
    );

    ?>

<div class="voo-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>


    <!-- NUMERO DO VOO/aviao e ESTADO-->

    <div class="row">
        <div class="col-md-6">
            <?php if (!$model->isNewRecord): ?>
                <?= $form->field($model, 'numero')->textInput(['maxlength' => true, 'readonly' => true]) ?>
            <?php endif; ?>

            <?= $form->field($model, 'aviao_id')->dropDownList($avioes, ['prompt' => 'Escolha o avião'])
                    ->label('Avião') ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'estado')->dropDownList([
                    'agendado' => 'Agendado', 'embarque' => 'Embarque', 'partiu' => 'Partiu',
                    'aterrou' => 'Aterrou', 'atrasado' => 'Atrasado', 'cancelado' => 'Cancelado',
            ]) ?>
        </div>
    </div>



    <!-- AEROPORTO ORIGEM E DESTINO -->
    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'aeroporto_origem_id')->dropDownList($aeroportos, ['prompt' => 'Origem'])
            ->label('Aeroporto Origem') ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'aeroporto_destino_id')->dropDownList($aeroportos, ['prompt' => 'Destino'])
            ->label('Aeroporto Destino') ?>
        </div>
    </div>


    <!-- HORA DE PARTIDA E CHEGADA -->
    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'hora_partida')->input('datetime-local', [
                    'value' => $model->hora_partida ? date('Y-m-d\TH:i', strtotime($model->hora_partida)) : null,
                    'onclick' => 'this.showPicker()', ]) ?> <!-- para clicar em qualquer lado da barra -->
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'hora_chegada')->input('datetime-local', [
                    'value' => $model->hora_chegada ? date('Y-m-d\TH:i', strtotime($model->hora_chegada)) : null,
                    'onclick' => 'this.showPicker()', ]) ?>
        </div>
    </div>


    <!-- HORAS PREVISTAS -->
    <!-- se não for uma criação de um voo entra no if-->
    <?php if (!$model->isNewRecord): ?>
        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'hora_partida_prevista')->input('datetime-local', [
                        'value' => $model->hora_partida_prevista ? date('Y-m-d\TH:i', strtotime($model->hora_partida_prevista)) : null,
                        'onclick' => 'this.showPicker()', ]) ?> <!-- para clicar em qualquer lado da barra -->
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'hora_chegada_prevista')->input('datetime-local', [
                        'value' => $model->hora_chegada_prevista ? date('Y-m-d\TH:i', strtotime($model->hora_chegada_prevista)) : null,
                        'onclick' => 'this.showPicker()', ]) ?>
            </div>
        </div>
    <?php endif; ?>


    <!-- PREÇO e PORTA DE EMBARQUE -->

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'preco_base')->textInput(['maxlength' => true])
                    ->label('Preço') ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'porta_embarque')->textInput(['maxlength' => true])->label('Porta de Embarque') ?>
        </div>
    </div>


    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
