<?php

use common\models\Bilhete;
use yii\data\ActiveDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */

$voo = $model->voo;
$this->title = $model->numero;

$partida = strtotime($voo->hora_partida_prevista);
$chegada = strtotime($voo->hora_chegada_prevista);
$iata = fn($a) => $a->codigo_iata ?: $a->codigo;
$euros = fn($v) => number_format((float) $v, 2, ',', ' ') . '&nbsp;€';

if ($model->estado == Bilhete::ESTADO_CANCELADO) {
    $badge = ['danger', 'Cancelado'];
} elseif ($model->estado == Bilhete::ESTADO_UTILIZADO) {
    $badge = ['', 'Concluído'];
} elseif ($model->check_in) {
    $badge = ['ok', 'Check-in feito'];
} elseif ($model->estado == Bilhete::ESTADO_RESERVADO) {
    $badge = ['warn', 'Reservado'];
} else {
    $badge = ['info', 'Pago'];
}

// Só se pode cancelar antes da partida e se ainda não foi cancelado/utilizado
$podeCancelar = $partida > time()
    && in_array($model->estado, [Bilhete::ESTADO_RESERVADO, Bilhete::ESTADO_PAGO]);
?>
<div class="bilhete-view">

    <div class="page-head">
        <div class="breadcrumb">
            <?= Html::a('Os meus bilhetes', ['index']) ?>
            <i data-lucide="chevron-right"></i>
            <span class="mono"><?= Html::encode($model->numero) ?></span>
        </div>
        <div class="row between wrap">
            <h1 class="page-title" style="font-size: 44px">
                <?= Html::encode($voo->aeroportoOrigem->nome) ?> → <?= Html::encode($voo->aeroportoDestino->nome) ?>
            </h1>
            <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
        </div>
        <p class="small subtle mono" style="margin-top: 8px">
            <?= Html::encode($model->numero) ?> · <?= Html::encode($model->passageiro->nome) ?>
        </p>
    </div>

    <div class="detail-layout">
        <div class="stack" style="--gap: 24px">

            <!-- Dados do voo -->
            <div class="ticket">
                <div class="ticket-main">
                    <div class="row between">
                        <span class="eyebrow">Voo <?= Html::encode($voo->numero) ?></span>
                        <span class="small muted"><?= Html::encode($voo->aviao->companhiaAerea->nome ?? '') ?></span>
                    </div>
                    <div class="ticket-big">
                        <div>
                            <div class="iata"><?= Html::encode($iata($voo->aeroportoOrigem)) ?></div>
                            <div class="small muted"><?= date('d/m/Y H:i', $partida) ?></div>
                        </div>
                        <i data-lucide="plane" style="width: 28px; height: 28px; color: var(--accent)"></i>
                        <div style="text-align: right">
                            <div class="iata"><?= Html::encode($iata($voo->aeroportoDestino)) ?></div>
                            <div class="small muted"><?= date('d/m/Y H:i', $chegada) ?></div>
                        </div>
                    </div>
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['tag' => 'div', 'class' => 'ticket-fields'],
                        'template' => '<div><div class="k">{label}</div><div class="v">{value}</div></div>',
                        'attributes' => [
                            'passageiro.nome:text:Passageiro',
                            'passageiro.numero_documento:text:Documento',
                            [
                                'label' => 'Porta',
                                'value' => $voo->porta_embarque ?: '—',
                            ],
                            [
                                'label' => 'Comprado',
                                'value' => date('d/m/Y', strtotime($model->data_compra)),
                            ],
                        ],
                    ]) ?>
                </div>
                <div class="ticket-stub">
                    <i data-lucide="ticket" style="width: 48px; height: 48px; color: var(--ink-3)"></i>
                    <div class="mono small" style="font-weight: 600"><?= Html::encode($model->numero) ?></div>
                </div>
            </div>

            <!-- Bagagem (RF-FO-18 a RF-FO-22) -->
            <section class="card">
                <div class="card-head">
                    <h3>Bagagem</h3>
                </div>
                <?= GridView::widget([
                    'dataProvider' => new ActiveDataProvider(['query' => $model->getBagagems(), 'pagination' => false]),
                    'layout' => '{items}',
                    'options' => ['class' => 'table-wrap'],
                    'tableOptions' => ['class' => 'table'],
                    'emptyText' => 'Só bagagem de mão.',
                    'columns' => [
                        'tipoBagagem.nome:text:Tipo',
                        [
                            'attribute' => 'peso',
                            'label' => 'Peso',
                            'value' => fn($b) => (float) $b->peso . ' kg',
                            'contentOptions' => ['class' => 'mono'],
                        ],
                        [
                            'attribute' => 'preco',
                            'label' => 'Preço',
                            'format' => 'raw',
                            'value' => fn($b) => $euros($b->preco),
                            'headerOptions' => ['class' => 'right'],
                            'contentOptions' => ['class' => 'right'],
                        ],
                    ],
                ]) ?>
            </section>
        </div>

        <!-- Resumo e ações -->
        <aside class="card book">
            <div class="summary-line">
                <span class="muted">Preço base do voo</span>
                <span><?= $euros($voo->preco_base) ?></span>
            </div>
            <div class="summary-line">
                <span class="muted">Bagagem</span>
                <span><?= $euros(array_sum(array_map(fn($b) => $b->preco, $model->bagagems))) ?></span>
            </div>
            <div class="summary-total">
                <b>Total do bilhete</b>
                <span class="price"><?= $euros($model->preco_total) ?></span>
            </div>

            <div class="stack" style="--gap: 10px; margin-top: 20px">
                <?php if ($model->check_in): ?>
                    <?= Html::a('<i data-lucide="qr-code"></i> Cartão de embarque', ['/checkin/view', 'id' => $model->id], ['class' => 'btn btn-accent btn-block']) ?>
                <?php elseif ($podeCancelar): ?>
                    <?= Html::a('<i data-lucide="qr-code"></i> Fazer check-in', [
                        '/checkin/index',
                        'CheckinSearch[numero]' => $model->numero,
                        'documento' => $model->passageiro->numero_documento,
                    ], ['class' => 'btn btn-accent btn-block']) ?>
                <?php endif ?>

                <?php if ($podeCancelar): ?>
                    <!-- Cancelar = muda o estado para "cancelado" através da actionUpdate -->
                    <?= Html::beginForm(['update', 'id' => $model->id], 'post') ?>
                        <?= Html::hiddenInput('Bilhete[estado]', Bilhete::ESTADO_CANCELADO) ?>
                        <?= Html::submitButton('<i data-lucide="ban"></i> Cancelar bilhete', [
                            'class' => 'btn btn-danger btn-block',
                            'data-confirm' => 'Tem a certeza que quer cancelar este bilhete?',
                        ]) ?>
                    <?= Html::endForm() ?>
                <?php endif ?>
            </div>

            <?php if ($podeCancelar): ?>
                <div class="alert warn" style="margin-top: 20px">
                    <i data-lucide="triangle-alert"></i>
                    <div class="small">Pode cancelar este bilhete até à partida do voo.</div>
                </div>
            <?php endif ?>
        </aside>
    </div>

</div>
