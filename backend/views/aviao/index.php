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
        'filterModel' => $searchModel, //Ativa a linha de filtros
        'columns' => [

            'matricula',
            'modelo',
            'capacidade',

                [
                        'attribute' => 'companhia_aerea_id',   // usado para filtrar e ordenar
                        'label' => 'Companhia',
                        'value' => 'companhiaAerea.nome',      // percorre a relação getCompanhiaAerea() e mostra o nome
                        'filter' => ArrayHelper::map(
                                CompanhiaAerea::find()->orderBy('nome')->all(), 'id', 'nome'
                        ),
                        'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todas'],
                ],

                [
                        'attribute' => 'estado',

                        //Sem isto aparecia o texto "<span...>". Impede ao Yii de escapar o HTML
                        'format' => 'raw',

                        'value' => function($model)
                        { return match ($model->estado)

                            //O match compara $model->estado com cada caso através do === e devolve o primeiro resultado que coincidir

                        {
                            Aviao::ESTADO_ATIVO      => Html::tag('span', 'Ativo', ['class' => 'badge badge-success']),
                            Aviao::ESTADO_MANUTENCAO => Html::tag('span', 'Em manutenção', ['class' => 'badge badge-warning']),
                            Aviao::ESTADO_INATIVO    => Html::tag('span', 'Inativo', ['class' => 'badge badge-danger']),
                            default                  => Html::tag('span', 'Desconhecido', ['class' => 'badge badge-secondary']),
                        };
                        },
                        'filter' => Aviao::optsEstado(),
                        'filterInputOptions' => ['class' => 'form-control', 'prompt' => 'Todos'],
                ],

            //Botões de ação por linha

                [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update}', //Apenas view e update, na lógica de negócio não se apaga o registo de um avião, este passa só para inativo
                        'urlCreator' => function ($action, Aviao $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                ],
        ],
    ]); ?>


</div>
