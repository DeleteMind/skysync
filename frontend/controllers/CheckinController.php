<?php

namespace frontend\controllers;

use common\models\Bilhete;
use frontend\models\CheckinSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * CheckinController implements the CRUD actions for Bilhete model.
 */
class CheckinController extends Controller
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
     * Lists all Bilhete models.
     *
     * @return string
     */
    public function actionIndex()
    {
        // Model de pesquisa: guarda o numero do bilhete escrito no formulário
        // O load() lê o valor do URL (?CheckinSearch[numero]=...) e põe-no em $searchModel->numero
        $searchModel = new CheckinSearch();
        $searchModel->load($this->request->queryParams);

        $numero = trim((string) $searchModel->numero);
        $documento = trim((string) Yii::$app->request->get('documento'));

        $bilhete = null;   // bilhete encontrado
        $erro = null;

        // Só valida se o utilizador já submeteu o formulário
        if ($numero !== '') {
            // Procura o bilhete com aquele número exato
            $bilhete = Bilhete::findOne(['numero' => $numero]);


            // o documento tem de ser o do passageiro desse bilhete.
            // strcasecmp compara sem distinguir maiúsculas/minúsculas
            if (!$bilhete || strcasecmp($bilhete->passageiro->numero_documento, $documento) != 0) {
                $erro = 'Não encontrámos nenhum bilhete com estes dados.';
                $bilhete = null;
            } elseif ($bilhete->estado == Bilhete::ESTADO_CANCELADO) {
                $erro = 'Este bilhete foi cancelado.';
                $bilhete = null;
            } else {
                // O check-in abre 48 h antes e fecha 1 h antes da partida
                $partida = strtotime($bilhete->voo->hora_partida_prevista);
                if (!$bilhete->check_in && time() < $partida - 48 * 3600) {
                    $erro = 'O check-in deste voo só abre a ' . date('d/m/Y \à\s H:i', $partida - 48 * 3600) . '.';
                    $bilhete = null;
                } elseif (!$bilhete->check_in && time() > $partida - 3600) {
                    $erro = 'O check-in deste voo já fechou.';
                    $bilhete = null;
                }
            }
        }


        return $this->render('index', [
            'searchModel' => $searchModel,
            'documento' => $documento,
            'bilhete' => $bilhete,
            'erro' => $erro,
        ]);
    }

    /**
     * Displays a single Bilhete model.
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
     * Creates a new Bilhete model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Bilhete();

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
     * Updates an existing Bilhete model.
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
     * Deletes an existing Bilhete model.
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
     * Finds the Bilhete model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Bilhete the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Bilhete::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
