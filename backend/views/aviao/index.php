<?php

use common\models\Aviao;
use common\models\CompanhiaAerea;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\AviaoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Aviões';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="aviao-index">


    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <p>
        <?= Html::a('Adicionar avião', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
           // ['class' => 'yii\grid\SerialColumn'],

            //'id',
            'matricula',
            'modelo',
            'capacidade',

                [
                        'attribute' => 'companhia_aerea_id',   // o filtro e a ordenação usam este atributo
                        'label' => 'Companhia',
                        'value' => 'companhiaAerea.nome',      // mas o que se mostra é o nome
                        'filter' => ArrayHelper::map(
                                CompanhiaAerea::find()->orderBy('nome')->all(), 'id', 'nome'
                        ),
                        'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todas'],
                ],

                [
                        'attribute' => 'estado',
                        //o fn é uma forma curta de escrever uma função
                    //fn = function depois os parâmetros o => é a palavra devolve e
                    // e depois ucfirst torna a primeira letra do estado em Maiúsculas
                        'value' => fn($model) => ucfirst($model->estado),
                        'filter' => Aviao::optsEstado(),
                        'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'],
                ],

                [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update}',
                        'urlCreator' => function ($action, Aviao $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                ],
        ],
    ]); ?>


</div>
