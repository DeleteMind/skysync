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

        //Registar o module da API

         'api' => [ 'class' => 'backend\modules\api\ModuleAPI', ],
    ],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',

            // Permite ao Yii executar o código em ficheiro JSON via Yii::$app->request->post()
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
                    'controller' => ['api/passageiro', 'api/tipo-bagagem'],
                    'pluralize' => true,
                    //tendo o true dá para fazer as chamadas tanto com o plural como o inverso
                ],
                // User
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/user',
                    'extraPatterns' => [
                        'GET login' => 'login',
                        'POST registo' => 'registo',
                        'GET perfil' => 'perfil',
                        'PUT perfil' => 'perfil',
                    ],
                ],

                // Bilhete
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/bilhete',
                    'extraPatterns' => [
                        'GET meus' => 'meus',                  // 'meus' é 'actionMeus'
                        'POST comprar' => 'comprar',           // 'comprar' é 'actionComprar'
                        'PUT {id}/checkin' => 'checkin',      // 'checkin' é 'actionCheckin'
                        'PUT {id}/cancelar' => 'cancelar',    // 'cancelar' é 'actionCancelar'
                        'GET {id}/bagagens' => 'bagagens',     // 'bagagens' é 'actionBagagens'
                    ],
                ],

                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/bagagem'],
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET {bilhete_id}/bagagem' => 'bagagem-bilhete',
                    ],
                    'tokens' => [
                        'bilhete_id' => '<id:\\d+>',   // estamos a definir o parametro do bilhete id, só recebe nº
                    ]
                ],
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/voo'],
                    //Para os extraPatterns tem de se usar o plural se true e o singular se false
                    'pluralize' => true,

                    //EXTRA-PATTERNS dos Voos
                    'extraPatterns' => [
                        'GET {id}/escalas' => 'escalas',
                        'GET pesquisar'    => 'pesquisar',
                    ],
                ],
            ],
        ],
    ],
    'params' => $params,
];
