<?php

namespace frontend\controllers;

use common\models\Voo;
use frontend\models\PartidaChegadaSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\data\ActiveDataProvider;

/**
 * PartidaChegadaController implements the CRUD actions for Voo model.
 */
class PartidaChegadaController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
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
        $searchModel = new PartidaChegadaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);


        // A mesma pesquisa (com os filtros do PartidaChegadaSearch), ordenada de duas formas
        $partidasProvider = new ActiveDataProvider([
            'query' => (clone $dataProvider->query)->orderBy('hora_partida_prevista'),
            'pagination' => ['pageParam' => 'pag-partidas'],
        ]);

        //Só mostra as partidas futuras
        $partidasProvider->query->andWhere(['>=', 'hora_partida_prevista', date('Y-m-d H:i:s')]);

        $chegadasProvider = new ActiveDataProvider([
            'query' => (clone $dataProvider->query)->orderBy('hora_chegada_prevista'),
            'pagination' => ['pageParam' => 'pag-chegadas'],
        ]);

        //Só mostra as chegadas futuras
        $chegadasProvider->query->andWhere(['>=', 'hora_chegada_prevista', date('Y-m-d H:i:s')]);


        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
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

    /**
     * Displays a single Voo model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Voo model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Voo();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Voo model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Voo model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Voo model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Voo the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Voo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
