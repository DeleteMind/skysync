<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\Voo;
use common\models\Aeroporto;

/** @var yii\web\View $this */
/** @var common\models\Escala $model */
/** @var common\models\Voo $model */
/** @var common\models\Aeroporto $model */
/** @var yii\widgets\ActiveForm $form */

    $voos = ArrayHelper::map(Voo::find()->orderBy('hora_partida')->all(), 'id',
            fn($v) => $v->numero . ' — ' . $v->hora_partida);
    $aeroportos = ArrayHelper::map(
            Aeroporto::find()->where(['not', ['codigo_iata' => null]])->orderBy('nome')->all(), 'id',
            fn($a) => $a->codigo_iata . ' — ' . $a->nome);
    ?>

<div class="escala-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- para colocar os erros a vermelho -->
    <?= $form->errorSummary($model, [
            'header' => '<strong><i class="fas fa-exclamation-triangle"></i> Corrija os seguintes erros:</strong>',
            'class' => 'alert alert-danger',
    ]) ?>


    <!-- o voo vem sempre do link da página do voo -->
    <p><strong>Voo:</strong> <?= $model->voo->numero ?></p>


    <?php if ($model->isNewRecord): ?>
        <?= $form->field($model, 'aeroporto_id')
                ->dropDownList($aeroportos, ['prompt' => 'Escolha o Aeroporto'])
                ->label('Aeroporto') ?>
    <?php else: ?>
        <p><strong>Aeroporto:</strong> <?= $model->aeroporto->nome ?></p>
    <?php endif; ?>


    <?= $form->field($model, 'ordem')
            ->textInput() ?>


    <?= $form->field($model, 'hora_partida')
            ->input('datetime-local') ?>


    <?= $form->field($model, 'hora_chegada')
            ->input('datetime-local') ?>



    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

<!--    $model->voo, devolve um objeto Voo-->
    <?php if ($model->voo): ?>
        <h5>Escalas do voo <?= $model->voo->numero ?></h5>

        <?php if (empty($model->voo->escalas)): ?>
            <p>Não existem escalas para este voo</p>
        <?php else: ?>
            <table class="table table-striped">
                <tr>
                    <th>Ordem</th>
                    <th>Aeroporto</th>
                    <th>Partida</th>
                    <th>Chegada</th>
                    <th>Ações</th>   <!-- NOVO -->
                </tr>

                <?php foreach ($model->voo->escalas as $escala): ?>
                    <tr>
                        <td><?= $escala->ordem ?></td>
                        <td><?= $escala->aeroporto->nome ?></td>
                        <td><?= $escala->hora_partida ?></td>
                        <td><?= $escala->hora_chegada ?></td>

                        <!-- NOVO: botão para apagar esta escala -->
                        <td>
                            <?= Html::a('Apagar', ['delete', 'id' => $escala->id], [
                                    'class' => 'btn btn-danger btn-sm',
                                    'data' => [
                                            'confirm' => 'Tem a certeza que quer apagar esta escala?',
                                            'method' => 'post',
                                    ],
                            ]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>

</div>



<?php
$url = \yii\helpers\Url::to(['create', 'voo_id' => '']);

$this->registerJs("
    $('#escala-voo_id').on('change', function () {  // corre quado um utilizador esccolhe um voo
        var vooId = $(this).val();                  // dá o id do voo escolhido ex.: vooId = 2 
        window.location.href = '$url' + vooId;      // windows.location.href, atualiza a página e
                                                    //cria o url ex.: /escala/create?voo_id=2
    });
");
?>