<?php

namespace backend\controllers;

use common\models\User;
use backend\models\UserSearch;
use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends Controller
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
                    ['allow' => true, 'roles' => ['admin']],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    /**
     * Lists all User models.
     *
     * @return string
     */
    public function actionIndex()
    {

        if (!Yii::$app->user->can('verUtilizadores')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

            $searchModel = new UserSearch();
            $dataProvider = $searchModel->search($this->request->queryParams);

            return $this->render('index', [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ]);
    }

    /**
     * Displays a single User model.
     * @param int $id
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        if (!Yii::$app->user->can('verUtilizadores')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new User model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    /*
    public function actionCreate()
    {
        $model = new User();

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
*/
    /**
     * Updates an existing User model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        if(!Yii::$app->user->can('editarUtilizadores')){
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $model = $this->findModel($id);

        // o admin não pode desativar a própria conta
        if ($this->request->isPost && $model->load($this->request->post()) && $model->id == Yii::$app->user->id) {
            $model->status = User::STATUS_ACTIVE;
        }

        if ($this->request->isPost && $model->save()) {

            // atualizar o cargo (vem da dropdown "role" do _form)
            if($model->id != Yii::$app->user->id){

                $auth = Yii::$app->authManager;
                $role = $auth->getRole($this->request->post('role'));

                // Só troca o cargo se o cargo enviado existir
                if ($role != null) {
                    $auth->revokeAll($model->id); // apaga todos os cargos do id escolhido
                    $auth->assign($role, $model->id); // guarda o novo cargo
                }
            }
            else {
                Yii::$app->session->setFlash('error', 'Não é possível alterar o seu próprio cargo');
            }

            return $this->redirect(['index', 'id' => $model->id]); // no fim da alteracao envia para o index
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {

        if (!Yii::$app->user->can('apagarUtilizadores')) {
            throw new ForbiddenHttpException('Não tem acesso');
        }

        $user = $this->findModel($id);

        // nao deixa o admin desativar a própria conta, assim fica sem acesso ao backend
        if ($user->id == Yii::$app->user->id) {
            Yii::$app->session->setFlash('error', 'Não pode desativar a sua própria conta.');
            return $this->redirect(['index']);
        }

        // metodo no common/Model do User
        $user->delete();


        return $this->redirect(['index']);
    }

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id
     * @return User the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = User::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
