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
                'class' => ActionColumn::className(),
                //'template' => '{view} {update}',
                'urlCreator' => function ($action, Bilhete $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
