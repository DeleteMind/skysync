<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */

$voo = $model->voo;
$this->title = 'Cartão de embarque ' . $model->numero;

$partida = strtotime($voo->hora_partida_prevista);
$chegada = strtotime($voo->hora_chegada_prevista);
$iata = fn($a) => $a->codigo_iata ?: $a->codigo;
?>
<div class="bilhete-view ci-wrap" style="padding-top: 48px">

    <?php if ($model->check_in): ?>
        <!-- PASSO 3 — Cartão de embarque (RF-FO-25) -->
        <div class="alert ok" style="margin-bottom: 24px">
            <i data-lucide="circle-check"></i>
            <div>
                <b>Check-in feito.</b>
                <?php if ($model->data_check_in): ?>
                    Em <?= date('d/m/Y \à\s H:i', strtotime($model->data_check_in)) ?>.
                <?php endif ?>
            </div>
        </div>
    <?php else: ?>
        <div class="alert warn" style="margin-bottom: 24px">
            <i data-lucide="triangle-alert"></i>
            <div>Este bilhete ainda não tem check-in. <?= Html::a('Fazer check-in', ['index'], ['style' => 'font-weight: 600; text-decoration: underline']) ?></div>
        </div>
    <?php endif ?>

    <div class="ticket">
        <div class="ticket-main">
            <div class="row between">
                <span class="eyebrow">Cartão de embarque</span>
                <span class="airline">
                    <b style="color: var(--ink)"><?= Html::encode($voo->aviao->companhiaAerea->nome ?? '') ?></b>
                </span>
            </div>
            <div class="ticket-big">
                <div>
                    <div class="iata"><?= Html::encode($iata($voo->aeroportoOrigem)) ?></div>
                    <div class="small muted"><?= Html::encode($voo->aeroportoOrigem->nome) ?> · <?= date('H:i', $partida) ?></div>
                </div>
                <i data-lucide="plane" style="width: 28px; height: 28px; color: var(--accent)"></i>
                <div style="text-align: right">
                    <div class="iata"><?= Html::encode($iata($voo->aeroportoDestino)) ?></div>
                    <div class="small muted"><?= Html::encode($voo->aeroportoDestino->nome) ?> · <?= date('H:i', $chegada) ?></div>
                </div>
            </div>
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['tag' => 'div', 'class' => 'ticket-fields'],
                'template' => '<div><div class="k">{label}</div><div class="v">{value}</div></div>',
                'attributes' => [
                    'passageiro.nome:text:Passageiro',
                    'voo.numero:text:Voo',
                    [
                        'label' => 'Porta',
                        'value' => $voo->porta_embarque ?: '—',
                    ],
                    [
                        'label' => 'Embarque',
                        'value' => date('H:i', $partida - 35 * 60),   // 35 min antes da partida
                    ],
                ],
            ]) ?>
        </div>
        <div class="ticket-stub">
            <i data-lucide="qr-code" style="width: 96px; height: 96px; color: var(--ink)"></i>
            <div class="mono small" style="font-weight: 600"><?= Html::encode($model->numero) ?></div>
        </div>
    </div>

    <div class="row" style="justify-content: center; margin-top: 24px; flex-wrap: wrap">
        <button class="btn btn-ghost" onclick="window.print()">
            <i data-lucide="printer"></i>
            Imprimir
        </button>
        <a href="<?= Url::home() ?>" class="btn btn-primary">Concluir</a>
    </div>

</div>
