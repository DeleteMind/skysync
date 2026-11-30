<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */
/** @var array $estados */

// Um cartão da lista de voos (usado pelo ListView em index.php)
$partida = strtotime($model->hora_partida_prevista);
$chegada = strtotime($model->hora_chegada_prevista);
$duracao = $chegada - $partida;
$escalas = $model->escalas;
$nEscalas = count($escalas);
$companhia = $model->aviao->companhiaAerea ?? null;
$badge = $estados[$model->estado] ?? ['', $model->estado];
$iata = fn($a) => $a->codigo_iata ?: $a->codigo;
?>
<article class="flight-card">
    <div class="flight-main">
        <div class="row between">
            <div class="airline">
                <?php if ($companhia): ?>
                    <span class="airline-logo" style="background: var(--accent)"><?= Html::encode($companhia->codigo) ?></span>
                    <span>
                        <b style="color: var(--ink)"><?= Html::encode($companhia->nome) ?></b>
                        · <span class="mono"><?= Html::encode($model->numero) ?></span>
                    </span>
                <?php else: ?>
                    <span class="mono"><?= Html::encode($model->numero) ?></span>
                <?php endif ?>
            </div>
            <span class="badge <?= $badge[0] ?>"><?= Html::encode($badge[1]) ?></span>
        </div>

        <div class="route">
            <div class="route-point">
                <div class="time"><?= date('H:i', $partida) ?></div>
                <div class="code"><?= Html::encode($iata($model->aeroportoOrigem) . ' · ' . $model->aeroportoOrigem->nome) ?></div>
            </div>
            <div class="route-line">
                <span class="meta"><?= floor($duracao / 3600) ?>h <?= floor(($duracao % 3600) / 60) ?>m</span>
                <div class="bar">
                    <?php if ($nEscalas == 0): ?>
                        <span class="plane"><i data-lucide="plane"></i></span>
                    <?php else: ?>
                        <?php foreach ($escalas as $i => $escala): ?>
                            <span class="stop" style="left: calc(<?= ($i + 1) * 100 / ($nEscalas + 1) ?>% - 4px)" title="<?= Html::encode($escala->aeroporto->nome) ?>"></span>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>
                <?php if ($nEscalas == 0): ?>
                    <span class="meta" style="color: var(--ok)">Direto</span>
                <?php else: ?>
                    <span class="meta" style="color: var(--warn)">
                        <?= $nEscalas ?> escala(s) · <?= Html::encode(implode(', ', array_map(fn($e) => $iata($e->aeroporto), $escalas))) ?>
                    </span>
                <?php endif ?>
            </div>
            <div class="route-point end">
                <div class="time"><?= date('H:i', $chegada) ?></div>
                <div class="code"><?= Html::encode($iata($model->aeroportoDestino) . ' · ' . $model->aeroportoDestino->nome) ?></div>
            </div>
        </div>
        <div class="xs subtle"><?= date('d/m/Y', $partida) ?></div>
    </div>

    <div class="flight-side">
        <div style="text-align: right">
            <div class="xs subtle">desde</div>
            <div class="price"><?= number_format((float) $model->preco_base, 2, ',', ' ') ?>&nbsp;€</div>
            <div class="xs subtle">por passageiro</div>
        </div>
        <?= Html::a('Selecionar <i data-lucide="arrow-right"></i>', ['view', 'id' => $model->id], ['class' => 'btn btn-primary btn-sm']) ?>
    </div>
</article>
