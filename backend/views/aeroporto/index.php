<?php

use common\models\Aeroporto;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\AeroportoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Aeroportos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="aeroporto-index">


    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
            'pager' => ['class' => \yii\bootstrap4\LinkPager::class],
        'columns' => [
                //Alteração do form e remoção do # correspondente ao id
            //['class' => 'yii\grid\SerialColumn'],

            //'id',
            'codigo',
            'nome',
            'codigo_iata',
            'codigo_pais',
            [
                'class' => ActionColumn::className(),
                    //Para ficar só com a view, não faz sentido apagar e editar dados que vêm da API
                //são dados de referência e externos
                    'template' => '{view}',
                'urlCreator' => function ($action, Aeroporto $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
