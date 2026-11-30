<?php

namespace frontend\controllers;

use common\models\Voo;
use frontend\models\VooSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

use yii\helpers\ArrayHelper;
use common\models\Aeroporto;
use common\models\Bilhete;

/**
 * VooController implements the CRUD actions for Voo model.
 */
class VooController extends Controller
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
        // Lista de aeroportos para os filtros (id => "LIS · Lisboa")
        $aeroportos = ArrayHelper::map(Aeroporto::find()->orderBy('nome')->all(), 'id', function ($a) {
            return ($a->codigo_iata ?: $a->codigo) . ' · ' . $a->nome;
        });

// Estado do voo -> cor e texto do badge
        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
            Voo::ESTADO_PARTIU => ['ok', 'Partiu'],
            Voo::ESTADO_ATERROU => ['', 'Aterrou'],
            Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
            Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];

        $searchModel = new VooSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'aeroportos' => $aeroportos,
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
        $model = VOO::findOne($id);

        $origem = $model->aeroportoOrigem;
        $destino = $model->aeroportoDestino;
        $companhia = $model->aviao->companhiaAerea ?? null;

        $partida = strtotime($model->hora_partida_prevista);
        $chegada = strtotime($model->hora_chegada_prevista);
        $duracao = $chegada - $partida;

        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
            Voo::ESTADO_PARTIU => ['ok', 'Partiu'],
            Voo::ESTADO_ATERROU => ['', 'Aterrou'],
            Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
            Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];
        $badge = $estados[$model->estado] ?? ['', $model->estado];

        // Lugares livres = capacidade do avião - bilhetes não cancelados
        $vendidos = $model->getBilhetes()->where(['!=', 'estado', Bilhete::ESTADO_CANCELADO])->count();
        $lugares = $model->aviao ? $model->aviao->capacidade - $vendidos : null;

        $iata = fn($aeroporto) => $aeroporto->codigo_iata ?: $aeroporto->codigo;

        return $this->render('view', [
            'model' => $this->findModel($id),
            'origem' => $origem,
            'destino' => $destino,
            'companhia' => $companhia,
            'partida' => $partida,
            'chegada' => $chegada,
            'duracao' => $duracao,
            'badge' => $badge,
            'lugares' => $lugares,
            'iata' => $iata,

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
