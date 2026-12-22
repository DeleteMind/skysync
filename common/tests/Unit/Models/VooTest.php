<?php

namespace common\tests\Unit\Models;

use Codeception\Test\Unit;
use common\models\Aeroporto;
use common\models\Aviao;
use common\models\Voo;
use common\tests\Support\UnitTester;

final class VooTest extends Unit
{
    protected UnitTester $tester;

    // Verificação de restrições de campos obrigatórios
    public function testCamposObrigatorios(): void
    {
        $voo = new Voo();

        // sem preencher nada, a validação TEM de falhar
        $this->assertFalse($voo->validate());

        // confirmar que existem erros exatamente nos campos obrigatórios
        $this->assertTrue($voo->hasErrors('numero'));
        $this->assertTrue($voo->hasErrors('aviao_id'));
        $this->assertTrue($voo->hasErrors('aeroporto_origem_id'));
        $this->assertTrue($voo->hasErrors('aeroporto_destino_id'));
        $this->assertTrue($voo->hasErrors('hora_partida'));
        $this->assertTrue($voo->hasErrors('hora_chegada'));
        $this->assertTrue($voo->hasErrors('preco_base'));
    }

    // Verificação de regras de validação estrutural (formato, intervalos e tipos de dados)
    public function testValidacaoEstrutural(): void
    {
        $voo = new Voo();

        // o número do voo tem no máximo 10 caracteres
        $voo->numero = 'TP123456789';           // 11 caracteres - inválido
        $this->assertFalse($voo->validate(['numero']));
        $voo->numero = 'TP1234';                // 6 caracteres - válido
        $this->assertTrue($voo->validate(['numero']));

        // a porta de embarque tem no máximo 5 caracteres
        $voo->porta_embarque = 'A12345';        // 6 caracteres - inválido
        $this->assertFalse($voo->validate(['porta_embarque']));

        // o preço não pode ser negativo (min => 0)
        $voo->preco_base = -10;
        $this->assertFalse($voo->validate(['preco_base']));
        $voo->preco_base = 49.99;
        $this->assertTrue($voo->validate(['preco_base']));

        // o preço tem de ser um número
        $voo->preco_base = 'abc';
        $this->assertFalse($voo->validate(['preco_base']));

        // o avião tem de ser um número inteiro (id)
        $voo->aviao_id = 'um';
        $this->assertFalse($voo->validate(['aviao_id']));

        // o estado tem de ser um dos valores do ENUM
        $voo->estado = 'explodiu';                // não existe - inválido
        $this->assertFalse($voo->validate(['estado']));
        $voo->estado = Voo::ESTADO_AGENDADO;    // existe - válido
        $this->assertTrue($voo->validate(['estado']));

        // a chegada tem de ser depois da partida
        $voo->hora_partida = '2027-06-01 10:00:00';
        $voo->hora_chegada = '2027-06-01 09:00:00';             // antes da partida - inválido
        $voo->hora_partida_prevista = '2027-06-01 10:00:00';
        $voo->hora_chegada_prevista = '2027-06-01 11:00:00';
        $this->assertFalse($voo->validate(['hora_chegada']));
    }

    // Verificação de operações de persistência do Active Record e métodos de lógica interna
    public function testRegistoValido(): void
    {
        // usa um avião e dois aeroportos que já existem na BD de testes
        $aviao = Aviao::find()->one();
        $aeroportos = Aeroporto::find()->limit(2)->all();

        $voo = new Voo();
        $voo->numero = 'TS9999';
        $voo->aviao_id = $aviao->id;
        $voo->aeroporto_origem_id = $aeroportos[0]->id;
        $voo->aeroporto_destino_id = $aeroportos[1]->id;
        $voo->hora_partida = '2027-06-01 10:00:00';
        $voo->hora_chegada = '2027-06-01 12:00:00';
        $voo->hora_partida_prevista = '2027-06-01 10:00:00';
        $voo->hora_chegada_prevista = '2027-06-01 12:00:00';
        $voo->preco_base = 99.99;
        $voo->estado = Voo::ESTADO_AGENDADO;

        // valida e guarda na BD
        $this->assertTrue($voo->save());

        // vai buscar o registo à BD pelo id e confirma os dados
        $guardado = Voo::findOne($voo->id);
        $this->assertNotNull($guardado);
        $this->assertEquals('TS9999', $guardado->numero);
        $this->assertEquals($aviao->id, $guardado->aviao_id);
        $this->assertEquals(99.99, $guardado->preco_base);

        // um voo acabado de criar não tem escalas
        $this->assertEquals(0, $guardado->getEscalasCount());

        // sem bilhetes vendidos, os lugares livres são a capacidade do avião
        $this->assertEquals($aviao->capacidade, $guardado->verificarCapacidadeLugares());

        // agendado, no futuro e com lugares - está à venda
        $this->assertTrue($guardado->VooParaVenda());

        // se for cancelado, deixa de estar à venda
        $guardado->estado = Voo::ESTADO_CANCELADO;
        $this->assertFalse($guardado->VooParaVenda());
    }
}