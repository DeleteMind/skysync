<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

// controller público (não pede token): os voos são informação pública
class VooController extends ActiveController
{
    public $modelClass = 'common\models\Voo';

    // das actions automáticas só ficam as de leitura:
    // GET .../api/voos => lista de voos
    // GET .../api/voos/{id} => dados de um voo
    // apenas para o projeto da uc de sis: a app usa o voos/pesquisar
    public function actions()
    {
        $actions = parent::actions();
        // tira as de criar, alterar e apagar, assim ninguém mexe nos voos pela api
        unset($actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }


    // GET .../api/voos/pesquisar?origem=1&destino=2&dataPartida=2026-12-20
    // os 3 parâmetros são opcionais: sem nenhum devolve todos os voos à venda
    // usado na aplicação android: pesquisarVoosAPI() no Singleton, chamado no PesquisaVooFragment e no PartidasChegadasFragment
    public function actionPesquisar($origem = null, $destino = null, $dataPartida = null)
    {
        $voomodel = new $this->modelClass;
        $voos = $voomodel::find()
            // o filterWhere ignora os filtros que vêm a null, por isso os parâmetros podem faltar
            ->filterWhere(['aeroporto_origem_id' => $origem, 'aeroporto_destino_id' => $destino])
            // DATE() fica só com o dia da hora de partida, para comparar com a data escolhida
            ->andFilterWhere(['DATE(hora_partida_prevista)' => $dataPartida])
            // só voos à venda: agendados ou atrasados e que ainda não partiram
            ->andWhere(['estado' => [$voomodel::ESTADO_AGENDADO, $voomodel::ESTADO_ATRASADO]])
            ->andWhere(['>', 'hora_partida_prevista', date('Y-m-d H:i:s')])
            ->orderBy('hora_partida_prevista')
            ->all();

        $resultado = [];
        foreach ($voos as $voo) {
            // escalas do voo por ordem (1ª, 2ª...); um voo direto fica com a lista vazia
            $escalas = [];
            foreach ($voo->getEscalas()->orderBy('ordem')->all() as $escala) {
                $escalas[] = [
                    'id' => $escala->id,
                    'ordem' => $escala->ordem,
                    'aeroporto' => $escala->aeroporto->codigo_iata,
                    'hora_chegada' => $escala->hora_chegada,
                    'hora_partida' => $escala->hora_partida,
                ];
            }

            // os nomes das chaves têm de ser iguais aos que o parserJsonVoos() lê
            $resultado[] = [
                'id' => $voo->id,
                'numero' => $voo->numero,
                'companhia' => $voo->aviao->companhiaAerea->nome,
                'aviao' => $voo->aviao->modelo,
                'origem' => $voo->aeroportoOrigem->codigo_iata,
                'origem_nome' => $voo->aeroportoOrigem->nome,
                'destino' => $voo->aeroportoDestino->codigo_iata,
                'destino_nome' => $voo->aeroportoDestino->nome,
                'escalas' => $escalas,
                'hora_partida_prevista' => $voo->hora_partida_prevista,
                'hora_chegada_prevista' => $voo->hora_chegada_prevista,
                'porta' => $voo->porta_embarque,
                'preco_base' => $voo->preco_base,
                'estado' => $voo->estado,
            ];
        }
        return $resultado;
    }

    // SÓ API --------------------------------

    // GET .../api/voos/{id}/escalas
    // master/detail: devolve as escalas de um voo
    // apenas para o projeto da uc de sis: na app as escalas já vêm dentro do voos/pesquisar
    public function actionEscalas($id)
    {
        $voomodel = new $this->modelClass;
        $ret = $voomodel::findOne($id);
        if (!$ret) {
            throw new \yii\web\NotFoundHttpException("O voo com id $id não existe.");
        }

        // em vez do aeroporto_id, envia o nome e o código do aeroporto da escala
        $escalas = [];
        foreach ($ret->escalas as $escala) {
            $escalas[] = [
                'ordem' => $escala->ordem,
                'aeroporto' => $escala->aeroporto->nome,
                'codigo' => $escala->aeroporto->codigo_iata,
                'hora_chegada' => $escala->hora_chegada,
                'hora_partida' => $escala->hora_partida,
            ];
        }
        return $escalas;
    }


    // GET .../api/voos/partidas
    // devolve os voos que partem hoje (de todos os aeroportos)
    // apenas para o projeto da uc de sis: na app o ecrã partidas e chegadas usa o voos/pesquisar
    public function actionPartidas()
    {
        $voomodel = new $this->modelClass;
        $voos = $voomodel::find()
            ->where(['DATE(hora_partida_prevista)' => date('Y-m-d')])   // só hoje
            ->orderBy('hora_partida_prevista')
            ->all();

        $resultado = [];
        foreach ($voos as $voo) {
            $resultado[] = [
                'hora' => date('H:i', strtotime($voo->hora_partida_prevista)),   // ex: 09:55
                'origem' => $voo->aeroportoOrigem->nome,                          // ex: lisboa
                'destino' => $voo->aeroportoDestino->nome,                        // ex: porto
                'numero' => $voo->numero,                                         // ex: TP1944
                'porta' => $voo->porta_embarque,                                  // ex: A04
                'estado' => $voo->estado,                                         // ex: embarque
            ];
        }
        return $resultado;
    }


    // GET .../api/voos/chegadas
    // devolve os voos que chegam hoje (a todos os aeroportos)
    // apenas para o projeto da uc de sis: na app o ecrã partidas e chegadas usa o voos/pesquisar
    public function actionChegadas()
    {
        $voomodel = new $this->modelClass;
        $voos = $voomodel::find()
            ->where(['DATE(hora_chegada_prevista)' => date('Y-m-d')])   // só hoje
            ->orderBy('hora_chegada_prevista')
            ->all();

        // igual às partidas, mas com a hora de chegada
        $resultado = [];
        foreach ($voos as $voo) {
            $resultado[] = [
                'hora' => date('H:i', strtotime($voo->hora_chegada_prevista)),
                'origem' => $voo->aeroportoOrigem->nome,
                'destino' => $voo->aeroportoDestino->nome,
                'numero' => $voo->numero,
                'porta' => $voo->porta_embarque,
                'estado' => $voo->estado,
            ];
        }
        return $resultado;
    }

}