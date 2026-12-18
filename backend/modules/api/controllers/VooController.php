<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

// Público (sem token): os voos são informação pública
class VooController extends ActiveController
{
    public $modelClass = 'common\models\Voo';

    // das ações automáticas ficam:
    // GET .../api/voos       → lista de voos
    // GET .../api/voos/{id}  → detalhe de um voo
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }


    // GET .../api/voos/{id}/escalas  → master/detail: o voo e as suas escalas
    public function actionEscalas($id)
    {
        $voomodel = new $this->modelClass;
        $ret = $voomodel::findOne($id);
        if (!$ret) {
            throw new \yii\web\NotFoundHttpException("O voo com id $id não existe.");
        }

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


    // GET .../api/voos/pesquisar?origem=1&destino=2&dataPartida=2026-12-20  -> ecrã Pesquisa
    // (os 3 parâmetros são opcionais; os mesmos dados passam para o Detalhe do voo pelo Intent)
    public function actionPesquisar($origem = null, $destino = null, $dataPartida = null)
    {
        $voomodel = new $this->modelClass;
        $voos = $voomodel::find()
            ->filterWhere(['aeroporto_origem_id' => $origem, 'aeroporto_destino_id' => $destino])
            ->andFilterWhere(['DATE(hora_partida_prevista)' => $dataPartida])
            // só voos à venda: agendados ou atrasados e que ainda não partiram
            ->andWhere(['estado' => [$voomodel::ESTADO_AGENDADO, $voomodel::ESTADO_ATRASADO]])
            ->andWhere(['>', 'hora_partida_prevista', date('Y-m-d H:i:s')])
            ->orderBy('hora_partida_prevista')
            ->all();

        $resultado = [];
        foreach ($voos as $voo) {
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


    // GET .../api/voos/partidas  → separador "Partidas": voos que partem hoje (todos os aeroportos)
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
                'hora' => date('H:i', strtotime($voo->hora_partida_prevista)),   // ex.: 09:55
                'origem' => $voo->aeroportoOrigem->nome,                          // ex.: Lisboa
                'destino' => $voo->aeroportoDestino->nome,                        // ex.: Porto
                'numero' => $voo->numero,                                         // ex.: TP1944
                'porta' => $voo->porta_embarque,                                  // ex.: A04
                'estado' => $voo->estado,                                         // ex.: embarque
            ];
        }
        return $resultado;
    }


    // GET .../api/voos/chegadas  → separador "Chegadas": voos que chegam hoje (todos os aeroportos)
    public function actionChegadas()
    {
        $voomodel = new $this->modelClass;
        $voos = $voomodel::find()
            ->where(['DATE(hora_chegada_prevista)' => date('Y-m-d')])   // só hoje
            ->orderBy('hora_chegada_prevista')
            ->all();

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