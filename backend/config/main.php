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
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [

                // tipo de bagagem (público, só leitura)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/tipo-bagagem'],
                    'pluralize' => true,
                    // GET tipo-bagagems      => index (usado na app)
                    // GET tipo-bagagems/{id} => view  (só api)
                    // POST, PUT e DELETE dão 404: as actions foram tiradas no actions() do controller
                ],

                // aeroporto (público, só a lista para a pesquisa)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/aeroporto',
                    'pluralize' => true,
                    'only' => ['index'],   // GET aeroportos => actionIndex (usado na app)
                ],

                // user
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/user',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'POST login' => 'login',          // actionLogin   (usado na app)
                        'POST registo' => 'registo',      // actionRegisto (usado na app)
                        'GET perfil' => 'perfil',         // actionPerfil  (usado na app)
                        'PUT perfil' => 'perfil',         // actionPerfil  (usado na app)
                        'DELETE apagar' => 'apagar',      // actionApagar  (usado na app)
                        'POST logout' => 'logout',        // actionLogout  (usado na app)
                    ],
                ],

                // bilhete
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/bilhete',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET meus' => 'meus',                  // actionMeus       (usado na app)
                        'GET meu-bilhete' => 'meu-bilhete',    // actionMeuBilhete (só api, usa ?id=)
                        'POST comprar' => 'comprar',           // actionComprar    (usado na app)
                        'PUT {id}/checkin' => 'checkin',       // actionCheckin    (usado na app)
                        'PUT {id}/cancelar' => 'cancelar',     // actionCancelar   (usado na app)
                        'GET {id}/bagagens' => 'bagagens',     // actionBagagens   (só api)
                        'DELETE eliminar' => 'eliminar',       // actionEliminar   (usado na app)
                        'DELETE {id}' => 'delete',             // actionDelete     (só api)
                    ],
                ],

                // voo (público)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/voo',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET {id}/escalas' => 'escalas',       // actionEscalas   (só api)
                        'GET pesquisar' => 'pesquisar',        // actionPesquisar (usado na app)
                        'GET partidas' => 'partidas',          // actionPartidas  (só api)
                        'GET chegadas' => 'chegadas',          // actionChegadas  (só api)
                    ],
                ],

                // bagagem (só para a api, a app não usa)
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => 'api/bagagem',
                    'pluralize' => true,
                    'extraPatterns' => [
                        'GET todas-bagagens' => 'todas-bagagens', // bagagems/todas-bagagens
                        'GET {id}' => 'detalhe',       // GET    bagagems/5
                        'POST' => 'adicionar',          // POST   bagagems
                        'PUT {id}' => 'alterar',        // PUT    bagagems/5
                        'DELETE {id}' => 'apagar',      // DELETE bagagems/5
                    ],
                ],
            ],
        ],
    ],
    'params' => $params,
];
