<?php
namespace console\controllers;

use Yii;
use yii\console\Controller;
use common\rbac\DonoBilheteRule;

class RbacController extends Controller
{
    public function actionInit()
    {
        $auth = Yii::$app->authManager;

        $auth->removeAll(); // apaga tudo, incluindo as atribuições de roles dos utilizadores

        // REGRA: Recebe o bilhete como parâmetro e verifica se o passageiro_id do bilhete é igual ao user_id logado
        $regraDono = new DonoBilheteRule();
        $auth->add($regraDono);


        //PERMISSÕES — PASSAGEIRO (Front-Office)


        //CRUD - Dados pessoais
        $verDadosPassageiro = $auth->createPermission('verDadosPassageiro');
        $verDadosPassageiro->description = 'Ver os dados pessoais';
        $auth->add($verDadosPassageiro);

        $adicionarDadosPassageiro = $auth->createPermission('adicionarDadosPassageiro');
        $adicionarDadosPassageiro->description = 'Adicionar os dados pessoais';
        $auth->add($adicionarDadosPassageiro);

        $editarDadosPassageiro = $auth->createPermission('editarDadosPassageiro');
        $editarDadosPassageiro->description = 'Editar os dados pessoais';
        $auth->add($editarDadosPassageiro);

        $apagarDadosPassageiro = $auth->createPermission('apagarDadosPassageiro');
        $apagarDadosPassageiro->description = 'Apagar os dados pessoais';
        $auth->add($apagarDadosPassageiro);


        //Bilhete próprio (com regra de dono)
        $comprarBilhete = $auth->createPermission('comprarBilhete');
        $comprarBilhete->description = 'Comprar e pagar bilhetes para si e para acompanhantes';
        $auth->add($comprarBilhete);

        $verBilheteProprio = $auth->createPermission('verBilhetesProprio');
        $verBilheteProprio->description = 'Consultar os seus bilhetes e o histórico de viagens';
        $verBilheteProprio->ruleName = $regraDono->name;
        $auth->add($verBilheteProprio);

        $editarBilheteProprio = $auth->createPermission('editarBilhetesProprio');
        $editarBilheteProprio->description = 'Editar a informação dos seus bilhetes';
        $editarBilheteProprio->ruleName = $regraDono->name;
        $auth->add($editarBilheteProprio);

        $apagarBilheteProprio = $auth->createPermission('apagarBilheteProprio');
        $apagarBilheteProprio->description = 'Apagar um bilhete proprio de um voo que ainda não partiu';
        $apagarBilheteProprio->ruleName = $regraDono->name;
        $auth->add($apagarBilheteProprio);  //  aqui guarda na BD

        $exportarBilheteProprio = $auth->createPermission('exportarBilheteProprio');
        $exportarBilheteProprio->description = 'Exportar o bilhete';
        $exportarBilheteProprio->ruleName = $regraDono->name;
        $auth->add($exportarBilheteProprio);


        //CRUD - Bagagem própria (com regra de dono)
        $verBagagemPropria = $auth->createPermission('verBagagemPropria');
        $verBagagemPropria->description = 'Ver bagagem dos seus bilhetes';
        $verBagagemPropria->ruleName = $regraDono->name;
        $auth->add($verBagagemPropria);

        $adicionarBagagemPropria = $auth->createPermission('adicionarBagagemPropria');
        $adicionarBagagemPropria->description = 'Adicionar bagagem dos seus bilhetes';
        $adicionarBagagemPropria->ruleName = $regraDono->name;
        $auth->add($adicionarBagagemPropria);

        $editarBagagemPropria = $auth->createPermission('editarBagagemPropria');
        $editarBagagemPropria->description = 'Editar bagagem dos seus bilhetes';
        $editarBagagemPropria->ruleName = $regraDono->name;
        $auth->add($editarBagagemPropria);

        $apagarBagagemPropria = $auth->createPermission('apagarBagagemPropria');
        $apagarBagagemPropria->description = 'Apagar bagagem dos seus bilhetes';
        $apagarBagagemPropria->ruleName = $regraDono->name;
        $auth->add($apagarBagagemPropria);


        //Check-in
        // O check-in SEM conta não usa RBAC: valida nº do bilhete + nº do documento.
        $fazerCheckInProprio = $auth->createPermission('fazerCheckInProprio');
        $fazerCheckInProprio->description = 'Fazer check-in com sessão iniciada';
        $fazerCheckInProprio->ruleName = $regraDono->name;
        $auth->add($fazerCheckInProprio);


        //PERMISSÕES — GESTOR OPERACIONAL (Back-Office)

        //Acesso ao back-office
        $acederBackend = $auth->createPermission('acederBackend');
        $acederBackend->description = 'Autenticar-se no back-office';
        $auth->add($acederBackend);


        //CRUD - Bilhetes (qualquer bilhete)
        $verBilhetes = $auth->createPermission('verBilhetes');
        $verBilhetes->description = 'Ver bilhetes vendidos e passageiros com check-in de um voo';
        $auth->add($verBilhetes);

        $editarBilhetes = $auth->createPermission('editarBilhetes');
        $editarBilhetes->description = 'Editar qualquer bilhete';
        $auth->add($editarBilhetes);

        $apagarBilhetes = $auth->createPermission('apagarBilhetes');
        $apagarBilhetes->description = 'Apagar qualquer bilhete';
        $auth->add($apagarBilhetes);


        //CRUD - Bagagem (qualquer bagagem)-
        $verBagagem = $auth->createPermission('verBagagem');
        $verBagagem ->description = 'Ver bagagem de qualquer bilhete';
        $auth->add($verBagagem );

        $adicionarBagagem= $auth->createPermission('adicionarBagagem');
        $adicionarBagagem->description = 'Adicionar bagagem a qualquer bilhete';
        $auth->add($adicionarBagagem);

        $editarBagagem = $auth->createPermission('editarBagagem');
        $editarBagagem->description = 'Editar bagagem de qualquer bilhete';
        $auth->add($editarBagagem);

        $apagarBagagem = $auth->createPermission('apagarBagagem');
        $apagarBagagem->description = 'Apagar bagagem de qualquer bilhete';
        $auth->add($apagarBagagem);


        //CRUD - Aeroportos
        $verAeroportos = $auth->createPermission('verAeroportos');
        $verAeroportos->description = 'Ver aeroportos gerados pela API externa';
        $auth->add($verAeroportos);


        // CRUD - Aviões
        $verAvioes = $auth->createPermission('verAvioes');
        $verAvioes->description = 'Ver o estado de aviões';
        $auth->add($verAvioes);

        $adicionarAvioes = $auth->createPermission('adicionarAvioes');
        $adicionarAvioes->description = 'Adicionar o estado de aviões';
        $auth->add($adicionarAvioes);

        $editarAvioes = $auth->createPermission('editarAvioes');
        $editarAvioes->description = 'Editar estado de aviões';
        $auth->add($editarAvioes);

        $apagarAvioes = $auth->createPermission('apagarAvioes');
        $apagarAvioes->description = 'Apagar o estado de aviões';
        $auth->add($apagarAvioes);

        //CRUD - Voos

        $verVoos = $auth->createPermission('verVoos');
        $verVoos->description = 'Ver voos';
        $auth->add($verVoos);

        $adicionarVoos = $auth->createPermission('adicionarVoos');
        $adicionarVoos->description = 'Adicionar voos';
        $auth->add($adicionarVoos);

        $editarVoos = $auth->createPermission('editarVoos');
        $editarVoos->description = 'Editar voos';
        $auth->add($editarVoos);

        $apagarVoos = $auth->createPermission('apagarVoos');
        $apagarVoos->description = 'Apagar voos';
        $auth->add($apagarVoos);

        //CRUD - Escalas

        $verEscalas = $auth->createPermission('verEscalas');
        $verEscalas->description = 'Ver escalas de um voo';
        $auth->add($verEscalas);

        $adicionarEscalas = $auth->createPermission('adicionarEscalas');
        $adicionarEscalas->description = 'Adicionar escalas de um voo';
        $auth->add($adicionarEscalas);

        $editarEscalas = $auth->createPermission('editarEscalas');
        $editarEscalas->description = 'Editar escalas de um voo';
        $auth->add($editarEscalas);

        $apagarEscalas = $auth->createPermission('apagarEscalas');
        $apagarEscalas->description = 'Apagar escalas de um voo';
        $auth->add($apagarEscalas);


        //Estatísticas
        $verEstatisticas = $auth->createPermission('verEstatisticas');
        $verEstatisticas->description = 'Ver o painel de estatísticas';
        $auth->add($verEstatisticas);


        // PERMISSÕES — ADMINISTRADOR (Back-Office)

        //CRUD - Utilizadores
        $adicionarUtilizadores = $auth->createPermission('adicionarUtilizadores');
        $adicionarUtilizadores->description = 'Adicionar conta de utilizador';
        $auth->add($adicionarUtilizadores);

        $verUtilizadores = $auth->createPermission('verUtilizadores');
        $verUtilizadores->description = 'Ver contas de utilizadores';
        $auth->add($verUtilizadores);

        $editarUtilizadores = $auth->createPermission('editarUtilizadores');
        $editarUtilizadores->description = 'Editar conta de utilizador';
        $auth->add($editarUtilizadores);

        $apagarUtilizadores = $auth->createPermission('apagarUtilizadores');
        $apagarUtilizadores->description = 'Apagar conta de utilizador';
        $auth->add($apagarUtilizadores);


        //CRUD - Atribuição de perfis (auth-assignment)
        $adicionarPerfis = $auth->createPermission('adicionarPerfis');
        $adicionarPerfis->description = 'Adicionar o perfil de um utilizador';
        $auth->add($adicionarPerfis);

        $verPerfis = $auth->createPermission('verPerfis');
        $verPerfis->description = 'Ver o perfil de um utilizador';
        $auth->add($verPerfis);

        $editarPerfis = $auth->createPermission('editarPerfis');
        $editarPerfis->description = 'Editar o perfil de um utilizador';
        $auth->add($editarPerfis);

        $apagarPerfis = $auth->createPermission('apagarPerfis');
        $apagarPerfis->description = 'Apagar o perfil de um utilizador';
        $auth->add($apagarPerfis);


        //CRUD - Companhias aéreas
        $adicionarCompanhias = $auth->createPermission('adicionarCompanhias');
        $adicionarCompanhias->description = 'Adicionar companhia aéreas';
        $auth->add($adicionarCompanhias);

        $verCompanhias = $auth->createPermission('verCompanhias');
        $verCompanhias->description = 'Ver companhia aéreas';
        $auth->add($verCompanhias);

        $editarCompanhias = $auth->createPermission('editarCompanhias');
        $editarCompanhias->description = 'Editar companhia aéreas';
        $auth->add($editarCompanhias);

        $apagarCompanhias = $auth->createPermission('apagarCompanhias');
        $apagarCompanhias->description = 'Apagar companhia aéreas';
        $auth->add($apagarCompanhias);


        //CRUD - Tipos de bagagem
        $adicionarTiposBagagem = $auth->createPermission('adicionarTiposBagagem');
        $adicionarTiposBagagem->description = 'Adicionar tipo de bagagem';
        $auth->add($adicionarTiposBagagem);

        $verTiposBagagem = $auth->createPermission('verTiposBagagem');
        $verTiposBagagem->description = 'Ver tipo de bagagem';
        $auth->add($verTiposBagagem);

        $editarTiposBagagem = $auth->createPermission('editarTiposBagagem');
        $editarTiposBagagem->description = 'Editar tipo de bagagem';
        $auth->add($editarTiposBagagem);

        $apagarTiposBagagem = $auth->createPermission('apagarTiposBagagem');
        $apagarTiposBagagem->description = 'Apagar tipo de bagagem';
        $auth->add($apagarTiposBagagem);


        // Monitorização (desativado)
        /*
        $monitorizarSistema = $auth->createPermission('monitorizarSistema');
        $monitorizarSistema->description = 'Monitorizar a disponibilidade da API e o estado da base de dados';
        $auth->add($monitorizarSistema);
        */



        //HIERARQUIA DE PERMISSÕES (próprio → geral)
        // A permissão "própria" (com regra) é filha da geral:
        // quem tem a geral pode tudo; quem só tem a própria passa pela regra.

        $auth->addChild($verBilheteProprio, $verBilhetes);
        $auth->addChild($editarBilheteProprio, $editarBilhetes);
        $auth->addChild($apagarBilheteProprio, $apagarBilhetes);
        $auth->addChild($verBagagemPropria, $verBagagem);
        $auth->addChild($adicionarBagagemPropria, $adicionarBagagem);
        $auth->addChild($editarBagagemPropria, $editarBagagem);
        $auth->addChild($apagarBagagemPropria, $apagarBagagem);


        //ROLES


        //Passageiro (Front-Office)
        $passageiro = $auth->createRole('passageiro');
        $passageiro->description = 'Passageiro';
        $auth->add($passageiro);

        // Dados pessoais
        $auth->addChild($passageiro, $verDadosPassageiro);
        $auth->addChild($passageiro, $adicionarDadosPassageiro);
        $auth->addChild($passageiro, $editarDadosPassageiro);
        $auth->addChild($passageiro, $apagarDadosPassageiro);

        // Bilhetes
        $auth->addChild($passageiro, $comprarBilhete);
        $auth->addChild($passageiro, $apagarBilheteProprio);
        $auth->addChild($passageiro, $verBilheteProprio);
        $auth->addChild($passageiro, $editarBilheteProprio); // NOVO
        $auth->addChild($passageiro, $exportarBilheteProprio);

        // Bagagem
        $auth->addChild($passageiro, $verBagagemPropria);
        $auth->addChild($passageiro, $adicionarBagagemPropria);
        $auth->addChild($passageiro, $editarBagagemPropria);
        $auth->addChild($passageiro, $apagarBagagemPropria);

        // Check-in
        $auth->addChild($passageiro, $fazerCheckInProprio);

        //Gestor Operacional (Back-Office)
        $gestor = $auth->createRole('gestor');
        $gestor->description = 'Gestor Operacional';
        $auth->add($gestor);

        // Acesso
        $auth->addChild($gestor, $acederBackend);

        // Bagagem
        $auth->addChild($gestor, $verBagagem);
        $auth->addChild($gestor, $adicionarBagagem);
        $auth->addChild($gestor, $editarBagagem);
        $auth->addChild($gestor, $apagarBagagem);

        // Aeroportos
        $auth->addChild($gestor, $verAeroportos);

        // Aviões
        $auth->addChild($gestor, $verAvioes);
        $auth->addChild($gestor, $adicionarAvioes);
        $auth->addChild($gestor, $editarAvioes);
        $auth->addChild($gestor, $apagarAvioes);

        // Voos
        $auth->addChild($gestor, $adicionarVoos);
        $auth->addChild($gestor, $verVoos);
        $auth->addChild($gestor, $editarVoos);
        $auth->addChild($gestor, $apagarVoos);

        // Escalas
        $auth->addChild($gestor, $adicionarEscalas);
        $auth->addChild($gestor, $verEscalas);
        $auth->addChild($gestor, $editarEscalas);
        $auth->addChild($gestor, $apagarEscalas);

        // Bilhetes
        $auth->addChild($gestor, $verBilhetes);
        $auth->addChild($gestor, $editarBilhetes);
        $auth->addChild($gestor, $apagarBilhetes);

        // Estatísticas
        $auth->addChild($gestor, $verEstatisticas);


        // Administrador (Back-Office): tudo o que o gestor faz + as permissões do admin

        $admin = $auth->createRole('admin');
        $admin->description = 'Administrador de sistema';
        $auth->add($admin);

        // Utilizadores
        $auth->addChild($admin, $adicionarUtilizadores);
        $auth->addChild($admin, $verUtilizadores);
        $auth->addChild($admin, $editarUtilizadores);
        $auth->addChild($admin, $apagarUtilizadores);

        // Perfis
        $auth->addChild($admin, $adicionarPerfis);
        $auth->addChild($admin, $verPerfis);
        $auth->addChild($admin, $editarPerfis);
        $auth->addChild($admin, $apagarPerfis);

        // Companhias
        $auth->addChild($admin, $adicionarCompanhias);
        $auth->addChild($admin, $verCompanhias);
        $auth->addChild($admin, $apagarCompanhias);
        $auth->addChild($admin, $editarCompanhias);

        // Tipos de bagagem
        $auth->addChild($admin, $adicionarTiposBagagem);
        $auth->addChild($admin, $verTiposBagagem);
        $auth->addChild($admin, $editarTiposBagagem);
        $auth->addChild($admin, $apagarTiposBagagem);

        // Herança
        $auth->addChild($admin, $gestor); // herda todas as permissões do gestor

        //Atribuição de Perfis: o user com ID 1 irá ser admin e o ID 2 irá ser o gestor
        $auth->assign($admin, 1);
        $auth->assign($gestor, 2);
    }
}