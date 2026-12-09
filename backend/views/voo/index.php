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
            [
                    'attribute' => 'aviao_id',
                    'label' => 'Avião',
                    'value' => 'aviao.modelo',
                    'filter' => $avioes,
                    'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'],
            ],
            [
                    'attribute' => 'aeroporto_origem_id',
                    'label' => 'Origem',
                    'value' => 'aeroportoOrigem.nome',
                    'filter' => $aeroportos,
                    'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todas'],
            ],
            [
                    'attribute' => 'aeroporto_destino_id',
                    'label' => 'Destino',
                    'value' => 'aeroportoDestino.nome',
                    'filter' => $aeroportos,
                    'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'],
            ],
            [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {delete} {escalas}',
                    'buttons' => [
                            'escalas' => function ($url, $model) {
                                return Html::a(
                                        '<i class="fas fa-route"></i>',                       // o ícone
                                        ['escala/create', 'voo_id' => $model->id, '#' => 'escalas'],       // a view do voo, na zona das escalas
                                        ['title' => 'Criar Escalas', 'aria-label' => 'Escalas']     // texto ao passar o rato
                                );
                            },
                    ],
            ],
        ],
    ]); ?>


</div>
