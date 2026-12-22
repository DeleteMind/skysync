<?php

namespace frontend\controllers;

use common\models\Passageiro;
use common\models\User;
use frontend\models\PassageiroSearch;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PassageiroController implements the CRUD actions for Passageiro model.
 */
class PassageiroController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'actions' => ['update', 'delete'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                    ],
                ],
                // Eliminar conta só por POST
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Updates an existing Passageiro model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */public function actionUpdate($id) //este id é o id do user autenticado ou seja da tabela user
{
    if (!Yii::$app->user->can('editarDadosPassageiro')) {
        throw new ForbiddenHttpException('Não tem acesso.');
    }
    $user = User::findOne($id);

    //Acrescentado para não dar erro do Yii ao user
    // User inexistente ou sem passageiro
    if ($user == null || $user->passageiro == null) {
        throw new ForbiddenHttpException('Não tem permissão!');
    }

    // a linha de baixo usa a relação com o user para saber
    // qual o id da tabela passageiro a partir do parametro id da função actionView
    $idPassageiro = $user->passageiro->id;

    // Proteção para garantir que o passageiro veja e altere apenas o seu perfil
    if (Yii::$app->user->id == $user->passageiro->user_id) {
        $model = $this->findModel($idPassageiro);

        if ($this->request->isPost && $model->load($this->request->post())) {
            // o dono é sempre o user autenticado, nunca o que vem do formulário
            $model->user_id = Yii::$app->user->id;

            if ($model->save()) {
                return $this->redirect(['update', 'id' => $model->user_id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    } else {
        throw new ForbiddenHttpException();
    }
}

// Eliminar a MINHA conta e terminar a sessão
    public function actionDelete()
    {
        // RBAC: só passageiros
        if (!Yii::$app->user->can('apagarDadosPassageiro')) {
            throw new ForbiddenHttpException('Não tem acesso.');
        }

        // User autenticado (nunca um id vindo da URL)
        $user = Yii::$app->user->identity;

        // Desativa a conta (não apaga: mantém os bilhetes no histórico)
        $user->status = User::STATUS_DELETED;
        $user->save(false); // false = grava sem validar

        // Termina a sessão
        Yii::$app->user->logout();

        Yii::$app->session->setFlash('success', 'A sua conta foi eliminada.');
        return $this->goHome();
    }

    protected function findModel($id)
    {
        if (($model = Passageiro::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
