<?php

namespace backend\modules\api\components;

use Yii;
use yii\filters\auth\AuthMethod;

// Autenticação por token no URL (?access-token=...)
// Estende o AuthMethod: o Yii chama o authenticate() sozinho antes de cada action
class CustomAuth extends AuthMethod
{
    // recebe o valor de 'auth' => [$this, 'authCustom'] do behaviors() do controller
    public $auth;

    // chamado pelo Yii antes da action (os 3 parâmetros são do Yii, não são usados aqui)
    public function authenticate($user, $request, $response)
    {
        // lê o TOKEN do URL ?access-token=
        $strToken = Yii::$app->request->getQueryParam('access-token');

        // o controller indicou uma função no 'auth'?
        if ($this->auth) {
            // chama a função 'authCustom()' do controlador, com o token
            // (o mesmo que: $controller->authCustom($strToken))
            $identity = call_user_func($this->auth, $strToken);

            // não devolveu nenhum user → o Yii responde 401
            if ($identity === null) {
                return null;
            }
            // devolveu o user → autenticado, a action pode correr
            return $identity;
        }

        // o controller não indicou nenhuma função → não autentica
        return null;
    }
}