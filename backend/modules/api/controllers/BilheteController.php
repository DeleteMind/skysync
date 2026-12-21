<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use common\models\Bilhete;
use yii\rest\ActiveController;
use common\models\Passageiro;
use common\models\Voo;
use common\models\Bagagem;
use common\models\TipoBagagem;
use yii\web\NotFoundHttpException;

// Todas as rotas deste controller pedem ?access-token=...
class BilheteController extends ActiveController
{
    public $modelClass = 'common\models\Bilhete';

    // user autenticado (guardado na função authCustom)
    public $user = null;

    // Sempre que é feito um pedido passa por aqui:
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


    // GET .../api/bilhetes/meus?access-token=...  -> ecrã "Os meus bilhetes"
    public function actionMeus()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        $resultado = [];
        foreach ($passageiro->bilhetes as $bilhete) {
            $voo = $bilhete->voo;

            // malas deste bilhete (o detalhe mostra peso e preço)
            $bagagens = [];                                          // ← NOVO
            foreach ($bilhete->bagagems as $bagagem) {
                $bagagens[] = [
                    'id' => $bagagem->id,
                    'tipo_bagagem_id' => $bagagem->tipo_bagagem_id,
                    'tipo' => $bagagem->tipoBagagem->nome,
                    'peso' => $bagagem->peso,
                    'preco' => $bagagem->preco,
                ];
            }

            $resultado[] = [
                'id' => $bilhete->id,
                'numero' => $bilhete->numero,
                'estado' => $bilhete->estado,
                'check_in' => $bilhete->check_in,
                'preco_total' => $bilhete->preco_total,
                'passageiro' => $passageiro->nome,
                'bagagens' => $bagagens,                             // ← ERA: 'bagagem' => count(...)
                'voo' => [
                    'numero_voo' => $voo->numero,
                    'origem' => $voo->aeroportoOrigem->codigo_iata,
                    'destino' => $voo->aeroportoDestino->codigo_iata,
                    'data_partida' => $voo->hora_partida_prevista,
                    'porta' => $voo->porta_embarque,
                ],
            ];
        }
        return $resultado;
    }

