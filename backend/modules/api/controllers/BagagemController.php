<?php

namespace backend\modules\api\controllers;

use common\models\Bilhete;
use common\models\Passageiro;
use common\models\User;
use yii\rest\ActiveController;
use yii\filters\auth\HttpBasicAuth;
use yii\web\ForbiddenHttpException;

class BagagemController extends ActiveController
{
    public $modelClass = 'common\models\Bagagem';
    public $user = null;
    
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
        $user = User::findByUsername($username);

        // Se existir e a password estiver correta, autentica o utilizador
        if ($user && $user->validatePassword($password))
        {
            $this->user = $user;
            return $user;
        }

        // Credenciais inválidas: bloqueia o pedido
        throw new ForbiddenHttpException('No authentication'); //403
    }


    // Escolhe que açoes automaticas ficam ativas
    public function actions()
    {
        //vai buscar a lista de acoes automaticas
        $actions = parent::actions();

        // Desativa as opcoes/acoes
        // Sao vistas em GET api/bilhetes/{id}/bagagens, no BilheteController
        unset($actions['index'], $actions['view'], $actions['update'], $actions['delete']);

        return $actions;
    }


    // $model = a mala da BD (no update/delete), no create vem null
    public function checkAccess($action, $model = null, $params = [])   // action->acao vai fazer, model, registo da bd a mala é opcionional null
    {
        // Vai buscar o passageiro do utilizador que fez login
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // Update/delete, a mala tem de pertencer a um bilhete deste passageiro
        if ($model && $model->bilhete->passageiro_id != $passageiro->id) {
            throw new ForbiddenHttpException('Esta mala não é sua.');
        }

        // Create/update, o bilhete_id enviado no body também tem de ser dele
        $bilhete = Bilhete::findOne(\Yii::$app->request->getBodyParam('bilhete_id'));
        if ($bilhete && $bilhete->passageiro_id != $passageiro->id) {
            throw new ForbiddenHttpException('Este bilhete não é seu.');
        }
    }


    public function actionBagagemBilhete($bilhete_id)
    {
        $modelClass = $this->modelClass;
        $bagagem = $modelClass::find()->where(['bilhete_id' => $bilhete_id])->all();

        if($bagagem == null)
        {
            throw new ForbiddenHttpException('Nenhuma bagagem foi encontrado.');
        }

        return $bagagem;
    }
}
