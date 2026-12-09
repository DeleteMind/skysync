<?php

namespace backend\controllers;

use common\models\Bagagem;
use backend\models\BagagemSearch;
use common\models\Bilhete;
use common\models\TipoBagagem;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * BagagemController implements the CRUD actions for Bagagem model.
 */
class BagagemController extends Controller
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
     * Lists all Bagagem models.
     *
     * @return string
     */
    public function actionIndex()
    {
        if(!Yii::$app->user->can('verBagagem')){
            throw new ForbiddenHttpException("Não tem acesso.");
        }

        $searchModel = new BagagemSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Bagagem model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        if(!Yii::$app->user->can('verBagagem')){
            throw new ForbiddenHttpException("Não tem acesso.");
        }

        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Bagagem model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */

    public function actionCreate()
    {
        if(!Yii::$app->user->can('adicionarBagagem'))
        {
            throw new ForbiddenHttpException("Não tem acesso.");
        }

        $model = new Bagagem();

        $bilhetes =  ArrayHelper::map(Bilhete::find()->all(), 'id', 'numero');
        $tipos = ArrayHelper::map(TipoBagagem::find()->all(), 'id', 'nome');


        if ($model->load($this->request->post())) {
            // O load() já preencheu tipo_bagagem_id a partir de Bagagem[tipo_bagagem_id]
            $tipoBagagem = TipoBagagem::findOne($model->tipo_bagagem_id);

            if ($tipoBagagem !== null) {
                $model->peso = $tipoBagagem->peso_maximo; // ou ->peso, conforme o nome real da coluna
                $model->preco = $tipoBagagem->preco;
            }

            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
            'bilhetes' => $bilhetes,
            'tipos' => $tipos,
        ]);

    }

    /**
     * Updates an existing Bagagem model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        if(!Yii::$app->user->can('editarBagagem')){
            throw new ForbiddenHttpException("Não tem acesso.");
        }

        $model = $this->findModel($id);
        $tipos = ArrayHelper::map(TipoBagagem::find()->all(), 'id', 'nome');

        if ($this->request->post())
        {
            $tipoBagagem = TipoBagagem::findOne($model->tipo_bagagem_id);
            if ($tipoBagagem != null)
            {
                $model->preco = $tipoBagagem->preco;
                $model->peso = $tipoBagagem->peso_maximo;
            }

            if($model->save())
            {
                return $this->redirect(['view','id' => $model->id]);
            }
        }
        else
        {
            $model->loadDefaultValues();
        }

        return $this->render('update', [
            'model' => $model,
            'tipos' => $tipos,

        ]);
    }

    /**
     * Deletes an existing Bagagem model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        if(!Yii::$app->user->can('apagarBagagem')){
            throw new ForbiddenHttpException("Não tem acesso.");
        }

        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Bagagem model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Bagagem the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Bagagem::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
