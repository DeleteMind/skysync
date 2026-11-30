<?php

use common\models\Aeroporto;
use common\models\Voo;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\ListView;
use yii\bootstrap5\LinkPager;

/** @var yii\web\View $this */
/** @var frontend\models\VooSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Voos';

// Lista de aeroportos para os filtros (id => "LIS · Lisboa")
$aeroportos = ArrayHelper::map(Aeroporto::find()->orderBy('nome')->all(), 'id', function ($a) {
    return ($a->codigo_iata ?: $a->codigo) . ' · ' . $a->nome;
});

// Estado do voo -> cor e texto do badge
$estados = [
    Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
    Voo::ESTADO_PARTIU => ['ok', 'Partiu'],
    Voo::ESTADO_ATERROU => ['', 'Aterrou'],
    Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
    Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
];
?>
<div class="voo-index">

    <div class="page-head" style="padding-bottom: 24px">
        <div class="breadcrumb">
            <a href="<?= Url::home() ?>">Início</a>
            <i data-lucide="chevron-right"></i>
            <span>Pesquisa</span>
        </div>
        <h1 class="page-title">Pesquisar <em class="serif">voos</em></h1>
    </div>

    <div class="results-layout">

        <!-- FILTROS (RF-FO-02) — usam os campos do VooSearch -->
        <aside class="card filters">
            <div class="row between" style="margin-bottom: 20px">
                <h3 style="font-size: 16px">Filtros</h3>
                <?= Html::a('Limpar', ['index'], ['class' => 'btn btn-text btn-sm']) ?>
            </div>

            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'fieldConfig' => [
                    'options' => ['class' => 'field filter-group'],
                    'inputOptions' => ['class' => 'select'],
                ],
            ]); ?>

            <?= $form->field($searchModel, 'aeroporto_origem_id')
                ->dropDownList($aeroportos, ['prompt' => 'Todas'])->label('Origem') ?>

            <?= $form->field($searchModel, 'aeroporto_destino_id')
                ->dropDownList($aeroportos, ['prompt' => 'Todos'])->label('Destino') ?>

            <?= $form->field($searchModel, 'estado')->dropDownList(
                ArrayHelper::getColumn($estados, 1),
                ['prompt' => 'Todos']
            )->label('Estado') ?>

            <?= $form->field($searchModel, 'numero')
                ->textInput(['class' => 'input', 'placeholder' => 'Ex.: TP1940'])->label('Nº do voo') ?>

            <?= Html::submitButton('<i data-lucide="search"></i> Pesquisar', ['class' => 'btn btn-accent btn-block', 'style' => 'margin-top: 20px']) ?>

            <?php ActiveForm::end(); ?>
        </aside>

        <!-- RESULTADOS (RF-FO-01, RF-FO-03) -->
        <section>
            <?= ListView::widget([
                'dataProvider' => $dataProvider,
                'itemView' => '_voo',                       // um cartão por voo (views/voo/_voo.php)
                'viewParams' => ['estados' => $estados],
                'layout' => "<p class=\"muted\" style=\"margin-bottom: 18px\">{summary}</p>\n<div class=\"stack\">{items}</div>\n<div style=\"margin-top: 24px\">{pager}</div>",
                'summary' => '<b style="color: var(--ink)">{totalCount}</b> voos encontrados',
                'options' => ['tag' => false],
                'itemOptions' => ['tag' => false],
                'pager' => ['class' => LinkPager::class],
                'emptyText' => '<span class="feature-icon"><i data-lucide="plane"></i></span>'
                    . '<h3>Nenhum voo corresponde aos filtros</h3>'
                    . '<p class="small" style="margin-top: 6px">Experimente outra origem, outro destino ou limpe os filtros.</p>',
                'emptyTextOptions' => ['class' => 'empty'],
            ]) ?>
        </section>
    </div>

</div>
