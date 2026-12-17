<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use yii\rest\Controller;
use common\models\User;
use common\models\Passageiro;

class UserController extends Controller
{
    // user autenticado (guardado na função authCustom)
    public $user = null;

    // Este metodo é chamado pelo Yii antes de qualquer ação; é aqui que dizemos os "filtros"
    // que o pedido tem de passar primeiro, como a autenticação
    public function behaviors()
    {
        // vai buscar os behaviors que o yii\rest\Controller já traz (por exemplo, transformar a resposta em JSON)
        // assim acrescentamos os nossos sem perder esses
        $behaviors = parent::behaviors();

        // perfil, apagar, logout: ?access-token=...
        // registo e login não pedem token
        $behaviors['authenticator'] = [
            'class' => CustomAuth::className(),
            'except' => ['registo', 'login'],
            'auth' => [$this, 'authCustom'],   // 'auth' é o nome da propriedade da CustomAuth
        ];

        return $behaviors;
    }

    // chamada pela CustomAuth (pedidos com ?access-token=...)
    public function authCustom($token)
    {
        $user_ = User::findIdentityByAccessToken($token);
        if ($user_) {
            $this->user = $user_; // guardar user autenticado
            return $user_;
        }
        throw new \yii\web\ForbiddenHttpException('No authentication'); //403
    }


    // POST .../api/users/login   (sem token)  → ecrã Login
    // body: { "username": "...", "password": "..." }
    public function actionLogin()
    {
        $username = \Yii::$app->request->post('username', '');
        $password = \Yii::$app->request->post('password', '');

        $user = User::findByUsername($username);
        if ($user && $user->validatePassword($password)) {
            return [
                'success' => true,
                'token' => $user->auth_key,
                'username' => $user->username,
            ];
        }
        return ['success' => false];
    }


    // POST .../api/users/registo   (sem token)  → ecrã "Criar conta"
    // body: { "username": "...", "email": "...", "password": "...",
    //         "nome": "...", "tipo_documento": "...", "numero_documento": "...",
    //         "nacionalidade": "...", "contacto": "..." }
    public function actionRegisto()
    {
        $request = \Yii::$app->request;

        // username e email não podem repetir
        if (User::findOne(['username' => $request->post('username')])) {
            \Yii::$app->response->statusCode = 422;
            return ['username' => ['Este username já está registado.']];
        }
        if (User::findOne(['email' => $request->post('email')])) {
            \Yii::$app->response->statusCode = 422;
            return ['email' => ['Este email já está registado.']];
        }

        // 1. criar o user
        $usermodel = new User();
        $usermodel->username = $request->post('username');
        $usermodel->email = $request->post('email');
        $usermodel->setPassword($request->post('password', ''));
        $usermodel->generateAuthKey(); // gera a auth_key (o token) do novo utilizador
        $usermodel->status = User::STATUS_ACTIVE;

        if (!$usermodel->save()) {
            \Yii::$app->response->statusCode = 422;
            return $usermodel->getErrors();
        }

        // 2. criar o passageiro ligado ao user
        $passageiro = new Passageiro();
        $passageiro->user_id = $usermodel->id;
        $passageiro->nome = $request->post('nome');
        $passageiro->tipo_documento = $request->post('tipo_documento');
        $passageiro->numero_documento = $request->post('numero_documento');
        $passageiro->nacionalidade = $request->post('nacionalidade');
        $passageiro->contacto = $request->post('contacto');

        // se o passageiro tiver erros, apaga MESMO o user criado (não é soft delete) e devolve os erros
        if (!$passageiro->save()) {
            User::deleteAll(['id' => $usermodel->id]);
            \Yii::$app->response->statusCode = 422;
            return $passageiro->getErrors();
        }

        // 3. cargo passageiro (RBAC)
        $auth = \Yii::$app->authManager;
        $auth->assign($auth->getRole('passageiro'), $usermodel->id);

        return [
            'id' => $usermodel->id,
            'username' => $usermodel->username,
            'passageiro' => $passageiro,
        ];
    }


    // GET .../api/users/perfil?access-token=...  → ver o perfil
    // PUT .../api/users/perfil?access-token=...  → alterar o perfil (só os campos enviados)
    // body do PUT (todos opcionais): { "nome": "...", "tipo_documento": "...", "numero_documento": "...",
    //                                  "nacionalidade": "...", "contacto": "...", "email": "..." }
    public function actionPerfil()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        $request = \Yii::$app->request;

        if ($request->isPut) {
            $passageiro->nome = $request->post('nome', $passageiro->nome);
            $passageiro->tipo_documento = $request->post('tipo_documento', $passageiro->tipo_documento);
            $passageiro->numero_documento = $request->post('numero_documento', $passageiro->numero_documento);
            $passageiro->nacionalidade = $request->post('nacionalidade', $passageiro->nacionalidade);
            $passageiro->contacto = $request->post('contacto', $passageiro->contacto);

            // o email novo não pode ser de outro user
            $email = $request->post('email');
            $outro = User::findOne(['email' => $email]);
            if ($email && $outro && $outro->id != $this->user->id) {
                \Yii::$app->response->statusCode = 422;
                return ['email' => ['Este email já está registado.']];
            }

            // 1.º o passageiro; só se gravar é que muda o email
            if (!$passageiro->save()) {
                \Yii::$app->response->statusCode = 422;
                return $passageiro->getErrors();
            }
            if ($email) {
                $this->user->email = $email;
                $this->user->save();
            }
        }

        return [
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => $passageiro,
        ];
    }


    // DELETE .../api/users/perfil?access-token=...  → botão "Apagar conta"
    public function actionApagar()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        // cancelar os bilhetes ativos de voos que ainda não partiram
        $cancelados = 0;
        foreach ($passageiro->bilhetes as $bilhete) {
            $ativo = $bilhete->estado == $bilhete::ESTADO_RESERVADO || $bilhete->estado == $bilhete::ESTADO_PAGO;
            $futuro = strtotime($bilhete->voo->hora_partida_prevista) > time();

            if ($ativo && $futuro) {
                $bilhete->estado = $bilhete::ESTADO_CANCELADO;
                $bilhete->save();
                $cancelados++;
            }
        }

        // soft delete: a conta fica com status apagado (o token deixa de funcionar)
        $this->user->status = User::STATUS_DELETED;
        $this->user->save();

        return ['mensagem' => 'Conta apagada', 'bilhetes_cancelados' => $cancelados];
    }


    // POST .../api/users/logout?access-token=...   (sem body)  → botão "Terminar sessão"
    public function actionLogout()
    {
        $this->user->generateAuthKey(); // token novo
        $this->user->save();
        return ['mensagem' => 'Sessão terminada'];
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
