<?php

namespace backend\modules\api\controllers;

use common\models\User;
use yii\rest\ActiveController;
use yii\filters\auth\HttpBasicAuth;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use common\models\Passageiro;
use common\models\Voo;
use common\models\Bagagem;
use common\models\TipoBagagem;

class BilheteController extends ActiveController
{
    // modelo usado por este controller
    public $modelClass = 'common\models\Bilhete';

    // aqui fica guardado o user que fez login (preenchido no authf)
    public $user = null;


    // ===================== AUTENTICAÇÃO =====================

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // todos os pedidos têm de trazer username e password (Basic Auth)
        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::className(),
            'auth' => [$this, 'authf'],
        ];
        return $behaviors;
    }

    public function authf($username, $password)
    {
        // procura o user e confirma a password
        $user = User::findByUsername($username);
        if ($user && $user->validatePassword($password)) {
            $this->user = $user;   // guarda o user para as ações saberem quem é
            return $user;
        }
        throw new ForbiddenHttpException('No authentication'); // 403
    }


    // ===================== AÇÕES AUTOMÁTICAS =====================

    public function actions()
    {
        $actions = parent::actions();
        // tira as automáticas que não queremos; fica só a "view"
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // corre antes da "view" (GET api/bilhetes/{id})
    public function checkAccess($action, $model = null, $params = [])
    {
        // se o bilhete não for do user autenticado, não deixa ver
        if ($action === 'view' && $model->passageiro->user_id != $this->user->id) {
            throw new ForbiddenHttpException('Este bilhete não é seu.');
        }
    }


    // ===================== AÇÕES CUSTOM =====================

    // GET api/bilhetes/meus
    public function actionMeus()
    {
        // passageiro do user autenticado
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // todos os bilhetes desse passageiro
        $bilhetemodel = new $this->modelClass;
        return $bilhetemodel::find()->where(['passageiro_id' => $passageiro->id])->all();
    }


    // POST api/bilhetes/comprar
// JSON enviado pela app: { "voo_id": 3, "bagagens": [1, 2] }
    public function actionComprar()
    {
        // 1. ler os dados enviados pela app
        $voo_id = \Yii::$app->request->post('voo_id');
        $bagagens = \Yii::$app->request->post('bagagens', []);   // [] se não enviar malas

        // 2. o voo tem de existir
        $voo = Voo::findOne($voo_id);
        if ($voo == null) {
            throw new NotFoundHttpException('Voo não existe.');
        }
        // e tem de estar à venda (estado, hora e lugares livres)
        if (!$voo->VooParaVenda()) {
            throw new ForbiddenHttpException('Este voo não está à venda.');
        }

        // 3. confirmar que os tipos de bagagem existem (antes de gravar alguma coisa)
        $tipos = [];
        foreach ($bagagens as $tipo_id) {
            $tipo = TipoBagagem::findOne($tipo_id);
            if ($tipo == null) {
                throw new NotFoundHttpException('Tipo de bagagem não existe.');
            }
            $tipos[] = $tipo;
        }

        // 4. criar o bilhete (o preço começa no preço do voo; o total é calculado no fim)
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        $bilhete = new $this->modelClass;
        $bilhete->numero = 'SKY-' . strtoupper(bin2hex(random_bytes(3)));
        $bilhete->passageiro_id = $passageiro->id;
        $bilhete->voo_id = $voo->id;
        $bilhete->preco_total = $voo->preco_base;
        $bilhete->estado = $bilhete::ESTADO_PAGO;
        $bilhete->data_compra = date('Y-m-d H:i:s');
        $bilhete->save();

        // 5. criar uma mala por cada tipo, ligada ao bilhete
        foreach ($tipos as $tipo) {
            $bagagem = new Bagagem();
            $bagagem->bilhete_id = $bilhete->id;
            $bagagem->tipo_bagagem_id = $tipo->id;
            $bagagem->peso = $tipo->peso_maximo;
            $bagagem->preco = $tipo->preco;
            $bagagem->save();
        }

        // 6. calcular o total com a função do modelo (voo + malas) e gravar
        $bilhete->calcularPrecoFinal();

        return $bilhete;
    }

    // POST api/bilhetes/{id}/checkin
    public function actionCheckin($id)
    {
        // 1. buscar o bilhete
        $bilhete = $this->modelClass::findOne($id);

        // 2. tem de existir
        if ($bilhete == null) {
            throw new NotFoundHttpException('Bilhete não existe.');
        }
        // 3. tem de ser do user autenticado
        if ($bilhete->passageiro->user_id != $this->user->id) {
            throw new ForbiddenHttpException('Este bilhete não é seu.');
        }
        // 4. tem de estar pago
        if ($bilhete->estado != $bilhete::ESTADO_PAGO) {
            throw new ForbiddenHttpException('Este bilhete não permite check-in.');
        }

        // 5. só entre 48h e 1h antes da partida
        $partida = strtotime($bilhete->voo->hora_partida_prevista);
        if (time() < $partida - 48 * 3600 || time() > $partida - 3600) {
            throw new ForbiddenHttpException('O check-in não está disponível.');
        }

        // 6. marcar o check-in
        $bilhete->check_in = 1;
        $bilhete->data_check_in = date('Y-m-d H:i:s');
        $bilhete->save();

        return $bilhete;
    }


    // POST api/bilhetes/{id}/cancelar
    public function actionCancelar($id)
    {
        // 1. buscar o bilhete
        $bilhete = $this->modelClass::findOne($id);

        // 2. tem de existir
        if ($bilhete == null) {
            throw new NotFoundHttpException('Bilhete não existe.');
        }
        // 3. tem de ser do user autenticado
        if ($bilhete->passageiro->user_id != $this->user->id) {
            throw new ForbiddenHttpException('Este bilhete não é seu.');
        }
        // 4. o voo ainda não pode ter partido
        if (time() >= strtotime($bilhete->voo->hora_partida_prevista)) {
            throw new ForbiddenHttpException('O voo já partiu.');
        }

        // 5. mudar o estado para cancelado
        $bilhete->estado = $bilhete::ESTADO_CANCELADO;
        $bilhete->save();

        return $bilhete;
    }


    // GET api/bilhetes/{id}/bagagens
    public function actionBagagens($id)
    {
        // 1. buscar o bilhete
        $bilhete = $this->modelClass::findOne($id);

        // 2. tem de existir
        if ($bilhete == null) {
            throw new NotFoundHttpException('Bilhete não existe.');
        }
        // 3. tem de ser do user autenticado
        if ($bilhete->passageiro->user_id != $this->user->id) {
            throw new ForbiddenHttpException('Este bilhete não é seu.');
        }

        // 4. devolver as malas do bilhete (relação getBagagems do modelo Bilhete)
        return $bilhete->bagagems;
    }
}