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

    // só o dono da bagagem pode usar
    // (chamado sozinho pela "view"
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($this->user && $model && $model->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException('Esta bagagem não é seu');
        }
    }


    // GET .../api/bilhetes/{id}/bagagens?access-token=... master/detail: o bilhete e as suas malas
    public function actionBagagens($id)
    {
        $bagagemmodel = new $this->modelClass();
        $bagagemEncontrada = $bagagemmodel::findOne($id);
        if (!$bagagemEncontrada) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }
        $this->checkAccess('obter-bagagem', $bagagemEncontrada);

        return [
            'id' => $bagagemEncontrada->id,
            'bilhete' => $bagagemEncontrada->bilhete->numero,
            'tipo' => $bagagemEncontrada->tipoBagagem->nome,
            'peso' => $bagagemEncontrada->peso,
            'preco' => $bagagemEncontrada->preco,
        ];
    }


    // DELETE .../api/bagagens/{id}?access-token=...
    public function actionApagar($id)
    {
        $bagagemmodel = new $this->modelClass;
        $bagagemEncontrada = $bagagemmodel::findOne($id);
        if (!$bagagemEncontrada) {
            throw new \yii\web\NotFoundHttpException("Bagagem não existe");
        }

        // a mala tem de ser de um bilhete do user autenticado
        $this->checkAccess('apagar-bagagem', $bagagemEncontrada);

        $bilhete = $bagagemEncontrada->bilhete;
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não permite retirar bagagens");
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException("Já fez check-in, não pode retirar bagagens");
        }

        // o preço da mala sai do total do bilhete
        $bilhete->preco_total -= $bagagemEncontrada->preco;
        $bilhete->save();

        $bagagemEncontrada->delete();

        return ['mensagem' => 'Bagagem retirada'];
    }



    // PUT .../api/bagagens/{id}?access-token=...
    public function actionAlterarBagagem($id)
    {
        $bagagemmodel = new $this->modelClass();
        $bagagemEncontrada = $bagagemmodel::findOne($id);
        if (!$bagagemEncontrada) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }

        // a mala tem de ser de um bilhete do user autenticado
        $this->checkAccess('alterar-bagagem', $bagagemEncontrada);

        $bilhete = $bagagemEncontrada->bilhete;
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite alterar bagagens');
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException('Já fez check-in, não pode alterar bagagens');
        }

        // vai buscar o novo 'tipo_bagagem_id' do pedido da app
        $tipo = \common\models\TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));
        if (!$tipo) {
            throw new \yii\web\NotFoundHttpException('Tipo de bagagem não existe');
        }

        // diferença de preço entre a mala nova e a antiga (pode ser negativa)
        $diferenca = $tipo->preco - $bagagemEncontrada->preco;

        $bagagemEncontrada->tipo_bagagem_id = $tipo->id;
        $bagagemEncontrada->peso = $tipo->peso_maximo;
        $bagagemEncontrada->preco = $tipo->preco;

        if (!$bagagemEncontrada->save()) {
            \Yii::$app->response->statusCode = 422;
            return $bagagemEncontrada->getErrors();
        }

        // o total do bilhete acompanha a mudança de preço
        $bilhete->preco_total += $diferenca;
        $bilhete->save();

        return $bagagemEncontrada;
    }
}