//    // GET .../api/bilhetes/meu-bilhete?id=11&access-token=...  → ecrã do detalhe do bilhete
//    public function actionMeuBilhete($id)
//    {
//
//        $modelBilhete = $this->modelClass;
//        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);
//        $bilhete = $modelBilhete::findOne($id);
//
//        // o bilhete tem de existir e ser deste passageiro
//        if ($bilhete == null || $bilhete->passageiro_id != $passageiro->id) {
//            throw new \yii\web\NotFoundHttpException('Bilhete não encontrado.');
//        }
//
//        $this->checkAccess('meu-bilhete', $bilhete);
//
//        $bilheteClassPersonalizada = new \stdClass;
//        $voo = $bilhete->voo;
//
//        $bilheteClassPersonalizada->id = $bilhete->id;
//        $bilheteClassPersonalizada->numero_bilhete = $bilhete->numero;
//        $bilheteClassPersonalizada->estado = $bilhete->estado;
//        $bilheteClassPersonalizada->check_in = $bilhete->check_in;
//        $bilheteClassPersonalizada->preco_total = $bilhete->preco_total;
//        $bilheteClassPersonalizada->passageiro_nome = $passageiro->nome;
//        $bilheteClassPersonalizada->numero_voo = $voo->numero;
//        $bilheteClassPersonalizada->aeroportoOrigem = $voo->aeroportoOrigem->codigo_iata;
//        $bilheteClassPersonalizada->aeroportoDestino = $voo->aeroportoDestino->codigo_iata;
//        $bilheteClassPersonalizada->hora_partida_prevista = $voo->hora_partida_prevista;
//        $bilheteClassPersonalizada->porta_embarque = $voo->porta_embarque;
//        $bilheteClassPersonalizada->voos = $voo->escalas;
//
//        // bagagens deste bilhete (só os campos que a app usa)
//        $bagagens = [];
//        foreach ($bilhete->bagagems as $bagagem) {
//            $bagagens[] = [
//                'id' => $bagagem->id,
//                'tipo_bagagem_id' => $bagagem->tipo_bagagem_id,
//                'peso' => $bagagem->peso,
//                'preco' => $bagagem->preco,
//            ];
//        }
//
//        $bilheteClassPersonalizada->bagagens = $bagagens;
//
//        return $bilheteClassPersonalizada;
//    }



    // POST .../api/bilhetes/comprar?access-token=...  → botão "Pagar"
    // body: { "voo_id": 3, "tipo_bagagem_id": 2 }
    public function actionComprar()
    {
        // vai buscar o 'voo_id' do pedido da app
        $voo = Voo::findOne(\Yii::$app->request->post('voo_id'));

        if (!$voo) {
            throw new \yii\web\NotFoundHttpException('Voo não existe');
        }
        if (!$voo->VooParaVenda()) {
            throw new \yii\web\ForbiddenHttpException('Este voo não está à venda');
        }

        // vai buscar o 'tipo_bagagem_id' do pedido da app
        $tipo = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));

        // passageiro do user autenticado (guardado no $this->user pela função authCustom), se nao for passageiro dá erro 500
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);
        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        // preço da mala de porão (fica 0 se for só a de mão)
        $precoMala = 0;
        if ($tipo && $tipo->preco > 0) {
            $precoMala = $tipo->preco;
        }

        // criar o bilhete, já com o preço final (voo + mala)
        $bilhetemodel = new $this->modelClass();
        $bilhetemodel->numero = 'SKY-' . strtoupper(bin2hex(random_bytes(3)));
        $bilhetemodel->passageiro_id = $passageiro->id;
        $bilhetemodel->voo_id = $voo->id;
        $bilhetemodel->preco_total = $voo->preco_base + $precoMala;
        $bilhetemodel->estado = $bilhetemodel::ESTADO_PAGO;
        $bilhetemodel->data_compra = date('Y-m-d H:i:s');


        if (!$bilhetemodel->save()) {
            \Yii::$app->response->setStatusCode(422);
            return $bilhetemodel->getErrors();
        }

        // criar a bagagem, só se escolheu mala de porão
        if ($tipo) {
            $bagagem = new Bagagem();
            $bagagem->bilhete_id = $bilhetemodel->id;
            $bagagem->tipo_bagagem_id = $tipo->id;
            $bagagem->peso = $tipo->peso_maximo;
            $bagagem->preco = $tipo->preco;
            $bagagem->save();
        }

        \Yii::$app->response->statusCode = 201;
        return $bilhetemodel;
    }


    // PUT .../api/bilhetes/{id}/checkin?access-token=...   (sem body)  → botão "Fazer check-in"
    public function actionCheckin($id)
    {
        $bilhetemodel = new $this->modelClass();

        $bilheteEncontrado = $bilhetemodel::findOne($id);
        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }
        $this->checkAccess('checkin', $bilheteEncontrado);

        if ($bilheteEncontrado->estado != $bilhetemodel::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite check-in');
        }
        // só entre 48h e 1h antes da partida
        $partida = strtotime($bilheteEncontrado->voo->hora_partida_prevista);
        if (time() < $partida - 48 * 3600 || time() > $partida - 3600) {
            throw new \yii\web\ForbiddenHttpException('O check-in não está disponível');
        }

        $bilheteEncontrado->check_in = 1;
        $bilheteEncontrado->data_check_in = date('Y-m-d H:i:s');
        $bilheteEncontrado->save();
        return $bilheteEncontrado;
    }


    // PUT .../api/bilhetes/{id}/cancelar?access-token=...   (sem body)  → botão "Cancelar bilhete"
    public function actionCancelar($id)
    {
        $bilhetemodel = new $this->modelClass();
        $bilheteEncontrado = $bilhetemodel::findOne($id);

        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }

        $this->checkAccess('cancelar', $bilheteEncontrado);

        if ($bilheteEncontrado->estado == $bilhetemodel::ESTADO_CANCELADO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete já se encontra cancelado');
        }

        if (time() >= strtotime($bilheteEncontrado->voo->hora_partida_prevista)) {
            throw new \yii\web\ForbiddenHttpException('O voo já partiu');
        }

        $bilheteEncontrado->estado = $bilhetemodel::ESTADO_CANCELADO;
        $bilheteEncontrado->save();
        return $bilheteEncontrado;
    }


    // GET .../api/bilhetes/{id}/bagagens?access-token=...  → master/detail: o bilhete e as suas malas
    public function actionBagagens($id)
    {
        $bilhetemodel = new $this->modelClass();
        $bilheteEncontrado = $bilhetemodel::findOne($id);
        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }
        $this->checkAccess('bagagens', $bilheteEncontrado);

        $bagagens = [];
        foreach ($bilheteEncontrado->bagagems as $bagagem) {
            $bagagens[] = [
                'id' => $bagagem->id,
                'tipo' => $bagagem->tipoBagagem->nome,
                'peso' => $bagagem->peso,
                'preco' => $bagagem->preco,
            ];
        }
        return $bagagens;
    }

    public function actionDelete($id)
    {
        $bilheteModel = $this->modelClass;
        $bilhete = $bilheteModel::findOne($id);

        if ($bilhete == null) {
            throw new NotFoundHttpException('Não existe o bilhete indicado');
        }

        $this->checkAccess('delete', $bilhete);

        Bagagem::deleteAll(['bilhete_id' => $bilhete->id]);

        $bilhete->delete();
        return $bilhete;
    }

    // DELETE .../api/bilhetes/eliminar?access-token=...  → botão "Apagar histórico"
    // apaga só o histórico: bilhetes cancelados, utilizados ou de voos que já partiram
    // (os bilhetes ativos de voos futuros NÃO são apagados)
    public function actionEliminar()
    {
        $modelBilhete = $this->modelClass;
        $bilhetesPassageiro = $modelBilhete::find()->where(['passageiro_id' => $this->user->passageiro->id])->all();

        $apagados = 0;
        foreach ($bilhetesPassageiro as $bilhete) {
            $cancelado = $bilhete->estado == $modelBilhete::ESTADO_CANCELADO;
            $utilizado = $bilhete->estado == $modelBilhete::ESTADO_UTILIZADO;
            $jaPartiu = strtotime($bilhete->voo->hora_partida_prevista) < time();

            if ($cancelado || $utilizado || $jaPartiu) {
                // apagar primeiro as malas (chave estrangeira bilhete_id), depois o bilhete
                Bagagem::deleteAll(['bilhete_id' => $bilhete->id]);
                $bilhete->delete();
                $apagados++;
            }
        }

        return ['apagados' => $apagados];
    }
}
