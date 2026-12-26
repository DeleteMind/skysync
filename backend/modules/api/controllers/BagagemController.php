<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use common\models\Bilhete;
use common\models\TipoBagagem;
use http\Message;
use yii\rest\ActiveController;


// Este controller foi implementado apenas para cumprir os requisitos do Projeto da UC de SIS
// Lógica de negócio: um passageiro consegue apenas ver as bagagens dos seus bilhetes, implementada no checkAccess

// Nenhuma action deste controller é usada na app Android, no entanto . . .
// As malas são criadas no bilhetes/comprar e chegam à app dentro do bilhetes/meus que está no BilheteController

class BagagemController extends ActiveController
{

    public $modelClass = 'common\models\Bagagem';

    // Fica com o user autenticado, é preenchido no authCustom()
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


    // Retira as actions automáticas do ActiveController, porque são substituídas por actions próprias com nomes mais claros
    // Sem o unset, as automáticas continuavam acessíveis, além das nossas

    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete'], $actions['view']);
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

    // GET .../api/bagagems/todas-bagagens?access-token=...
    // devolve os dados de uma bagagem (o $id é o id da bagagem)
    // Corresponde ao index

    public function actionTodasBagagens()
    {
        $modeloBagagem = new $this->modelClass();
        $passageiro = $this->userAutenticado->passageiro;
        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Apenas passageiros têm bagagens');
        }

        $bilhetes = Bilhete::find()->where(['passageiro_id' => $passageiro->id])->all();
        $bagagens = [];

        if(empty($bilhetes))
        {
            //Mensagem personalizada caso não tenha bagagens (Se não tem bilhetes também não tem bagagens)
            return ['message' => 'Ainda não tem bilhetes para voos logo não tem bagagens'];
        }

        foreach ($bilhetes as $bilhete)
        {
            $bagagensBilhete = $modeloBagagem::find()->where(['bilhete_id' => $bilhete->id])->all();

            foreach($bagagensBilhete as $bagagem)
            {
                $bagagens[] = [
                    'id' => $bagagem->id,
                    'bilhete' => $bilhete->numero,
                    'tipo_bagagem' => $bagagem->tipoBagagem->nome,
                    'peso' => $bagagem->peso,
                    'preco' => $bagagem->preco,
                ];
            }
        }

        return $bagagens;
    }


    // GET .../api/bagagems/{id}/detalhe?access-token=...
    // devolve os dados de uma bagagem (o $id é o id da bagagem)
    // Corresponde à view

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
    // corresponde ao CREATE

    public function actionAdicionar()
    {
        // vai buscar o bilhete e o tipo de bagagem com os ids que a app enviou
        $bilhete = Bilhete::findOne(\Yii::$app->request->post('bilhete_id'));

        $tipoBagagem = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));

        //Valida se tem bilhete
        if (!$bilhete) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }

        //Valida o tipo
        if (!$tipoBagagem) {
            throw new \yii\web\NotFoundHttpException('Tipo de bagagem não existe');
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
    // corresponde ao DELETE

    public function actionApagar($id)
    {
        $modeloBagagem = new $this->modelClass;

        $bagagem = $modeloBagagem::findOne($id);

        // Confirma se a bagagem indicada existe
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

        // apaga primeiro: se falhar, o preço do bilhete não é alterado
        if (!$bagagem->delete()) {
            throw new \yii\web\ServerErrorHttpException("Não foi possível apagar a bagagem");
        }

        // desconta o preço da bagagem apagada ao total do bilhete
        $bilhete->preco_total -= $bagagem->preco;
        $bilhete->save();

        // 204: apagado com sucesso, sem body na resposta
        \Yii::$app->response->statusCode = 204;
    }



    // PUT .../api/bagagems/{id}?access-token=...
    // body: { "tipo_bagagem_id": 3 }
    // corresponde ao update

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