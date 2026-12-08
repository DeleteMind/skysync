<?php

namespace backend\modules\api\controllers;

use yii\filters\auth\HttpBasicAuth;
use yii\rest\ActiveController;
use common\models\User;
use common\models\Passageiro;

class UserController extends ActiveController
{
    public $modelClass = 'common\models\User';

    // user autenticado (guardado na função auth)
    public $user = null;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::className(),
            'except' => ['registo'],   // o registo não pede login
            'auth' => [$this, 'auth'],
        ];
        return $behaviors;
    }

    public function auth($username, $password)
    {
        $user = User::findByUsername($username);
        if ($user && $user->validatePassword($password)) {
            $this->user = $user; // guardar user autenticado
            return $user;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }

    // desliga todas as ações automáticas
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }


    // GET api/users/login  → ecrã Login
    public function actionLogin()
    {
        return [
            'id' => $this->user->id,
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => Passageiro::findOne(['user_id' => $this->user->id]),
        ];
    }


    // POST api/users/registo  → ecrã "Criar conta"
    public function actionRegisto()
    {
        $request = \Yii::$app->request;

        // username e email não podem repetir
        if (User::findOne(['username' => $request->post('username')])) {
            \Yii::$app->response->statusCode = 422;
            return ['username' => ['Este username já está registado.']];
        }
        if (User::findOne(['email' => $request->post('email')])) {
            \Yii::$app->response->statusCode = 422;
            return ['email' => ['Este email já está registado.']];
        }

        // 1. criar o user
        $usermodel = new $this->modelClass;
        $usermodel->username = $request->post('username');
        $usermodel->email = $request->post('email');
        $usermodel->setPassword($request->post('password', ''));
        $usermodel->generateAuthKey();
        $usermodel->status = $usermodel::STATUS_ACTIVE;
        $usermodel->save();

        // 2. criar o passageiro ligado ao user
        $passageiro = new Passageiro();
        $passageiro->user_id = $usermodel->id;
        $passageiro->nome = $request->post('nome');
        $passageiro->tipo_documento = $request->post('tipo_documento');
        $passageiro->numero_documento = $request->post('numero_documento');
        $passageiro->nacionalidade = $request->post('nacionalidade');
        $passageiro->contacto = $request->post('contacto');

        // se o passageiro tiver erros, apaga o user criado e devolve os erros
        if (!$passageiro->save()) {
            $usermodel->delete();
            \Yii::$app->response->statusCode = 422;
            return $passageiro->getErrors();
        }

        // 3. cargo passageiro (RBAC)
        $auth = \Yii::$app->authManager;
        $auth->assign($auth->getRole('passageiro'), $usermodel->id);

        return [
            'id' => $usermodel->id,
            'username' => $usermodel->username,
            'passageiro' => $passageiro,
        ];
    }


    // GET api/users/perfil  → ver o perfil
    // PUT api/users/perfil  → alterar o perfil (só os campos enviados)
    public function actionPerfil()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);
        $request = \Yii::$app->request;

        if ($request->isPut) {
            $passageiro->nome = $request->post('nome', $passageiro->nome);
            $passageiro->tipo_documento = $request->post('tipo_documento', $passageiro->tipo_documento);
            $passageiro->numero_documento = $request->post('numero_documento', $passageiro->numero_documento);
            $passageiro->nacionalidade = $request->post('nacionalidade', $passageiro->nacionalidade);
            $passageiro->contacto = $request->post('contacto', $passageiro->contacto);

            // o email novo não pode ser de outro user
            $email = $request->post('email');
            $outro = User::findOne(['email' => $email]);
            if ($email && $outro && $outro->id != $this->user->id) {
                \Yii::$app->response->statusCode = 422;
                return ['email' => ['Este email já está registado.']];
            }

            // 1.º o passageiro; só se gravar é que muda o email
            if (!$passageiro->save()) {
                \Yii::$app->response->statusCode = 422;
                return $passageiro->getErrors();
            }
            if ($email) {
                $this->user->email = $email;
                $this->user->save();
            }
        }

        return [
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => $passageiro,
        ];
    }


    // DELETE api/users/perfil  → botão "Apagar conta"
    public function actionApagar()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // cancelar os bilhetes ativos de voos que ainda não partiram
        $cancelados = 0;
        foreach ($passageiro->bilhetes as $bilhete) {
            $ativo = $bilhete->estado == $bilhete::ESTADO_RESERVADO || $bilhete->estado == $bilhete::ESTADO_PAGO;
            $futuro = strtotime($bilhete->voo->hora_partida_prevista) > time();

            if ($ativo && $futuro) {
                $bilhete->estado = $bilhete::ESTADO_CANCELADO;
                $bilhete->save();
                $cancelados++;
            }
        }

        // soft delete: a conta fica com status apagado
        $this->user->status = $this->user::STATUS_DELETED;
        $this->user->save();

        return ['mensagem' => 'Conta apagada', 'bilhetes_cancelados' => $cancelados];
    }
}