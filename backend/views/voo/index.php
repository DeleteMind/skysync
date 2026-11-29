<?php

use common\models\Voo;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\VooSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Voos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="voo-index">



    <p>
        <?= Html::a('Criar Voo', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            //['class' => 'yii\grid\SerialColumn'],

            //'id',
            'numero',
            'aviao.modelo:text:Avião',
                'aeroportoOrigem.nome:text:Origem',
                'aeroportoDestino.nome:text:Destino',
            //'hora_partida',
            //'hora_chegada',
            //'hora_partida_prevista',
            //'hora_chegada_prevista',
            //'preco_base',
            //'estado',
            //'porta_embarque',
            'escalasCount:text:Número de Escalas',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Voo $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
