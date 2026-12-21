<?php

namespace backend\modules\api\components;

use Yii;
use yii\filters\auth\AuthMethod;

// Autenticação por token no URL (?access-token=...)
// Estende o AuthMethod, por isso o Yii chama o authenticate() antes de cada action
class CustomAuth extends AuthMethod
{
    // função que vem do behaviors() do controller: 'auth' => [$this, 'authCustom']
    public $auth;

    // Chamado pelo Yii, os 3 parâmetros são obrigatórios por causa do AuthMethod, mas aqui não são usados
    public function authenticate($user, $request, $response)
    {
        // lê o TOKEN do URL ?access-token=
        $strToken = Yii::$app->request->getQueryParam('access-token');

        // só autentica se o controller tiver indicado uma função no 'auth'?
        if ($this->auth) {

            // chama o authCustom() do controller e passa-lhe o token
            // é igual a fazer $controller->authCustom($strToken)
            $identity = call_user_func($this->auth, $strToken);

            // token errado ou inexistente: devolve null e o Yii responde 401
            if ($identity === null) {
                return null;
            }
            // devolveu/encontra o user autenticado, e a action pode correr
            return $identity;
        }

        // sem função no 'auth' não há como validar o token
        return null;
    }
}