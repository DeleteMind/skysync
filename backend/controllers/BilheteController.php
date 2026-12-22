<?php

namespace backend\controllers;

use common\models\Bilhete;
use backend\models\BilheteSearch;
use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * BilheteController implements the CRUD actions for Bilhete model.
 */
class BilheteController extends Controller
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
                'actions' => [
                    'delete' => ['POST'],
                    'toggle-checkin' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all Bilhete models.
     *
     * @return string
     */
    public function actionIndex()
    {
        if(!Yii::$app->user->can('verBilhetes')){
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $searchModel = new BilheteSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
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
        if(!Yii::$app->user->can('verBilhetes')){
            throw new ForbiddenHttpException("Não tem acesso");
        }

        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Bilhete model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */

    /*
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
    }*/

    /**
     * Updates an existing Bilhete model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */


    public function actionUpdate($id)
    {
        if(!Yii::$app->user->can('editarBilhetes')){
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $model = $this->findModel($id);



        if ($this->request->isPost && $model->load($this->request->post())) {

            // bilhete cancelado não pode ficar com check-in
            if ($model->estado == Bilhete::ESTADO_CANCELADO) {
                $model->check_in = Bilhete::CHECKIN_NAO;
            }

            if ($model->check_in == 1) {
                // Fez check-in: grava a data de agora, se ainda não tiver
                if (!$model->data_check_in) {
                    $model->data_check_in = date('Y-m-d H:i:s');
                }
            } else {
                // Não fez check-in: limpa a data
                $model->data_check_in = null;
            }

            if ($model->save()) {
                return $this->redirect(['update', 'id' => $model->id]);
            }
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
        if(!Yii::$app->user->can('apagarBilhetes')){
            throw new ForbiddenHttpException("Não tem acesso");
        }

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


    public function actionToggleCheckin($id)
    {
        if (!Yii::$app->user->can('editarBilhetes')) {
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $model = $this->findModel($id);

        if ($model->check_in == Bilhete::CHECKIN_FEITO) {
            // Estava feito → passa a não feito e limpa a data
            $model->check_in = Bilhete::CHECKIN_NAO;
            $model->data_check_in = null;
        } else {
            // Não estava feito → passa a feito e grava a data de agora
            $model->check_in = Bilhete::CHECKIN_FEITO;
            $model->data_check_in = date('Y-m-d H:i:s');
        }

        // se a validação falhar, bilhete não pago
        if (!$model->save()) {
            Yii::$app->session->setFlash('error', 'Só bilhetes pagos podem ter check-in.');
        }

        // Volta para a página de onde veio (mantém os filtros e a página da tabela)
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }
}
