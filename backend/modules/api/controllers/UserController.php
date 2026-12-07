<?php

namespace backend\modules\api\controllers;

use Yii;
use yii\rest\Controller;
use yii\filters\auth\HttpBasicAuth;
use common\models\User;
use common\models\Passageiro;

class UserController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::class,
            'auth' => [$this, 'authf'],
            'except' => ['registo'],   // o registo é público
        ];
        return $behaviors;
    }

    public function authf($username, $password)
    {
        $user = User::findByUsername($username);
        if ($user && $user->validatePassword($password)) {
            return $user;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }

    // GET api/users/login
    public function actionLogin()
    {
        $user = Yii::$app->user->identity;   // o user que o authf devolveu

        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'passageiro' => Passageiro::findOne(['user_id' => $user->id]),
        ];
    }

    // POST api/users/registo
    public function actionRegisto()
    {
        $dados = Yii::$app->request->bodyParams;   // o JSON que a app envia

        $transaction = Yii::$app->db->beginTransaction();

        // 1. criar o user
        $user = new User();
        $user->username = $dados['username'] ?? null;
        $user->email = $dados['email'] ?? null;
        $user->setPassword($dados['password'] ?? '');
        $user->generateAuthKey();
        $user->status = User::STATUS_ACTIVE;

        if (!$user->save()) {
            $transaction->rollBack();
            Yii::$app->response->statusCode = 422;
            return $user->errors;
        }

        // 2. criar o passageiro ligado ao user
        $passageiro = new Passageiro();
        $passageiro->load($dados, '');   // copia os campos do JSON com o mesmo nome
        $passageiro->user_id = $user->id;

        if (!$passageiro->save()) {
            $transaction->rollBack();
            Yii::$app->response->statusCode = 422;
            return $passageiro->errors;
        }

        // 3. dar o cargo passageiro
        $auth = Yii::$app->authManager;
        $auth->assign($auth->getRole('passageiro'), $user->id);

        $transaction->commit();

        Yii::$app->response->statusCode = 201;
        return [
            'id' => $user->id,
            'username' => $user->username,
            'passageiro' => $passageiro,
        ];
    }

    // GET e PUT api/users/perfil
    public function actionPerfil()
    {
        $user = Yii::$app->user->identity;
        $passageiro = Passageiro::findOne(['user_id' => $user->id]);

        if (Yii::$app->request->isPut) {
            $passageiro->load(Yii::$app->request->bodyParams, '');

            if (!$passageiro->save()) {
                Yii::$app->response->statusCode = 422;
                return $passageiro->errors;
            }
        }

        return [
            'username' => $user->username,
            'email' => $user->email,
            'passageiro' => $passageiro,
        ];
    }
}