<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use yii\rest\ActiveController;
use common\models\Passageiro;
use common\models\Voo;
use common\models\Bagagem;
use common\models\TipoBagagem;
use yii\web\NotFoundHttpException;

// todas as actions deste controller precisam de token (?access-token=...)
// pois o passageiro apenas pode ver os seus próprios bilhetes

class BilheteController extends ActiveController
{
    public $modelClass = 'common\models\Bilhete';

    // fica com o user autenticado, é preenchido no authCustom()
    public $user = null;

    // o yii lê isto antes de cada action: aqui liga-se a autenticação por token
    public function behaviors()
    {
        $behaviors = parent::behaviors();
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
            $this->user = $user_; // guarda o user para usar nas actions e no checkAccess()
            return $user_;
        }
        // token inválido => erro 403
        throw new \yii\web\ForbiddenHttpException('No authentication');
    }

    // Retira as actions automáticas do ActiveController, porque são substituídas por actions próprias:
    // index, create e update por actions com nomes mais claros, e o delete por um actionDelete() nosso
    // Sem o unset, as automáticas continuavam acessíveis e o nosso actionDelete() era ignorado
    // A view não é retirada: continua a ser usada a automática, apenas para o projeto da UC de SIS
    //
    // Correspondência com o CRUD:
    // CREATE: actionComprar()
    // INDEX: actionMeus()
    // VIEW: view automática
    // UPDATE: actionCheckin() e actionCancelar()
    // DELETE: actionDelete()

    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // impede que um user mexa nos bilhetes de outro
    // a view chama isto sozinha; no checkin, cancelar, bagagens e delete é chamado à mão
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($this->user && $model && $model->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não é seu');
        }
    }


    // GET .../api/bilhetes/meus?access-token=...
    // devolve todos os bilhetes do passageiro, cada um com as informações do voo + bagagens do bilhete
    // usado na aplicação android: getBilhetesAPI() no Singleton, chamado no BilheteFragment
    public function actionMeus()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        $resultado = [];
        foreach ($passageiro->bilhetes as $bilhete) {
            $voo = $bilhete->voo;

            // bagagens deste bilhete (o detalhe do bilhete na app mostra o peso e o preço)
            $bagagens = [];
            foreach ($bilhete->bagagems as $bagagem) {
                $bagagens[] = [
                    'id' => $bagagem->id,
                    'tipo_bagagem_id' => $bagagem->tipo_bagagem_id,
                    'tipo' => $bagagem->tipoBagagem->nome,
                    'peso' => $bagagem->peso,
                    'preco' => $bagagem->preco,
                ];
            }

            // os nomes das chaves têm de ser iguais aos que o parserJsonMeusBilhetes() lê
            $resultado[] = [
                'id' => $bilhete->id,
                'numero' => $bilhete->numero,
                'estado' => $bilhete->estado,
                'check_in' => $bilhete->check_in,
                'preco_total' => $bilhete->preco_total,
                'passageiro' => $passageiro->nome,
                'bagagens' => $bagagens,

                // dados do voo dentro do bilhete, assim a app não precisa de outro pedido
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

    // POST .../api/bilhetes/comprar?access-token=...
    // body: { "voo_id": 3, "tipo_bagagem_id": 2 }
    // usado na aplicação android: comprarBilheteAPI() no Singleton, chamado no botão "pagar" da CompraActivity
    public function actionComprar()
    {
        // vai buscar o voo com o id que a app enviou
        $voo = Voo::findOne(\Yii::$app->request->post('voo_id'));

        if (!$voo) {
            throw new \yii\web\NotFoundHttpException('Voo não existe');
        }
        // só se compram voos agendados ou atrasados que ainda não partiram
        if (!$voo->VooParaVenda()) {
            throw new \yii\web\ForbiddenHttpException('Este voo não está à venda');
        }

        // vai buscar o tipo de bagagem com o id que a app enviou
        $tipo = TipoBagagem::findOne(\Yii::$app->request->post('tipo_bagagem_id'));
        if (!$tipo) {
            throw new \yii\web\NotFoundHttpException('Tipo de bagagem não existe');
        }

        // passageiro ligado ao user autenticado; se o user não for passageiro dá erro 403
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);
        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        // preço da bagagem (a de mão custa 0)
        $precoBagagem = 0;
        if ($tipo && $tipo->preco > 0) {
            $precoBagagem = $tipo->preco;
        }

        // cria o bilhete já com o preço final (voo + bagagem)
        // o número é gerado aqui, ex: SKY-A1B2C3
        $bilhetemodel = new $this->modelClass();
        $bilhetemodel->numero = 'SKY-' . strtoupper(bin2hex(random_bytes(3)));
        $bilhetemodel->passageiro_id = $passageiro->id;
        $bilhetemodel->voo_id = $voo->id;
        $bilhetemodel->preco_total = $voo->preco_base + $precoBagagem;
        $bilhetemodel->estado = $bilhetemodel::ESTADO_PAGO;
        $bilhetemodel->data_compra = date('Y-m-d H:i:s');


        // se falhar a validação devolve os erros com o código 422
        if (!$bilhetemodel->save()) {
            \Yii::$app->response->setStatusCode(422);
            return $bilhetemodel->getErrors();
        }

        // cria a bagagem do tipo escolhido (também a de mão), ligada ao bilhete acabado de criar
        if ($tipo) {
            $bagagem = new Bagagem();
            $bagagem->bilhete_id = $bilhetemodel->id;
            $bagagem->tipo_bagagem_id = $tipo->id;
            $bagagem->peso = $tipo->peso_maximo;
            $bagagem->preco = $tipo->preco;
            $bagagem->save();
        }

        // 201 = criado; a app lê o id, o número e o total deste bilhete
        \Yii::$app->response->statusCode = 201;
        return $bilhetemodel;
    }


    // PUT .../api/bilhetes/{id}/checkin?access-token=... (sem body)
    // usado na aplicação android: checkinBilheteAPI() no Singleton, chamado na DetalheBilheteActivity
    public function actionCheckin($id)
    {
        $bilhetemodel = new $this->modelClass();

        $bilheteEncontrado = $bilhetemodel::findOne($id);
        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }
        // o bilhete tem de ser do user autenticado
        $this->checkAccess('checkin', $bilheteEncontrado);

        // só bilhetes pagos podem fazer check-in
        if ($bilheteEncontrado->estado != $bilhetemodel::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete não permite check-in');
        }

        //Verifica se o checkIn já foi feito
        if ($bilheteEncontrado->check_in) {
            throw new \yii\web\ForbiddenHttpException('O check-in já foi feito');
        }

        // o check-in só abre 48h antes da partida e fecha 1h antes (3600 = segundos de 1 hora)
        $partida = strtotime($bilheteEncontrado->voo->hora_partida_prevista);
        if (time() < $partida - 48 * 3600 || time() > $partida - 3600) {
            throw new \yii\web\ForbiddenHttpException('O check-in não está disponível');
        }

        // marca o check-in e guarda a hora em que foi feito
        $bilheteEncontrado->check_in = 1;
        $bilheteEncontrado->data_check_in = date('Y-m-d H:i:s');
        $bilheteEncontrado->save();
        return $bilheteEncontrado;
    }


    // PUT .../api/bilhetes/{id}/cancelar?access-token=... (sem body)
    // usado na app de android: cancelarBilheteAPI() no Singleton, chamado na DetalheBilheteActivity
    public function actionCancelar($id)
    {
        $bilhetemodel = new $this->modelClass();
        $bilheteEncontrado = $bilhetemodel::findOne($id);

        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }

        // o bilhete tem de ser do user autenticado
        $this->checkAccess('cancelar', $bilheteEncontrado);

        if ($bilheteEncontrado->estado == $bilhetemodel::ESTADO_CANCELADO) {
            throw new \yii\web\ForbiddenHttpException('Este bilhete já se encontra cancelado');
        }

        // depois da partida já não se pode cancelar
        if (time() >= strtotime($bilheteEncontrado->voo->hora_partida_prevista)) {
            throw new \yii\web\ForbiddenHttpException('O voo já partiu');
        }

        // o bilhete não é apagado, só muda de estado (fica no histórico)
        $bilheteEncontrado->cancelar();
        return $bilheteEncontrado;
    }



    // DELETE .../api/bilhetes/eliminar?access-token=... (sem body)
    // apaga o histórico do passageiro: bilhetes cancelados, utilizados ou de voos que já partiram
    // os bilhetes ativos de voos que ainda não partiram ficam guardados
    // apenas para o projeto da uc de sis: a app android ainda não tem o botão "apagar histórico"
    public function actionEliminar()
    {
        if (!$this->user->passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        // vai buscar todos os bilhetes do passageiro do user autenticado
        // não precisa do checkAccess(): só procura bilhetes deste passageiro
        $modelBilhete = $this->modelClass;
        $bilhetesPassageiro = $modelBilhete::find()->where(['passageiro_id' => $this->user->passageiro->id])->all();

        // conta quantos bilhetes foram apagados, para devolver no fim
        $apagados = 0;
        foreach ($bilhetesPassageiro as $bilhete) {
            // as três condições que fazem um bilhete ir para o histórico
            $cancelado = $bilhete->estado == $modelBilhete::ESTADO_CANCELADO;
            $utilizado = $bilhete->estado == $modelBilhete::ESTADO_UTILIZADO;
            $jaPartiu = strtotime($bilhete->voo->hora_partida_prevista) < time();

            // basta uma das três para o bilhete ser apagado
            if ($cancelado || $utilizado || $jaPartiu) {
                // as bagagens têm o bilhete_id, por isso têm de sair antes do bilhete
                Bagagem::deleteAll(['bilhete_id' => $bilhete->id]);
                $bilhete->delete();
                $apagados++;
            }
        }

        // ex: { "apagados": 3 }
        return ['apagados' => $apagados];
    }

    // SÓ API ----------------------------------------

    // aplicado apenas no contexto do projeto da uc de sis
    // esta action não é usada: seria o detalhe de um bilhete, mas a app já recebe tudo no bilhetes/meus, não sendo necessária a sua aplicação
    // GET .../api/bilhetes/meu-bilhete?id=11&access-token=...
    public function actionMeuBilhete($id)
    {

        $modelBilhete = $this->modelClass;
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);
        $bilhete = $modelBilhete::findOne($id);

        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        // o bilhete tem de existir e ser deste passageiro
        if ($bilhete == null || $bilhete->passageiro_id != $passageiro->id) {
            throw new \yii\web\NotFoundHttpException('Bilhete não encontrado.');
        }

        $this->checkAccess('meu-bilhete', $bilhete);

        $bilheteClassPersonalizada = new \stdClass;
        $voo = $bilhete->voo;

        $bilheteClassPersonalizada->id = $bilhete->id;
        $bilheteClassPersonalizada->numero_bilhete = $bilhete->numero;
        $bilheteClassPersonalizada->estado = $bilhete->estado;
        $bilheteClassPersonalizada->check_in = $bilhete->check_in;
        $bilheteClassPersonalizada->preco_total = $bilhete->preco_total;
        $bilheteClassPersonalizada->passageiro_nome = $passageiro->nome;
        $bilheteClassPersonalizada->numero_voo = $voo->numero;
        $bilheteClassPersonalizada->aeroportoOrigem = $voo->aeroportoOrigem->codigo_iata;
        $bilheteClassPersonalizada->aeroportoDestino = $voo->aeroportoDestino->codigo_iata;
        $bilheteClassPersonalizada->hora_partida_prevista = $voo->hora_partida_prevista;
        $bilheteClassPersonalizada->porta_embarque = $voo->porta_embarque;
        $bilheteClassPersonalizada->voos = $voo->escalas;

        // bagagens deste bilhete (só os campos que a app usa)
        $bagagens = [];
        foreach ($bilhete->bagagems as $bagagem) {
            $bagagens[] = [
                'id' => $bagagem->id,
                'tipo_bagagem_id' => $bagagem->tipo_bagagem_id,
                'peso' => $bagagem->peso,
                'preco' => $bagagem->preco,
            ];
        }

        $bilheteClassPersonalizada->bagagens = $bagagens;

        return $bilheteClassPersonalizada;
    }

    // GET .../api/bilhetes/{id}/bagagens?access-token=...
    // master/detail: devolve as bagagens de um bilhete
    // apenas para o projeto da uc de sis: na app as bagagens já vêm dentro do bilhetes/meus
    public function actionBagagens($id)
    {
        $bilhetemodel = new $this->modelClass();
        $bilheteEncontrado = $bilhetemodel::findOne($id);
        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException('Bilhete não existe');
        }
        // o bilhete tem de ser do user autenticado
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

    // DELETE .../api/bilhetes/{id}?access-token=...
    // substitui o delete automático (tirado no actions()): apaga primeiro as bagagens e depois o bilhete
    // apenas para o projeto da uc de sis: na app o bilhete é cancelado, não apagado
    public function actionDelete($id)
    {
        $bilheteModel = $this->modelClass;
        $bilhete = $bilheteModel::findOne($id);

        if ($bilhete == null) {
            throw new NotFoundHttpException('Não existe o bilhete indicado');
        }

        // o bilhete tem de ser do user autenticado
        $this->checkAccess('delete', $bilhete);

        // as bagagens têm o bilhete_id, por isso têm de sair antes do bilhete
        Bagagem::deleteAll(['bilhete_id' => $bilhete->id]);

        $bilhete->delete();
        return $bilhete;
    }

}