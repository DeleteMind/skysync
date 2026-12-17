<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use common\models\Bagagem;
use common\models\Bilhete;
use common\models\Passageiro;
use common\models\TipoBagagem;
use common\models\Voo;
use yii\rest\ActiveController;

class BagagemController extends ActiveController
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


    // POST .../api/bagagem/adicionar?access-token=
    // body: { "bilhete_id": 3, "tipo_bagagem_id": 2 }
    public function actionAdicionar()
    {

        $bilhete = Bilhete::findOne(\Yii::$app->request->post('bilhete_id'));
        // vai buscar o 'tipo_bagagem_id' do pedido da app

        $tipo_bagagem = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));

        if (!$bilhete) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }

        if (!$tipo_bagagem) {
            throw new \yii\web\NotFoundHttpException("Tipo de bagagem não existe");
        }

        $bagagemModel = new $this->modelClass;
        $bagagemModel->bilhete_id = $bilhete->id;
        $bagagemModel->tipo_bagagem_id = $tipo_bagagem->id;
        $bagagemModel->peso = $tipo_bagagem->peso_maximo;
        $bagagemModel->preco = $tipo_bagagem->preco;

        $bagagemModel->save();

        if (!$bagagemModel->save()) {
            \Yii::$app->response->statusCode = 422;
            return $bagagemModel->getErrors();
        }

        // o preço do bilhete sobe com o preço da mala
        $bilhete->preco_total = $bilhete->preco_total + $tipo_bagagem->preco;
        $bilhete->save();

        return $bagagemModel;
    }

    
}
