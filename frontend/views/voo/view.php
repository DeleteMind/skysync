<?php

use common\models\Bilhete;
use common\models\TipoBagagem;
use common\models\Voo;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */
/** @var yii\web\View $this */
/** Estas variáveis estão no VooController na action View */
/** @var common\models\Voo $model */
/** @var common\models\Aeroporto $origem */
/** @var common\models\Aeroporto $destino */
/** @var common\models\CompanhiaAerea|null $companhia */
/** @var int $partida */
/** @var int $chegada */
/** @var int $duracao */
/** @var array $badge */
/** @var int|null $lugares */
/** @var callable $iata */


?>
<div class="voo-view">

    <div class="page-head">
        <div class="breadcrumb">
            <a href="<?= Url::home() ?>">Início</a>
            <i data-lucide="chevron-right"></i>
            <?= Html::a('Pesquisa', ['index']) ?>
            <i data-lucide="chevron-right"></i>
            <span><?= Html::encode($model->numero) ?></span>
        </div>

        <div class="row wrap" style="gap: 10px; margin-bottom: 28px">
            <?php if ($companhia): ?>
                <span class="airline">
                    <span class="airline-logo" style="background: var(--accent)"><?= Html::encode($companhia->codigo) ?></span>
                    <b style="color: var(--ink)"><?= Html::encode($companhia->nome) ?></b>
                </span>
            <?php endif ?>
            <span class="mono small muted"><?= Html::encode($model->numero) ?></span>
            <span class="badge <?= $badge[0] ?>"><?= Html::encode($badge[1]) ?></span>
            <span class="small muted"><?= date('d/m/Y', $partida) ?></span>
        </div>

        <div class="big-route" style="display: grid; grid-template-columns: 1fr 2fr 1fr; align-items: center; gap: 24px; padding: 28px; border: 1px solid rgba(255,255,255,.08); border-radius: 20px; background: rgba(255,255,255,.03)">
            <div>
                <div class="iata" style="font-size: 56px; font-weight: 800; line-height: 1; letter-spacing: -.02em"><?= Html::encode($iata($origem)) ?></div>
                <div class="muted" style="margin-top: 10px; font-size: 14px; opacity: .65"><?= Html::encode($origem->nome) ?></div>
                <div class="mono" style="margin-top: 4px; font-size: 22px; font-weight: 600"><?= date('H:i', $partida) ?></div>
            </div>

            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px">
                <span style="font-size: 12px; text-transform: uppercase; letter-spacing: .08em; opacity: .6">
                    <?= floor($duracao / 3600) . 'h ' . floor(($duracao % 3600) / 60) . 'm' ?>
                </span>
                <div class="line" style="position: relative; width: 100%; height: 40px; display: flex; align-items: center; justify-content: center">
                    <span style="position: absolute; left: 0; right: 0; top: 50%; border-top: 2px dashed rgba(255,255,255,.2)"></span>
                    <span style="position: relative; width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: var(--accent, #8b5cf6); color: #fff">
                        <i data-lucide="plane" style="width: 18px; height: 18px; transform: rotate(45deg)"></i>
                    </span>
                </div>
                <span style="font-size: 12px; text-transform: uppercase; letter-spacing: .08em; opacity: .6">
                    <?= count($model->escalas) ? count($model->escalas) . ' escala(s)' : 'Direto' ?>
                </span>
            </div>

            <div style="text-align: right">
                <div class="iata" style="font-size: 56px; font-weight: 800; line-height: 1; letter-spacing: -.02em"><?= Html::encode($iata($destino)) ?></div>
                <div class="muted" style="margin-top: 10px; font-size: 14px; opacity: .65"><?= Html::encode($destino->nome) ?></div>
                <div class="mono" style="margin-top: 4px; font-size: 22px; font-weight: 600"><?= date('H:i', $chegada) ?></div>
            </div>
        </div>
    </div>

    <div class="detail-layout">
        <div class="stack" style="--gap: 28px">

            <!-- Detalhes (RF-FO-04) -->
            <?= DetailView::widget([
                    'model' => $model,
                    'options' => [
                            'tag' => 'div',
                            'class' => 'facts',
                            'style' => 'display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px',
                    ],
                    'template' => '<div class="fact" style="padding: 16px 18px; border: 1px solid rgba(255,255,255,.08); border-radius: 14px; background: rgba(255,255,255,.03)">'
                            . '<div class="k" style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; opacity: .65">{label}</div>'
                            . '<div class="v" style="font-size: 20px; font-weight: 600">{value}</div>'
                            . '</div>',
                    'attributes' => [
                            [
                                    'label' => '<i data-lucide="plane-takeoff" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Partida prevista',
                                    'format' => 'raw',
                                    'value' => '<span class="mono">' . date('H:i', $partida) . '</span>',
                            ],
                            [
                                    'label' => '<i data-lucide="plane-landing" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Chegada prevista',
                                    'format' => 'raw',
                                    'value' => '<span class="mono">' . date('H:i', $chegada) . '</span>',
                            ],
                            [
                                    'label' => '<i data-lucide="timer" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Duração',
                                    'value' => floor($duracao / 3600) . 'h ' . floor(($duracao % 3600) / 60) . 'm',
                            ],
                            [
                                    'label' => '<i data-lucide="door-open" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Porta de embarque',
                                    'value' => $model->porta_embarque ?: '—',
                            ],
                            [
                                    'label' => '<i data-lucide="plane" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Avião',
                                    'value' => $model->aviao->modelo ?? '—',
                            ],
                            [
                                    'label' => '<i data-lucide="clock" style="width: 15px; height: 15px; color: var(--accent, #8b5cf6)"></i>Horas reais',
                                    'value' => $model->hora_partida
                                            ? date('H:i', strtotime($model->hora_partida)) . ' – ' . ($model->hora_chegada ? date('H:i', strtotime($model->hora_chegada)) : '…')
                                            : 'Após a partida',
                            ],
                    ],
            ]) ?>

            <!-- Itinerário com escalas -->
            <section class="card">
                <div class="card-head">
                    <h3>Itinerário</h3>
                    <span class="small subtle"><?= count($model->escalas) ?> escala(s)</span>
                </div>
                <div class="timeline">
                    <div class="tl-item start">
                        <span class="tl-dot"></span>
                        <div class="row between">
                            <div>
                                <b><?= Html::encode($origem->nome) ?></b>
                                <span class="mono small subtle"><?= Html::encode($iata($origem)) ?></span>
                            </div>
                            <div class="mono" style="text-align: right"><div>parte <?= date('H:i', $partida) ?></div></div>
                        </div>
                    </div>

                    <?php foreach ($model->getEscalas()->orderBy('ordem')->all() as $escala): ?>
                        <div class="tl-item stop">
                            <span class="tl-dot"></span>
                            <div class="row between">
                                <div>
                                    <b><?= Html::encode($escala->aeroporto->nome) ?></b>
                                    <span class="mono small subtle"><?= Html::encode($iata($escala->aeroporto)) ?></span>
                                </div>
                                <div class="mono" style="text-align: right">
                                    <div class="small subtle">chega <?= date('H:i', strtotime($escala->hora_chegada)) ?></div>
                                    <div>parte <?= date('H:i', strtotime($escala->hora_partida)) ?></div>
                                </div>
                            </div>
                            <span class="tl-layover"><i data-lucide="clock"></i>Escala no aeroporto</span>
                        </div>
                    <?php endforeach ?>

                    <div class="tl-item end">
                        <span class="tl-dot"></span>
                        <div class="row between">
                            <div>
                                <b><?= Html::encode($destino->nome) ?></b>
                                <span class="mono small subtle"><?= Html::encode($iata($destino)) ?></span>
                            </div>
                            <div class="mono" style="text-align: right"><div class="small subtle">chega <?= date('H:i', $chegada) ?></div></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bagagem disponível (tabela tipo_bagagem) -->
            <section class="card">
                <div class="card-head">

                    <h3>Bagagem disponível</h3>
                    <span class="small subtle">adicionada na compra ou depois</span>
                </div>
                <div class="grid g-2">
                    <?php foreach (TipoBagagem::find()->orderBy('preco')->all() as $tipo): ?>
                        <div class="row" style="padding: 14px; border: 1px solid var(--line); border-radius: 12px">
                            <span class="feature-icon" style="width: 38px; height: 38px"><i data-lucide="luggage"></i></span>
                            <div class="grow">
                                <b class="small"><?= Html::encode($tipo->nome) ?></b>
                                <div class="xs subtle">até <?= (float) $tipo->peso_maximo ?> kg</div>
                            </div>
                            <b class="small"><?= $tipo->preco > 0 ? number_format((float) $tipo->preco, 2, ',', ' ') . '&nbsp;€' : 'Incluída' ?></b>
                            <?= Html::a('Adicionar', ['bagagem/create', 'bilhete_id' => $model->id, 'tipo_id' => $tipo->id], [
                                    'class' => 'btn btn btn-sm',
                                    'data' => [
                                            'method'  => 'post',
                                            'confirm' => 'Adicionar ' . $tipo->nome . ' ao bilhete?',
                                    ],
                            ]) ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        </div>

        <!-- Cartão de compra -->
        <aside class="card book">
            <div class="xs subtle">Preço base por passageiro</div>
            <div class="price" style="font-size: 40px"><?= number_format((float) $model->preco_base, 2, ',', ' ') ?>&nbsp;€</div>
            <hr class="divider" />
            <?php if ($lugares !== null): ?>
                <div class="summary-line">
                    <span class="muted">Lugares disponíveis</span>
                    <span><?= $lugares ?> lugares</span>
                </div>
            <?php endif ?>

            <?php if ($model->estado == Voo::ESTADO_AGENDADO || $model->estado == Voo::ESTADO_ATRASADO): ?>
                <?= Html::a('Comprar bilhete <i data-lucide="arrow-right"></i>', ['/bilhete/create', 'voo_id' => $model->id], [
                        'class' => 'btn btn-accent btn-lg btn-block',
                        'style' => 'margin-top: 18px',
                ]) ?>
                <p class="xs subtle" style="margin-top: 12px; text-align: center">
                    O preço final é confirmado pelo sistema antes do pagamento.
                </p>
            <?php else: ?>
                <p class="small muted" style="margin-top: 18px; text-align: center">Este voo já não está à venda.</p>
            <?php endif ?>
        </aside>
    </div>

</div>