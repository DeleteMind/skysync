<?php

namespace backend\modules\api\controllers;

use backend\modules\api\components\CustomAuth;
use yii\rest\Controller;
use common\models\User;
use common\models\Passageiro;

// Contém o CRUD completo
// controller das contas: login, registo, perfil, apagar conta e logout
// estende o Controller (e não o ActiveController), por isso não tem actions automáticas
class UserController extends Controller
{
    // fica com o user autenticado, é preenchido no authCustom()
    public $user = null;

    // o yii lê isto antes de cada action: aqui liga-se a autenticação por token
    public function behaviors()
    {
        // vai buscar os behaviors que o Controller já traz (ex: devolver as respostas em json)
        // assim junta-se a autenticação sem perder esses
        $behaviors = parent::behaviors();

        // o perfil, o apagar e o logout pedem ?access-token=...
        // o registo e o login não pedem, porque o user ainda não tem token
        $behaviors['authenticator'] = [
            'class' => CustomAuth::className(),
            'except' => ['registo', 'login'],
            'auth' => [$this, 'authCustom'],   // 'auth' é a propriedade $auth da CustomAuth
        ];

        return $behaviors;
    }

    // chamado pela CustomAuth com o token que veio no url
    public function authCustom($token)
    {
        // procura o user com esse token (auth_key) e com a conta ativa
        $user_ = User::findIdentityByAccessToken($token);
        if ($user_) {
            $this->user = $user_; // guarda o user para usar nas actions
            return $user_;
        }
        // token inválido => erro 403
        throw new \yii\web\ForbiddenHttpException('No authentication');
    }


    // POST .../api/users/login (sem token)
    // body: { "username": "...", "password": "..." }
    // usado na aplicação android: loginAPI() no Singleton, chamado na LoginActivity
    public function actionLogin()
    {
        // lê o username e a password do body; se não vierem ficam vazios
        $username = \Yii::$app->request->post('username', '');
        $password = \Yii::$app->request->post('password', '');

        // o user tem de existir e a password tem de bater certo com a hash guardada
        $user = User::findByUsername($username);
        if ($user && $password !== '' && $user->validatePassword($password)) {
            // devolve o token (auth_key) que a app guarda e envia nos outros pedidos
            return [
                'success' => true,
                'token' => $user->auth_key,
                'username' => $user->username,
            ];
        }
        // login errado: a app lê o "success" no parserJsonLogin() e mostra o erro
        return ['success' => false];
    }


    // POST .../api/users/registo (sem token)
    // body: { "username": "...", "email": "...", "password": "...",
    //         "nome": "...", "tipo_documento": "...", "numero_documento": "...",
    //         "nacionalidade": "...", "contacto": "..." }
    // usado na aplicação android: registoAPI() no Singleton, chamado na RegistoActivity
    public function actionRegisto()
    {
        $request = \Yii::$app->request;

        // o username e o email não se podem repetir
        if (User::findOne(['username' => $request->post('username')])) {
            \Yii::$app->response->statusCode = 422;
            return ['username' => ['Este username já está registado.']];
        }
        if (User::findOne(['email' => $request->post('email')])) {
            \Yii::$app->response->statusCode = 422;
            return ['email' => ['Este email já está registado.']];
        }

        // cria o user (dados da conta)
        $usermodel = new User();
        $usermodel->username = $request->post('username');
        $usermodel->email = $request->post('email');
        $usermodel->setPassword($request->post('password', '')); // guarda a hash, não a password
        $usermodel->generateAuthKey(); // gera a auth_key (o token) do novo user
        $usermodel->status = User::STATUS_ACTIVE;

        if (!$usermodel->save()) {
            \Yii::$app->response->statusCode = 422;
            return $usermodel->getErrors();
        }

        // cria o passageiro ligado ao user (dados pessoais)
        $passageiro = new Passageiro();
        $passageiro->user_id = $usermodel->id;
        $passageiro->nome = $request->post('nome');
        $passageiro->tipo_documento = $request->post('tipo_documento');
        $passageiro->numero_documento = $request->post('numero_documento');
        $passageiro->nacionalidade = $request->post('nacionalidade');
        $passageiro->contacto = $request->post('contacto');

        // se o passageiro tiver erros, apaga mesmo o user criado (não é soft delete)
        // assim não fica um user sem passageiro na base de dados
        if (!$passageiro->save()) {
            User::deleteAll(['id' => $usermodel->id]);
            \Yii::$app->response->statusCode = 422;
            return $passageiro->getErrors();
        }

        // dá ao novo user o role "passageiro" (rbac)
        $auth = \Yii::$app->authManager;
        $auth->assign($auth->getRole('passageiro'), $usermodel->id);

        return [
            'id' => $usermodel->id,
            'username' => $usermodel->username,
            'passageiro' => $passageiro,
        ];
    }


