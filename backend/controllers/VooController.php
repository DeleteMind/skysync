<?php

namespace backend\controllers;

use common\models\Voo;
use backend\models\VooSearch;
use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use common\models\Aeroporto;
use common\models\Aviao;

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
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['gestor']],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    /**
     * Lists all Voo models.
     *
     * @return string
     */
    public function actionIndex()
    {

        $aeroportos = ArrayHelper::map(Aeroporto::find()->orderBy('nome')->all(), 'id', 'nome');
        $avioes = ArrayHelper::map(Aviao::find()->orderBy('modelo')->all(), 'id', 'matricula');


        if (!Yii::$app->user->can('verVoos')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }


        $searchModel = new VooSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'avioes' => $avioes,
            'aeroportos' => $aeroportos,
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
        if (!Yii::$app->user->can('verVoos')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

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

        if (!Yii::$app->user->can('adicionarVoos')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

        $model = new Voo();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // assim ao criar um voo, as horas partida e chegada sao iguais as previstas
                $model->hora_partida_prevista = $model->hora_partida;
                $model->hora_chegada_prevista = $model->hora_chegada;

                // gera o número do voo a partir da companhia do avião escolhido, depois do load porque o load é que preenche o aviao_id com o que foi escolhido no formulario
                $model->numero = $model->gerarNumero();

                if ($model->save()) {
                    return $this->redirect(['view', 'id' => $model->id]);
                }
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
        if (!Yii::$app->user->can('editarVoos')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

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
        if (!Yii::$app->user->can('apagarVoos')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }


        $model = $this->findModel($id);

        // um voo com bilhetes não se apaga
        if ($model->getBilhetes()->exists()) {
            Yii::$app->session->setFlash('error', 'Não é possível apagar um voo que já tem bilhetes. Alternativa: altere o estado para cancelado.');
            return $this->redirect(['index']);
        }

        $model->delete();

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
