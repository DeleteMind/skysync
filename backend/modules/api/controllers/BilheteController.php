<?php

namespace backend\modules\api\controllers;

use yii\filters\auth\HttpBasicAuth;
use yii\rest\ActiveController;
use common\models\Passageiro;
use common\models\Voo;
use common\models\Bagagem;
use common\models\TipoBagagem;

class BilheteController extends ActiveController
{
    public $modelClass = 'common\models\Bilhete';

    // user autenticado (começa null mas depois é preenchido na função auth, onde vai guardar o user autenticado)
    public $user = null;

    // CORRE EM TODOS OS PEDIDOS ANTES DAS AÇÕES
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::className(),
            // Antes de qualquer ação deste controller usa o HttpBasicAuth e chama o método auth para verificar o username e a password, e não o token
            'auth' => [$this, 'auth'],
        ];
        return $behaviors;
    }



    // o nome 'auth' neste método tem de ser igual ao nome 'auth' na função behaviors
    public function auth($username, $password)
    {
        $user = \common\models\User::findByUsername($username);
        if ($user && $user->validatePassword($password))
        {
            $this->user = $user; // guardar quem fez o login autenticado
            return $user;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }


    // GET api/bilhetes/meus
    // Na app esta action irá preencher os 'Meus Bilhetes'

    public function actionMeus()
    {
        // passageiro do user autenticado
        // SELECT * FROM passageiro WHERE user_id = 7
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // objeto Bilhete só para fazer o find()
        $bilhetemodel = new $this->modelClass;

        // vai buscar todos os bilhetes deste passageiro
        // SELECT * FROM bilhete WHERE passageiro_id = 3
        $todosBilhetesPassageiro = $bilhetemodel::find()->where(['passageiro_id' => $passageiro->id])->all(); //array
        return $todosBilhetesPassageiro;
    }



    // POST api/bilhetes/comprar
    // Na app: ecrã "Comprar bilhetes", botão "Pagar"
    // JSON enviado pela app:
    //   com mala: { "voo_id": 3, "tipo_bagagem_id": 2 }

    public function actionComprar()
    {
        // 1. ler os dados enviados pela app
        $voo_id = \Yii::$app->request->getBodyParam('voo_id');             // ex.: 3
        $tipo_id = \Yii::$app->request->getBodyParam('tipo_bagagem_id');   // ex.: 2 (null se não enviar)

        // 2. o voo tem de existir e estar à venda
        // SELECT * FROM voo WHERE id = 3
        $voo = Voo::findOne($voo_id);
        if (!$voo) {
            throw new \yii\web\NotFoundHttpException("Voo não existe");
        }
        // estado agendado/atrasado, ainda não partiu e tem lugares livres (função do modelo Voo)
        if (!$voo->VooParaVenda()) {
            throw new \yii\web\ForbiddenHttpException("Este voo não está à venda");
        }

        // 3. tipo de bagagem escolhido; só se guarda a de porão (a de mão tem preço 0, como no frontend)
        // SELECT * FROM tipo_bagagem WHERE id = 2
        $tipo = TipoBagagem::findOne($tipo_id);
        $temPorao = $tipo && $tipo->preco > 0;

        // 4. passageiro do user autenticado (guardado no auth)
        // SELECT * FROM passageiro WHERE user_id = 7
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // 5. criar o bilhete (o preço começa no preço do voo)
        $bilhetemodel = new $this->modelClass;
        $bilhetemodel->numero = 'SKY-' . strtoupper(bin2hex(random_bytes(3)));
        $bilhetemodel->passageiro_id = $passageiro->id;
        $bilhetemodel->voo_id = $voo->id;
        $bilhetemodel->preco_total = $voo->preco_base;
        $bilhetemodel->estado = $bilhetemodel::ESTADO_PAGO;   // pagamento simulado
        $bilhetemodel->data_compra = date('Y-m-d H:i:s');

        // INSERT INTO bilhete ... (é aqui que o bilhete fica com id)
        if (!$bilhetemodel->save()) {
            \Yii::$app->response->statusCode = 422;
            return $bilhetemodel->getErrors();   // mostra porque é que não gravou
        }

        // 6. guardar a bagagem de porão, ligada ao bilhete pelo bilhete_id
        if ($temPorao) {
            $bagagem = new Bagagem();
            $bagagem->bilhete_id = $bilhetemodel->id;
            $bagagem->tipo_bagagem_id = $tipo->id;
            $bagagem->peso = $tipo->peso_maximo;
            $bagagem->preco = $tipo->preco;
            $bagagem->save();   // INSERT INTO bagagem ...
        }

        // 7. preço final = voo + bagagens (função do modelo Bilhete, grava o total)
        $bilhetemodel->calcularPrecoFinal();

        // 8. o bilhete é convertido em JSON e enviado à app
        return $bilhetemodel;
    }

    // PUT api/bilhetes/{id}/checkin
    public function actionCheckin($id)
    {
        $bilhetemodel = new $this->modelClass;
        $bilheteEncontrado = $bilhetemodel::findOne($id);

        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }
        if ($bilheteEncontrado->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não é seu");
        }
        if ($bilheteEncontrado->estado != $bilhetemodel::ESTADO_PAGO) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não permite check-in");
        }

        // só entre 48h e 1h antes da partida
        $partida = strtotime($bilheteEncontrado->voo->hora_partida_prevista);
        if (time() < $partida - 48 * 3600 || time() > $partida - 3600) {
            throw new \yii\web\ForbiddenHttpException("O check-in não está disponível");
        }

        $bilheteEncontrado->check_in = 1;
        $bilheteEncontrado->data_check_in = date('Y-m-d H:i:s');

        if ($bilheteEncontrado->save()) {
            return $bilheteEncontrado;
        }

        \Yii::$app->response->statusCode = 422;
        return $bilheteEncontrado->getErrors();
    }


    // PUT api/bilhetes/{id}/cancelar
    public function actionCancelar($id)
    {
        $bilhetemodel = new $this->modelClass;
        $bilheteEncontrado = $bilhetemodel::findOne($id);

        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }
        if ($bilheteEncontrado->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não é seu");
        }
        if (time() >= strtotime($bilheteEncontrado->voo->hora_partida_prevista)) {
            throw new \yii\web\ForbiddenHttpException("O voo já partiu");
        }

        $bilheteEncontrado->estado = $bilhetemodel::ESTADO_CANCELADO;

        if ($bilheteEncontrado->save()) {
            return $bilheteEncontrado;
        }

        \Yii::$app->response->statusCode = 422;
        return $bilheteEncontrado->getErrors();
    }


    // GET api/bilhetes/{id}/bagagens
    // Relação master/detail: o bilhete (master) e as suas malas (detalhes)
    // Na app: secção "Bagagem" do Detalhe do bilhete (só para ver)
    public function actionBagagens($id)
    {
        $bilhetemodel = new $this->modelClass;
        $bilheteEncontrado = $bilhetemodel::findOne($id);

        if (!$bilheteEncontrado) {
            throw new \yii\web\NotFoundHttpException("Bilhete não existe");
        }
        if ($bilheteEncontrado->passageiro->user_id != $this->user->id) {
            throw new \yii\web\ForbiddenHttpException("Este bilhete não é seu");
        }

        // detalhes: as malas do bilhete (relação getBagagems), cada uma com o nome do tipo
        $bagagens = [];
        foreach ($bilheteEncontrado->bagagems as $bagagem) {
            $bagagens[] = [
                'id' => $bagagem->id,
                'tipo' => $bagagem->tipoBagagem->nome,   // ex.: Porão 23kg (relação getTipoBagagem da Bagagem)
                'peso' => $bagagem->peso,
                'preco' => $bagagem->preco,
            ];
        }
        return $bagagens;
    }


    // PARA AS AÇÕES AUTOMÁTICAS
    // das ações automáticas, só fica a "view" (GET api/bilhetes/{id})
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // corre antes da "view" automática (GET api/bilhetes/{id})
    public function checkAccess($action, $model = null, $params = [])
    {
        // Basic Auth
        if ($this->user)
        {
            // só deixa ver o bilhete se for do user autenticado
            if ($action === "view" && $model->passageiro->user_id != $this->user->id)
            {
                throw new \yii\web\ForbiddenHttpException('Este bilhete não é seu');
            }
        }
    }

}