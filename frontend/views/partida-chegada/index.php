<?php

use common\models\Voo;
use yii\bootstrap5\LinkPager;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var frontend\models\PartidaChegadaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Partidas e chegadas';

$estados = [
    Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
    Voo::ESTADO_PARTIU => ['ok live', 'Partiu'],
    Voo::ESTADO_ATERROU => ['', 'Aterrou'],
    Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
    Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
];

// A mesma pesquisa (com os filtros do PartidaChegadaSearch), ordenada de duas formas
$partidasProvider = new ActiveDataProvider([
    'query' => (clone $dataProvider->query)->orderBy('hora_partida_prevista'),
    'pagination' => ['pageParam' => 'pag-partidas'],
]);
$chegadasProvider = new ActiveDataProvider([
    'query' => (clone $dataProvider->query)->orderBy('hora_chegada_prevista'),
    'pagination' => ['pageParam' => 'pag-chegadas'],
]);

// Opções comuns aos dois painéis
$painel = [
    'itemView' => '_linha',                      // uma linha por voo (views/partida-chegada/_linha.php)
    'options' => ['tag' => false],
    'itemOptions' => ['tag' => false],
    'pager' => ['class' => LinkPager::class],
    'emptyText' => 'Nenhum voo encontrado.',
    'emptyTextOptions' => ['class' => 'empty'],
];
$cabecalho = fn($local) => '<div class="board-row board-head"><div>Hora</div><div>Voo</div><div>' . $local
    . '</div><div>Companhia</div><div>Porta</div><div>Estado</div></div>';
?>
<div class="voo-index">

    <div class="page-head row between wrap" style="align-items: flex-end">
        <div>
            <span class="eyebrow">Painel do aeroporto</span>
            <h1 class="page-title" style="margin-top: 12px">Partidas &amp; <em class="serif">chegadas</em></h1>
        </div>
        <div style="text-align: right">
            <div class="clock" id="clock"><?= date('H:i') ?></div>
            <div class="small subtle" id="today"><?= date('d/m/Y') ?></div>
        </div>
    </div>

    <div class="tabs" data-tabs="">
        <button class="tab active" data-tab="dep">
            <span class="row" style="gap: 8px"><i data-lucide="plane-takeoff"></i>Partidas</span>
        </button>
        <button class="tab" data-tab="arr">
            <span class="row" style="gap: 8px"><i data-lucide="plane-landing"></i>Chegadas</span>
        </button>
    </div>

    <!-- Pesquisa pelo nº do voo (campo do PartidaChegadaSearch) -->
    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'board-tools']]); ?>
        <div class="input-icon">
            <i data-lucide="search"></i>
            <?= Html::activeTextInput($searchModel, 'numero', ['class' => 'input', 'placeholder' => 'Nº do voo']) ?>
        </div>
        <div class="row" style="gap: 8px">
            <?= Html::submitButton('Procurar', ['class' => 'btn btn-ghost btn-sm']) ?>
            <?= Html::a('Limpar', ['index'], ['class' => 'btn btn-text btn-sm']) ?>
        </div>
    <?php ActiveForm::end(); ?>

    <!-- PARTIDAS -->
    <div class="tab-panel active" id="dep">
        <?= ListView::widget($painel + [
            'dataProvider' => $partidasProvider,
            'viewParams' => ['tipo' => 'partida', 'estados' => $estados],
            'layout' => '<div class="board">' . $cabecalho('Destino') . '{items}</div><div style="margin-top: 20px">{pager}</div>',
        ]) ?>
    </div>

    <!-- CHEGADAS -->
    <div class="tab-panel" id="arr">
        <?= ListView::widget($painel + [
            'dataProvider' => $chegadasProvider,
            'viewParams' => ['tipo' => 'chegada', 'estados' => $estados],
            'layout' => '<div class="board">' . $cabecalho('Origem') . '{items}</div><div style="margin-top: 20px">{pager}</div>',
        ]) ?>
    </div>

    <?php if (Yii::$app->user->isGuest): ?>
        <div class="alert" style="margin-top: 20px">
            <i data-lucide="info"></i>
            <div>
                Para receber alertas sobre o seu voo,
                <?= Html::a('crie uma conta', ['/site/signup'], ['style' => 'font-weight: 600; text-decoration: underline']) ?>.
            </div>
        </div>
    <?php endif ?>

</div>

<?php $this->registerJs(<<<'JS'
// Relógio do painel
function relogio() {
  const agora = new Date();
  document.getElementById("clock").textContent = agora.toLocaleTimeString("pt-PT", { hour: "2-digit", minute: "2-digit" });
  document.getElementById("today").textContent = agora.toLocaleDateString("pt-PT", { weekday: "long", day: "numeric", month: "long" });
}
relogio();
setInterval(relogio, 30000);
JS); ?>
