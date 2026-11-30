<?php

use common\models\Bilhete;
use yii\helpers\Html;
use yii\bootstrap5\LinkPager;
use yii\data\ActiveDataProvider;
use yii\helpers\Url;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var frontend\models\BilheteSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Os meus bilhetes';
// Estado do bilhete -> cor e texto do badge
function badgeBilhete(Bilhete $b) {
    if ($b->estado == Bilhete::ESTADO_CANCELADO) return ['danger', 'Cancelado'];
    if ($b->estado == Bilhete::ESTADO_UTILIZADO) return ['', 'Concluído'];
    if ($b->check_in) return ['ok', 'Check-in feito'];
    if ($b->estado == Bilhete::ESTADO_RESERVADO) return ['warn', 'Reservado'];
    return ['info', 'Pago'];
}

$nome = Yii::$app->user->identity->passageiro->nome ?? Yii::$app->user->identity->username;
$iata = fn($a) => $a->codigo_iata ?: $a->codigo;
?>
<div class="bilhete-index">

    <div class="page-head row between wrap" style="align-items: flex-end">
        <div>
            <span class="eyebrow">Olá, <?= Html::encode(explode(' ', $nome)[0]) ?></span>
            <h1 class="page-title" style="margin-top: 12px">Os meus <em class="serif">bilhetes</em></h1>
        </div>
        <?= Html::a('<i data-lucide="plus"></i> Nova viagem', ['/voo/index'], ['class' => 'btn btn-primary']) ?>
    </div>

    <div class="tabs" data-tabs="">
        <button class="tab active" data-tab="prox">Próximas viagens (<?= $proximasProvider->getTotalCount() ?>)</button>
        <button class="tab" data-tab="hist">Histórico (<?= $historicoProvider->getTotalCount() ?>)</button>
    </div>

    <div class="tab-panel active" id="prox">
        <?= ListView::widget([
            'dataProvider' => $proximasProvider,
            'itemView' => '_bilhete',                    // uma linha por bilhete (views/bilhete/_bilhete.php)
            'viewParams' => ['historico' => false],
            'layout' => '<div class="stack" style="--gap: 12px">{items}</div><div style="margin-top: 20px">{pager}</div>',
            'options' => ['tag' => false],
            'itemOptions' => ['tag' => false],
            'pager' => ['class' => LinkPager::class],
            'emptyText' => '<span class="feature-icon"><i data-lucide="ticket"></i></span><h3>Não tem viagens marcadas</h3>'
                . '<p class="small" style="margin-top: 6px">' . Html::a('Pesquisar voos', ['/voo/index'], ['style' => 'font-weight: 600; color: var(--accent)']) . '</p>',
            'emptyTextOptions' => ['class' => 'empty'],
        ]) ?>
    </div>

    <div class="tab-panel" id="hist">
        <?= ListView::widget([
            'dataProvider' => $historicoProvider,
            'itemView' => '_bilheteHistorico',
            'viewParams' => ['historico' => true],
            'layout' => '<div class="stack" style="--gap: 12px">{items}</div><div style="margin-top: 20px">{pager}</div>',
            'options' => ['tag' => false],
            'itemOptions' => ['tag' => false],
            'pager' => ['class' => LinkPager::class],
            'emptyText' => '<span class="feature-icon"><i data-lucide="ticket"></i></span><h3>Ainda não tem histórico</h3>',
            'emptyTextOptions' => ['class' => 'empty'],
        ]) ?>
    </div>

</div>
