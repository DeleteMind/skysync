<?php

use common\models\Bilhete;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\BilheteSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Bilhetes';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="bilhete-index">


    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
            'pager' => ['class' => \yii\bootstrap4\LinkPager::class],
        'columns' => [

            'numero:text:Número',
            [
                    'attribute' => 'passageiro_nome',  // variavel definida no BilheteSearch
                    'label' => 'Passageiro',
                    'value' => 'passageiro.nome', // metodo chamado no Model Bilhete

            ],
            [
                    'attribute' => 'voo_numero',
                    'label' => 'Voo',
                    'value' => 'voo.numero',

            ],
            [
                    'attribute' => 'preco_total',
                    'label' => 'Preço',
                    'filter' => false, // o false tira as caixas de cima
                    'value' => function ($model) {
                        return $model->preco_total . " €";
                    }
            ],
            [
                    'attribute' => 'check_in',
                    'label' => 'Check In',
                    'format' => 'raw',                                 // deixa o HTML do switch ser desenhado
                    'filterOptions'  => ['class' => 'text-center'],    // centra o filtro
                    'contentOptions' => ['class' => 'text-center'],    // centra o switch em cada linha
                    'value' => function ($model) {
                        $feito = $model->check_in == Bilhete::CHECKIN_FEITO;
                        $idCampo = 'checkin-' . $model->id;

                        // O switch do Bootstrap: uma checkbox + um label
                        $switch = '<div class="custom-control custom-switch" style="pointer-events: none">'
                                . Html::checkbox('checkin', $feito, ['class' => 'custom-control-input', 'id' => $idCampo])
                                . Html::label('', $idCampo, ['class' => 'custom-control-label'])
                                . '</div>';

                        // O link à volta é que envia o pedido para o actionToggleCheckin
                        return Html::a($switch, ['toggle-checkin', 'id' => $model->id], [
                                'class' => 'd-inline-block',
                                'title' => $feito ? 'Check-in feito' : 'Sem check-in',
                                'data' => [
                                        'method' => 'post',
                                        'confirm' => 'Alterar o check-in deste bilhete?',
                                ],
                        ]);
                    },
                    'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'],
                    'filter' => [
                            Bilhete::CHECKIN_FEITO => 'Feito',
                            Bilhete::CHECKIN_NAO   => 'Sem check-in',
                    ],
            ],
            [
                'class' => ActionColumn::className(),
                //'template' => '{view} {update}',
                'urlCreator' => function ($action, Bilhete $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],

        ],
    ]); ?>


</div>
