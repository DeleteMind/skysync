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
            //['class' => 'yii\grid\SerialColumn'],

            //'id',
            'numero',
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
            'preco_total',
            //'check_in',
            //'estado',
            //'data_compra',
            //'data_check_in',
                [
                        'attribute' => 'check_in', // Diz ao Yii que é sobre a coluna status do model que queremos mexer
                        'format' => 'raw',  // sem isto mostra o código cru, com isto o browser desenha o badge
                        'value' => function ($model) {
                            return $model->check_in == Bilhete::CHECKIN_FEITO
                                // fazer para ativo e inativo, isto é o que faz a badge verde e amarela
                                    ? Html::tag('span', 'Ativo', ['class' => 'badge badge-success'])
                                    : Html::tag('span', 'Inativo', ['class' => 'badge badge-warning']);
                        },
                        'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'], // primeira opção da lista: mostra todos

                        'filter' => [ // o Yii transforma a caixa de cima numa lista para escolher entre os três estados
                                Bilhete::CHECKIN_FEITO   => 'Ativo',
                                Bilhete::CHECKIN_NAO => 'Inativo',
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
