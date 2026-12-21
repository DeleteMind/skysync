<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use common\models\Bagagem;
use common\models\Bilhete;
use common\models\Passageiro;
use common\models\TipoBagagem;
use common\models\Voo;
use yii\rest\ActiveController;

// Todas as actions deste controller precisam de token
// Um passageiro apenas consegue ver as bagagens associadas aos seus bilhetes

class BagagemController extends ActiveController
{
    public $modelClass = 'common\models\Bagagem';

    // fica com o user autenticado, é preenchido no authCustom()
    public $user = null;


    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => CustomAuth::className(),
            'auth' => [$this, 'authCustom'],  // 'auth' é a propriedade $auth da CustomAu
        ];

        return $behaviors;
    }

    // chamado pela CustomAuth (pedidos com ?access-token=...)
    public function authCustom($token)
    {
        // procura o user com esse token (auth_key) e com a conta ativa
        $user_ = \common\models\User::findIdentityByAccessToken($token);
        if ($user_) {
            $this->user = $user_; // guarda o user para usar no checkAccess()
            return $user_;
        }
        // token inválido => erro 403
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }

    // das ações automáticas só fica a view
    // GET .../api/bagagens/{id}?access-token=... dados de uma bagagem
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // impede que um user mexa nas bagagens de outro
    // a view chama isto sozinha; nas outras actions é chamado à mão
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($this->user && $model && $model->bilhete->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException('Esta bagagem não é seu');
        }
    }


    // GET .../api/bilhetes/{id}/bagagens?access-token=... master/detail: o bilhete e as suas malas
    public function actionDetalhe($id)
    {
        $modeloBagagem = new $this->modelClass();
        $bagagem = $modeloBagagem::find()->where(['bilhete_id' => $id]);

        if (!$bagagem) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }
        $this->checkAccess('detalhe', $bagagem);

        return [

            'id' => $bagagem->id,
            'bilhete' => $bagagem->bilhete->numero,
            'tipo' => $bagagem->tipoBagagem->nome,
            'peso' => $bagagem->peso,
            'preco' => $bagagem->preco,

        ];
    }


    // POST .../api/bagagem/adicionar?access-token=
    // body: { "bilhete_id": 3, "tipo_bagagem_id": 2 }
    public function actionAdicionar()
    {

        $bilhete = Bilhete::findOne(\Yii::$app->request->post('bilhete_id'));

        // vai buscar o 'tipo_bagagem_id' do pedido da app
        $tipo_bagagem = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));

        if (!$bilhete) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }

        if (!$tipo_bagagem) {
            throw new \yii\web\NotFoundHttpException('Tipo de bagagem não existe');
        }

        $bagagemModel = new $this->modelClass();
        $bagagemModel->bilhete_id = $bilhete->id;


        // verificar se o bilhete pertence ao user autenticado
        $this->checkAccess('adicionar', $bagagemModel);

        // só os bilhetes pagos e sem check-in
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite adicionar bagagens');
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException('Após o check-in, não pode adicionar bagagens');
        }


        $bagagemModel->tipo_bagagem_id = $tipo_bagagem->id;
        $bagagemModel->peso = $tipo_bagagem->peso_maximo;
        $bagagemModel->preco = $tipo_bagagem->preco;


        if (!$bagagemModel->save()) {
            \Yii::$app->response->statusCode = 422;
            return $bagagemModel->getErrors();
        }

        // o preço do bilhete sobe com o preço da mala
        $bilhete->preco_total = $bilhete->preco_total + $tipo_bagagem->preco;
        $bilhete->save();

        \Yii::$app->response->statusCode = 201;
        return $bagagemModel;
    }


    // DELETE .../api/bagagens/{id}?access-token=...
    public function actionApagar($id)
    {
        $bagagemmodel = new $this->modelClass();
        $bagagemEncontrada = $bagagemmodel::findOne($id);
        if (!$bagagemEncontrada) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }

        // a mala tem de ser de um bilhete do user autenticado
        $this->checkAccess('apagar-bagagem', $bagagemEncontrada);

        $bilhete = $bagagemEncontrada->bilhete;
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite retirar bagagens');
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException('Já fez check-in, não pode retirar bagagens');
        }

        // o preço da mala sai do total do bilhete
        $bilhete->preco_total -= $bagagemEncontrada->preco;
        $bilhete->save();

        $bagagemEncontrada->delete();

        return ['mensagem' => 'Bagagem retirada'];
    }



    // PUT .../api/bagagens/{id}?access-token=...
    public function actionAlterar($id)
    {
        $bagagemmodel = new $this->modelClass();
        $bagagemEncontrada = $bagagemmodel::findOne($id);
        if (!$bagagemEncontrada) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }

        // a mala tem de ser de um bilhete do user autenticado
        $this->checkAccess('alterar', $bagagemEncontrada);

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
