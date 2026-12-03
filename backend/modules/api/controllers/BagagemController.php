<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;
use yii\filters\auth\HttpBasicAuth;

class BagagemController extends ActiveController
{
    public $modelClass = 'common\models\Bagagem';
    
    // Define os comportamentos (filtros) aplicados antes de cada ação do controller
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // Exige autenticação HTTP Basic (username e password) em todos os pedidos

        $behaviors['authenticator'] = ['class' =>
            HttpBasicAuth::className(),
            // As credenciais são validadas pelo method authf() deste controller
            'auth' => [$this, 'authf']
        ];

        return $behaviors;
    }

    // Valida as credenciais enviadas no pedido (chamado pelo HttpBasicAuth)
    public function authf($username, $password)
    {
        // Procura o utilizador pelo username
        $user = \common\models\User::findByUsername($username);

        // Se existir e a password estiver correta, autentica o utilizador
        if ($user && $user->validatePassword($password))
        {
            return $user;
        }

        // Credenciais inválidas: bloqueia o pedido
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }

}