    // a mesma action trata dos dois pedidos:
    // GET .../api/users/perfil?access-token=... => ver o perfil
    // usado na aplicação android: getPerfilAPI() no Singleton, chamado no PerfilFragment
    // PUT .../api/users/perfil?access-token=... => alterar o perfil (só muda os campos enviados)
    // usado na aplicação android: editarPerfilAPI() no Singleton, chamado no botão "guardar" do PerfilFragment
    // body do PUT (todos opcionais): { "nome": "...", "tipo_documento": "...", "numero_documento": "...",
    //                                  "nacionalidade": "...", "contacto": "...", "email": "..." }
    public function actionPerfil()
    {
        // passageiro ligado ao user autenticado
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        $request = \Yii::$app->request;

        // só altera os dados se o pedido for PUT; no GET passa logo para o return
        if ($request->isPut) {
            // o 2º parâmetro do post() é o valor atual: se o campo não vier no body, fica igual
            $passageiro->nome = $request->post('nome', $passageiro->nome);
            $passageiro->tipo_documento = $request->post('tipo_documento', $passageiro->tipo_documento);
            $passageiro->numero_documento = $request->post('numero_documento', $passageiro->numero_documento);
            $passageiro->nacionalidade = $request->post('nacionalidade', $passageiro->nacionalidade);
            $passageiro->contacto = $request->post('contacto', $passageiro->contacto);

            // o email novo não pode pertencer a outro user
            $email = $request->post('email');
            $outro = User::findOne(['email' => $email]);
            if ($email && $outro && $outro->id != $this->user->id) {
                \Yii::$app->response->statusCode = 422;
                return ['email' => ['Este email já está registado.']];
            }

            // primeiro grava o passageiro; o email só muda se o passageiro gravar bem
            if (!$passageiro->save()) {
                \Yii::$app->response->statusCode = 422;
                return $passageiro->getErrors();
            }
            // o email fica na tabela user, não no passageiro
            if ($email) {
                $this->user->email = $email;
                if (!$this->user->save()) {
                    \Yii::$app->response->statusCode = 422;
                    return $this->user->getErrors();
                }
            }
        }

        // a app lê o email aqui fora e os outros dados dentro do "passageiro" (parserJsonPerfil())
        return [
            'username' => $this->user->username,
            'email' => $this->user->email,
            'passageiro' => $passageiro,
        ];
    }


    // DELETE .../api/users/apagar?access-token=...
    // usado na aplicação android: apagarPerfilAPI() no Singleton, chamado no botão "apagar conta" do PerfilFragment
    public function actionApagar()
    {
        $passageiro = Passageiro::findOne(['user_id' => $this->user->id]);

        if (!$passageiro) {
            throw new \yii\web\ForbiddenHttpException('Este utilizador não é um passageiro');
        }

        // cancela os bilhetes ativos (reservados ou pagos) de voos que ainda não partiram
        $cancelados = 0;
        foreach ($passageiro->bilhetes as $bilhete) {
            $ativo = $bilhete->estado == $bilhete::ESTADO_RESERVADO || $bilhete->estado == $bilhete::ESTADO_PAGO;
            $futuro = strtotime($bilhete->voo->hora_partida_prevista) > time();

            if ($ativo && $futuro) {
                $bilhete->cancelar();
                $cancelados++;
            }
        }

        // soft delete: o user não é apagado da base de dados, só muda o status
        // o findIdentityByAccessToken() só aceita contas ativas, por isso o token deixa de funcionar
        $this->user->status = User::STATUS_DELETED;
        $this->user->save();

        return ['mensagem' => 'Conta apagada', 'bilhetes_cancelados' => $cancelados];
    }


    // POST .../api/users/logout?access-token=... (sem body)
    // gera um token novo, assim o token antigo deixa de funcionar
    public function actionLogout()
    {
        $this->user->generateAuthKey(); // token novo
        $this->user->save();
        return ['mensagem' => 'Sessão terminada'];
    }

}