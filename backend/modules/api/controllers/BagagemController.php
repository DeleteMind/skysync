<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use common\models\Bilhete;
use common\models\TipoBagagem;
use yii\rest\ActiveController;


// Este controller foi implementado apenas para cumprir os requisitos do Projeto da UC de SIS
// Lógica de negócio: um passageiro consegue apenas ver as bagagens dos seus bilhetes, implementada no checkAcess

// Nenhuma action deste controller é usada na app Android, no entanto . . .
// As malas são criadas no bilhetes/comprar e chegam à app dentro do bilhetes/meus

class BagagemController extends ActiveController
{

    public $modelClass = 'common\models\Bagagem';

    // Fica com o user autenticado, é preenchido no validarToken()
    public $userAutenticado = null;


    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // todas as actions deste controller precisam de token
        $behaviors['authenticator'] = [
            'class' => CustomAuth::className(),
            'auth' => [$this, 'authCustom'], // 'auth' é a propriedade $auth da CustomAuth
        ];

        return $behaviors;
    }

    // chamado pela CustomAuth com o token que veio no url
    public function authCustom($token)
    {
        // procura o user com esse token (auth_key) e com a conta ativa
        $user_ = \common\models\User::findIdentityByAccessToken($token);
        if ($user_) {
            $this->userAutenticado = $user_; // guarda o user para usar no checkAccess()
            return $user_;
        }
        // token inválido => erro 403
        throw new \yii\web\ForbiddenHttpException('No authentication');
    }

    // Das actions automáticas só fica a view
    // GET .../api/bagagems/{id}?access-token=... detalhes de uma bagagem

    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // Impede que um user mexa nas bagagens de outro
    // a view chama isto sozinha; nas outras actions é chamado à mão
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($this->userAutenticado && $model && $model->bilhete->passageiro->user_id != $this->userAutenticado->id) {
            throw new \yii\web\ForbiddenHttpException('Esta bagagem não é sua');
        }
    }


    // GET .../api/bagagems/{id}/detalhe?access-token=...
    // devolve os dados de uma bagagem (o $id é o id da bagagem)

    public function actionDetalhe($id)
    {
        $modeloBagagem = new $this->modelClass();
        $bagagem = $modeloBagagem::findOne($id);
        if (!$bagagem) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }

        $this->checkAccess('detalhe', $bagagem);

        // em vez dos ids, envia o número do bilhete e o nome do tipo
        return [
            'id' => $bagagem->id,
            'bilhete' => $bagagem->bilhete->numero,
            'tipo' => $bagagem->tipoBagagem->nome,
            'peso' => $bagagem->peso,
            'preco' => $bagagem->preco,
        ];
    }

    // POST .../api/bagagems/adicionar?access-token=...
    // body: { "bilhete_id": 3, "tipo_bagagem_id": 2 }

    public function actionAdicionar()
    {
        // vai buscar o bilhete e o tipo de bagagem com os ids que a app enviou
        $bilhete = Bilhete::findOne(\Yii::$app->request->post('bilhete_id'));

        $tipoBagagem = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));

        if (!$bilhete) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }

        // o bilhete tem de ser do user autenticado
        if ($bilhete->passageiro->user_id != $this->userAutenticado->id) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não é seu");
        }

        // O passageiro só pode adicionar bagagem se o estado do bilhete não for pago ou com check-in feito
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não permite adicionar bagagens");
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException("Já fez check-in, não pode adicionar bagagens");
        }

        //as informações das bagagens são pré-definidas pelo tipo escolhido
        $novaBagagem = new $this->modelClass;
        $novaBagagem->bilhete_id = $bilhete->id;
        $novaBagagem->tipo_bagagem_id = $tipoBagagem->id;
        $novaBagagem->peso = $tipoBagagem->peso_maximo;
        $novaBagagem->preco = $tipoBagagem->preco;

        // se falhar a validação devolve os erros com o código 422
        if (!$novaBagagem->save()) {
            \Yii::$app->response->statusCode = 422;
            return $novaBagagem->getErrors(); //obtém os erros
        }

        // soma o preço da mala ao total do bilhete
        $bilhete->preco_total = $bilhete->preco_total + $tipoBagagem->preco;
        $bilhete->save(); // atualiza o preçoTotal do bilhete

        return $novaBagagem;
    }


    // DELETE .../api/bagagems/{id}?access-token=...

    public function actionApagar($id)
    {
        $modeloBagagem = new $this->modelClass;

        $bagagem = $modeloBagagem::findOne($id);

        //Confirma se a bagagem indicada existe
        if (!$bagagem) {
            throw new \yii\web\NotFoundHttpException("Bagagem não existe");
        }

        // a bagagem tem de pertencer a um bilhete do user autenticado
        $this->checkAccess('apagar', $bagagem);

        // Só se pode retirar a bagagem de bilhetes pagos e sem check-in
        $bilhete = $bagagem->bilhete;
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não permite retirar bagagens");
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException("Já fez check-in, não pode retirar bagagens");
        }

        // atualiza o preço total do bilhete
        $bilhete->preco_total -= $bagagem->preco;
        $bilhete->save();

        $bagagem->delete();

    }



    // PUT .../api/bagagems/{id}?access-token=...
    // body: { "tipo_bagagem_id": 3 }

    public function actionAlterar($id)
    {
        $modeloBagagem = new $this->modelClass();

        //Confirma se a bagagem existe
        $bagagem = $modeloBagagem::findOne($id);
        if (!$bagagem) {
            throw new \yii\web\NotFoundHttpException('Bagagem não existe');
        }

        // a bagagem precisa de pertencer ao user autenticado
        $this->checkAccess('alterar', $bagagem);

        // as mesmas regras do apagar: bilhete pago e sem check-in
        $bilhete = $bagagem->bilhete;
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite alterar bagagens');
        }
        if ($bilhete->check_in) {
            throw new \yii\web\ForbiddenHttpException('Já fez check-in, não pode alterar bagagens');
        }

        // vai buscar o novo tipo de bagagem
        $novoTipo = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));
        if (!$novoTipo) {
            throw new \yii\web\NotFoundHttpException('Tipo de bagagem não existe');
        }

        // diferença entre o preço novo e o antigo (fica negativa se a mala nova for mais barata)
        $diferencaPreco = $novoTipo->preco - $bagagem->preco;

        $bagagem->tipo_bagagem_id = $novoTipo->id;
        $bagagem->peso = $novoTipo->peso_maximo;
        $bagagem->preco = $novoTipo->preco;

        if (!$bagagem->save()) {
            \Yii::$app->response->statusCode = 422;
            return $bagagem->getErrors();
        }

        // soma a diferença ao total do bilhete
        $bilhete->preco_total += $diferencaPreco;
        $bilhete->save();

        return $bagagem;
    }
}