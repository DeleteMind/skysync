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
            // Para a API conseguir ler o body em JSON dos pedidos (POST/PUT)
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
                    'controller' => ['api/tipo-bagagem'],
                    'pluralize' => true,
                    //tendo o true dá para fazer as chamadas tanto com o plural como o inverso
                ],
                // AEROPORTO (público, só a lista para a pesquisa)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/aeroporto',
                    'pluralize' => true,
                    'only' => ['index'],
                ],
                // User
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/user',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'POST login' => 'login',
                        'POST registo' => 'registo',
                        'GET perfil' => 'perfil',
                        'PUT perfil' => 'perfil',
                        'DELETE perfil' => 'apagar',
                        'POST logout' => 'logout',
                    ],
                ],

                // BILHETE
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/bilhete',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET meus' => 'meus',                  // 'meus' é 'actionMeus'
                        //'GET meu-bilhete/{id}' => 'meu-bilhete',    // 'meus' é 'actionMeus'
                        'POST comprar' => 'comprar',           // 'comprar' é 'actionComprar'
                        'PUT {id}/checkin' => 'checkin',       // 'checkin' é 'actionCheckin'
                        'PUT {id}/cancelar' => 'cancelar',     // 'cancelar' é 'actionCancelar'
                        'GET {id}/bagagens' => 'bagagens',     // 'bagagens' é 'actionBagagens'
                        'DELETE {id}' => 'delete',             // 'bagagens' é 'actionBagagens'
                        'DELETE eliminar' => 'eliminar',       // 'bagagens' é 'actionBagagens'
                    ],
                ],

                // VOO
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/voo',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET {id}/escalas' => 'escalas',               // 'escalas' é 'actionEscalas'
                        'GET pesquisar' => 'pesquisar',                // 'pesquisar' é 'actionPesquisar'
                        'GET partidas' => 'partidas',      // 'partidas' é 'actionPartidas'
                        'GET chegadas' => 'chegadas',      // 'chegadas' é 'actionChegadas'
                    ],
                ],

                // BAGAGEM
                [ 'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/bagagem',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET {id}' => 'bagagens',       // GET    bagagens/5  -> actionBagagens
                        'POST' => 'adicionar',          // POST   bagagens   -> actionAdicionar
                        'PUT {id}' => 'alterar',
                        'DELETE {id}' => 'apagar',
                    ],

                ],
            ],
        ],
    ],
    'params' => $params,
];
