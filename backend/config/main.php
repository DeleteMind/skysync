<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [

        //Ligação da API no backend

         'api' => [ 'class' => 'backend\modules\api\ModuleAPI', ],
    ],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',

            // Permite ao Yii ler bodies JSON recebidos (POST/PUT) via Yii::$app->request->post()
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'user' => [
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-backend', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
         // Para deixar os url bonitos
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [

                //Registar as rotas dos controladores (modules/api/controllers/...)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/bilhete','api/voo','api/user', 'api/passageiro', 'api/bagagem', 'api/tipo-bagagem'],
                    'pluralize' => true,
                    //tendo o true dá para fazer as chamadas tanto com o plural como o inverso
                ],
            ],
        ],

    ],
    'params' => $params,
];
