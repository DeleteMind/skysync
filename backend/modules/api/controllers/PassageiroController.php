<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;
use yii\filters\auth\HttpBasicAuth;

class PassageiroController extends ActiveController
{
    public $modelClass = 'common\models\Passageiro';


    // Define os filtros que correm antes de cada ação do controller
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // o header Authorization
        $behaviors['authenticator'] = ['class' =>
            HttpBasicAuth::className(),
            'auth' => [$this, 'authf']
        ];

        return $behaviors;
    }


    // Recebe o username e a password que vieram no header do pedido
    public function authf($username, $password)
    {
        $user = \common\models\User::findByUsername($username);

        // Se existir e a password estiver certa, devolve o utilizador
        if ($user && $user->validatePassword($password))
        {
            return $user;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }
}
