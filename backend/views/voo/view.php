<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */

$this->title = "Voo " . $model->numero;
$this->params['breadcrumbs'][] = ['label' => 'Voos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="voo-view">


    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            //'id',
            'numero',
            'aviao.modelo:text:Modelo',
            'aeroportoOrigem.nome:text:Origem',
            'aeroportoDestino.nome:text:Destino',
            'hora_partida:datetime',
            'hora_chegada:datetime',
            'hora_partida_prevista:datetime',
            'hora_chegada_prevista:datetime',
            'preco_base',
            'estado',
            'porta_embarque',
        ],
    ]) ?>

<!--
    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                        'confirm' => 'Are you sure you want to delete this item?',
                        'method' => 'post',
                ],
        ]) ?>
    </p>

-->

    <h4 class="mt-4">Escalas</h4>

    <?php if (empty($model->escalas)): ?>

        <p class="text-muted">Voo direto, sem escalas.</p>

    <?php else: ?>

    <p> Número de Escalas do Voo : <?=$model->getEscalasCount()?></p>

        <table class="table table-striped table-bordered">
            <thead>
            <tr>
                <th>Ordem</th>
                <th>Aeroporto</th>
                <th>Chegada</th>
                <th>Partida</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($model->escalas as $escala): ?>
                <tr>
                    <td><?= Html::encode($escala->ordem) ?></td>
                    <td><?= Html::encode($escala->aeroporto->nome) ?> (<?= Html::encode($escala->aeroporto->codigo_iata) ?>)</td>
                    <td><?= Yii::$app->formatter->asDatetime($escala->hora_chegada, 'php:d/m/Y H:i') ?></td>
                    <td><?= Yii::$app->formatter->asDatetime($escala->hora_partida, 'php:d/m/Y H:i') ?></td>


                    <!-- NOVO: botão para editar esta escala -->
                    <td>
                            <?= Html::a('Editar', ['escala/update', 'id' => $escala->id], ['class' => 'btn btn-primary btn-sm']) ?>

                            <?= Html::a('Apagar', ['escala/delete', 'id' => $escala->id], [
                                    'class' => 'btn btn-danger btn-sm',
                                    'data' => [
                                            'confirm' => 'Tem a certeza que quer apagar esta escala?',
                                            'method' => 'post',
                                    ],
                            ]) ?>
                    </td>
                </tr>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

    <!--Cria um link html,'escalas/create' é a rota:
    Controller: escala =  EscalaController;
    Ação: create = actionUpdate;

    'voo_id' => $model->id ===  ?voo_id = 1 fica guardado no pedido, para o controller o ler depois com get('voo_id')

    -->
    <?= Html::a('Criar Escala', ['escala/create', 'voo_id' => $model->id], ['class' => 'btn btn-primary btn-sm']) ?>

</div>
