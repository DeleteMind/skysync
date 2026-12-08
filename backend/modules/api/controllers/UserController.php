<?php

namespace backend\modules\api\controllers;

use yii\filters\auth\HttpBasicAuth;
use yii\rest\ActiveController;
use common\models\Passageiro;

class UserController extends ActiveController
{
    public $modelClass = 'common\models\User';

    // user autenticado (preenchido na função auth)
    public $user = null;


    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::className(),
            'auth' => [$this, 'auth'],
            'except' => ['registo'],   // o registo não pede login (ainda não há conta)
        ];
        return $behaviors;
    }

    // o nome 'auth' neste método tem de ser igual ao nome 'auth' na função behaviors
    public function auth($username, $password)
    {
        $user = \common\models\User::findByUsername($username);
        if ($user && $user->validatePassword($password))
        {
            $this->user = $user; // guarda quem fez o login
            return $user;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }


    // desliga TODAS as ações automáticas (ninguém pode listar, ver, criar, editar ou apagar users à mão)
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }


    // GET api/users/login
    // Na app: ecrã de Login. Se as credenciais estiverem certas, devolve os dados da conta
    public function actionLogin()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // só os campos que interessam (nunca o password_hash nem o auth_key)
        return [
            'id' => $this->user->id,
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => $passageiro,
        ];
    }


    // POST api/users/registo
    // Na app: ecrã "Criar conta"
    public function actionRegisto()
    {
        $request = \Yii::$app->request;

        $transaction = \Yii::$app->db->beginTransaction();

        // 1. criar o user
        $usermodel = new $this->modelClass;
        $usermodel->username = $request->getBodyParam('username');
        $usermodel->email = $request->getBodyParam('email');
        $usermodel->setPassword($request->getBodyParam('password', ''));
        $usermodel->generateAuthKey();
        $usermodel->status = $usermodel::STATUS_ACTIVE;

        if (!$usermodel->save()) {
            $transaction->rollBack();
            \Yii::$app->response->statusCode = 422;
            return $usermodel->getErrors();
        }

        // 2. criar o passageiro ligado ao user
        $passageiro = new Passageiro();
        $passageiro->user_id = $usermodel->id;
        $passageiro->nome = $request->getBodyParam('nome');
        $passageiro->tipo_documento = $request->getBodyParam('tipo_documento');
        $passageiro->numero_documento = $request->getBodyParam('numero_documento');
        $passageiro->nacionalidade = $request->getBodyParam('nacionalidade');
        $passageiro->contacto = $request->getBodyParam('contacto');

        if (!$passageiro->save()) {
            $transaction->rollBack();   // se o passageiro falhar, o user também é desfeito
            \Yii::$app->response->statusCode = 422;
            return $passageiro->getErrors();
        }

        // 3. dar o cargo passageiro (RBAC)
        $auth = \Yii::$app->authManager;
        $auth->assign($auth->getRole('passageiro'), $usermodel->id);

        $transaction->commit();

        return [
            'id' => $usermodel->id,
            'username' => $usermodel->username,
            'passageiro' => $passageiro,
        ];
    }


    // GET api/users/perfil  → ver o perfil
    // PUT api/users/perfil  → alterar o perfil
    // Na app: ecrã "O meu perfil"
    public function actionPerfil()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // se for PUT, altera os campos que a app enviar (os outros ficam como estão)
        if (\Yii::$app->request->isPut) {
            $request = \Yii::$app->request;
            $passageiro->nome = $request->getBodyParam('nome', $passageiro->nome);
            $passageiro->tipo_documento = $request->getBodyParam('tipo_documento', $passageiro->tipo_documento);
            $passageiro->numero_documento = $request->getBodyParam('numero_documento', $passageiro->numero_documento);
            $passageiro->nacionalidade = $request->getBodyParam('nacionalidade', $passageiro->nacionalidade);
            $passageiro->contacto = $request->getBodyParam('contacto', $passageiro->contacto);

            if (!$passageiro->save()) {
                \Yii::$app->response->statusCode = 422;
                return $passageiro->getErrors();
            }
        }

        return [
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => $passageiro,
        ];
    }
}