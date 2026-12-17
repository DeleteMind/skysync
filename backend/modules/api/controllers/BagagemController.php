<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;

class BagagemController extends \yii\web\Controller
{

    public $modelClass = 'common\models\Bagagem';

    // user autenticado (guardado na função authCustom)
    public $user = null;


    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => CustomAuth::className(),
            'auth' => [$this, 'authCustom'], // 'auth' é o nome da propriedade CustomAuth
        ];

        return $behaviors; // Devolve esta configuração ao Yii
    }

    // chamada pela CustomAuth (pedidos com ?access-token=...)
    public function authCustom($token)
    {
        // SELECT * FROM user WHERE auth_key = $token AND status = 10
        $user_ = \common\models\User::findIdentityByAccessToken($token);
        if ($user_) {
            $this->user = $user_; // guardar user autenticado
            return $user_;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }

    // das ações automáticas só fica a "view":
    // GET .../api/bilhetes/{id}?access-token=...  → detalhe de um bilhete
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // só o dono pode usar o bilhete
    // (chamado sozinho pela "view" e à mão no checkin, cancelar e bagagens)
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($this->user && $model && $model->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não é seu');
        }
    }


    

}
