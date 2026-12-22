<?php

namespace frontend\controllers;

use common\models\Voo;
use frontend\models\PartidaChegadaSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;

class PartidaChegadaController extends Controller
{

    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                //ACF corre antes da action

                'access' => [
                    'class' => \yii\filters\AccessControl::class,
                    'rules' => [
                        [
                            'actions' => ['index', 'view'], //actions fora ficam bloqueadas
                            'allow' => true,
                            'roles' => ['?', '@'], // visitantes e utilizadores com sessão
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Voo models.
     *
     * @return string
     */
    public function actionIndex()
    {
        //Aplica os filtros do get
        $searchModel = new PartidaChegadaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        //Partidas: clone para não alterar a query original
        // A mesma pesquisa (com os filtros do PartidaChegadaSearch), ordenada de duas formas
        $partidasProvider = new ActiveDataProvider([
            'query' => (clone $dataProvider->query)->orderBy('hora_partida_prevista'),
            'pagination' => ['pageParam' => 'pag-partidas'], //paginação independente
        ]);

        //Só mostra as partidas futuras
        $partidasProvider->query->andWhere(['>=', 'hora_partida_prevista', date('Y-m-d H:i:s')]);

        //Chegadas: segundo clone da mesma pesquisa
        $chegadasProvider = new ActiveDataProvider([
            'query' => (clone $dataProvider->query)->orderBy('hora_chegada_prevista'),
            'pagination' => ['pageParam' => 'pag-chegadas'],
        ]);

        //Só mostra as chegadas futuras
        $chegadasProvider->query->andWhere(['>=', 'hora_chegada_prevista', date('Y-m-d H:i:s')]);

        //Estado => classe CSS + texto do badge
        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
            Voo::ESTADO_EMBARQUE => ['info live', 'Embarque'],
            Voo::ESTADO_PARTIU => ['ok live', 'Partiu'],
            Voo::ESTADO_ATERROU => ['', 'Aterrou'],
            Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
            Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];


        return $this->render('index', [
            'searchModel' => $searchModel,
            'partidasProvider' => $partidasProvider,
            'chegadasProvider' => $chegadasProvider,
            'estados' => $estados,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }


    //Devolve o voo ou erro 404
    protected function findModel($id)
    {
        if (($model = Voo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
