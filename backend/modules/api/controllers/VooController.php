<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;
use yii\web\NotFoundHttpException;

class VooController extends ActiveController
{
    // Modelo associado a este controller (usado pelas ações REST padrão e pelas personalizadas)
    public $modelClass = 'common\models\Voo';

    // Este controller é público (sem behaviors de autenticação): os voos são informação pública


    // Das ações automáticas, só ficam o "index" (GET api/voos) e a "view" (GET api/voos/{id})
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['view'],$actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // GET api/voos/{id}
    // Master do master/detail (as escalas vêm em GET api/voos/{id}/escalas)
    // Na app: cartão de cima do ecrã Detalhe do voo
    public function actionView($id)
    {
        $modelClass = $this->modelClass;

        $voo = $modelClass::findOne($id);
        if ($voo === null) {
            throw new NotFoundHttpException("O voo com id $id não existe.");
        }

        return [
            'id' => $voo->id,
            'numero' => $voo->numero,                                  // ex.: IB3101
            'companhia' => $voo->aviao->companhiaAerea->nome,          // ex.: Iberia
            'aviao' => $voo->aviao->modelo,                            // ex.: Airbus A320
            'estado' => $voo->estado,
            'porta' => $voo->porta_embarque,
            'preco_base' => $voo->preco_base,
            'origem' => [
                'nome' => $voo->aeroportoOrigem->nome,                 // ex.: Lisboa
                'codigo' => $voo->aeroportoOrigem->codigo_iata,        // ex.: LIS
                'hora_partida' => $voo->hora_partida_prevista,
            ],
            'destino' => [
                'nome' => $voo->aeroportoDestino->nome,
                'codigo' => $voo->aeroportoDestino->codigo_iata,
                'hora_chegada' => $voo->hora_chegada_prevista,
            ],
        ];
    }

    // GET api/voos/{id}/escalas
    // Na app: escalas no detalhe do voo (relação master/detail)
    public function actionEscalas($id)
    {
        $modelClass = $this->modelClass;

        // master: o voo, procurado pela chave primária (null se não existir)
        $voo = $modelClass::findOne($id);

        // Se o voo não existir, o Yii responde 404
        if ($voo === null) {
            throw new NotFoundHttpException("O voo com id $id não existe.");
        }

        // detalhes: as escalas do voo, já por ordem (relação getEscalas do Voo)
        $escalas = [];
        foreach ($voo->escalas as $escala) {
            $escalas[] = [
                'ordem' => $escala->ordem,
                'aeroporto' => $escala->aeroporto->nome,         // ex.: Madrid
                'codigo' => $escala->aeroporto->codigo_iata,     // ex.: MAD
                'hora_chegada' => $escala->hora_chegada,
                'hora_partida' => $escala->hora_partida,
            ];
        }

        // devolve as escalas (detalhes), cada uma com o nome e o código do aeroporto
        return $escalas;
    }

    // GET api/voos/pesquisar?origem=1&destino=2&dataPartida=2026-12-20
    // Na app: ecrã de Pesquisa
    // Os parâmetros têm null por defeito para serem opcionais: os filtros não enviados são ignorados pelo filterWhere.
    public function actionPesquisar($origem = null, $destino = null, $dataPartida = null, $dataChegada = null)
    {
        $modelClass = $this->modelClass;

        $voos = $modelClass::find()
            // Formato 'coluna' => valor; os valores null são ignorados
            ->filterWhere([
                'aeroporto_origem_id'  => $origem,
                'aeroporto_destino_id' => $destino,
            ])
            // As colunas são DATETIME, por isso compara-se apenas a parte da data
            ->andFilterWhere(['DATE(hora_partida_prevista)' => $dataPartida])
            ->andFilterWhere(['DATE(hora_chegada_prevista)' => $dataChegada])

            // Só voos que se podem comprar: agendados ou atrasados e que ainda não partiram
            ->andWhere(['estado' => [$modelClass::ESTADO_AGENDADO, $modelClass::ESTADO_ATRASADO]])
            ->andWhere(['>', 'hora_partida_prevista', date('Y-m-d H:i:s')])

            ->orderBy(['hora_partida_prevista' => SORT_ASC])
            ->all();

        // Devolve só os campos que a app precisa, com os códigos dos aeroportos em vez dos ids
        $resultado = [];
        foreach ($voos as $voo) {
            // códigos dos aeroportos das escalas, por ordem (ex.: ["MAD"]); [] = voo direto
            $escalas = [];
            foreach ($voo->escalas as $escala) {
                $escalas[] = $escala->aeroporto->codigo_iata;
            }

            $resultado[] = [
                'id' => $voo->id,
                'numero' => $voo->numero,
                'origem' => $voo->aeroportoOrigem->codigo_iata,     // ex.: LIS
                'destino' => $voo->aeroportoDestino->codigo_iata,   // ex.: FCO
                'escalas' => $escalas,                              // ex.: ["MAD"] ou []
                'hora_partida_prevista' => $voo->hora_partida_prevista,
                'hora_chegada_prevista' => $voo->hora_chegada_prevista,
                'preco_base' => $voo->preco_base,
                'estado' => $voo->estado,
            ];
        }

        // Uma pesquisa sem resultados não é um erro: devolve 200 com []
        return $resultado;
    }


    // GET api/voos/partidas/{aeroporto}
    // Na app: separador "Partidas" do painel (voos de hoje que SAEM deste aeroporto)
    public function actionPartidas($aeroporto)
    {
        $modelClass = $this->modelClass;

        $voos = $modelClass::find()
            ->where(['aeroporto_origem_id' => $aeroporto])
            ->andWhere(['DATE(hora_partida_prevista)' => date('Y-m-d')])   // só hoje
            ->orderBy(['hora_partida_prevista' => SORT_ASC])
            ->all();

        $resultado = [];
        foreach ($voos as $voo) {
            $resultado[] = [
                'hora' => date('H:i', strtotime($voo->hora_partida_prevista)),   // ex.: 09:55
                'aeroporto' => $voo->aeroportoDestino->nome,                      // para onde vai
                'numero' => $voo->numero,
                'porta' => $voo->porta_embarque,
                'estado' => $voo->estado,
            ];
        }
        return $resultado;
    }


    // GET api/voos/chegadas/{aeroporto}
    // Na app: separador "Chegadas" do painel (voos de hoje que CHEGAM a este aeroporto)
    public function actionChegadas($aeroporto)
    {
        $modelClass = $this->modelClass;

        $voos = $modelClass::find()
            ->where(['aeroporto_destino_id' => $aeroporto])
            ->andWhere(['DATE(hora_chegada_prevista)' => date('Y-m-d')])   // só hoje
            ->orderBy(['hora_chegada_prevista' => SORT_ASC])
            ->all();

        $resultado = [];
        foreach ($voos as $voo) {
            $resultado[] = [
                'hora' => date('H:i', strtotime($voo->hora_chegada_prevista)),
                'aeroporto' => $voo->aeroportoOrigem->nome,                       // de onde vem
                'numero' => $voo->numero,
                'porta' => $voo->porta_embarque,
                'estado' => $voo->estado,
            ];
        }
        return $resultado;
    }
}