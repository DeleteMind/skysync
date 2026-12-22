<?php

declare(strict_types=1);

namespace frontend\tests\Functional;

use common\models\Passageiro;
use common\models\User;
use frontend\tests\Support\FunctionalTester;

final class PassageiroCreateCest
{
    public function criarPassageiroComSucesso(FunctionalTester $I): void
    {
        // 1. Aceder à página de criação (registo de conta)
        $I->amOnRoute('site/signup');
        $I->see('Criar conta', 'h1');

        // 2. Preencher os campos do formulário (atributo name="SignupForm[...]")
        // dados do passageiro
        $I->fillField('SignupForm[nome]', 'Teste Passageiro');
        $I->selectOption('SignupForm[tipo_documento]', 'passaporte');
        $I->fillField('SignupForm[numero_documento]', 'TESTE12345');
        $I->fillField('SignupForm[nacionalidade]', 'Portuguesa');
        $I->fillField('SignupForm[contacto]', '912345678');
        // dados da conta
        $I->fillField('SignupForm[username]', 'passageiro_teste');
        $I->fillField('SignupForm[email]', 'passageiro_teste@skysync.pt');
        $I->fillField('SignupForm[password]', '12345678');

        // 3. Submeter o formulário
        $I->click('signup-button');

        // 4. Confirmar o resultado: não apareceu o erro de registo
        $I->dontSee('Não foi possível criar a conta');

        // 5. Aferir o estado final persistido na camada de dados (BD de testes)
        // o user foi criado
        $I->seeRecord(User::class, [
            'username' => 'passageiro_teste',
            'email' => 'passageiro_teste@skysync.pt',
            'status' => User::STATUS_ACTIVE,
        ]);

        // o passageiro foi criado e ligado a esse user
        $user = $I->grabRecord(User::class, ['username' => 'passageiro_teste']);
        $I->seeRecord(Passageiro::class, [
            'user_id' => $user->id,
            'nome' => 'Teste Passageiro',
            'tipo_documento' => 'passaporte',
            'numero_documento' => 'TESTE12345',
            'nacionalidade' => 'Portuguesa',
            'contacto' => '912345678',
        ]);
    }
}