<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;
use yii\web\NotFoundHttpException;

class VooController extends ActiveController
{
    // Modelo associado a este controller (usado pelas ações REST padrão e pelas personalizadas)
    public $modelClass = 'common\models\Voo';


    public function actions()
    {
        $actions = parent::actions();
        unset($actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }


    //Ação RESTful que devolve as escalas de um voo.
     //Rota: GET /api/voos/{id}/escalas

    //relacao master/detail
    public function actionEscalas($id)
    {
        // Nome da classe do modelo (Voo), guardado em $modelClass
        $modelClass = $this->modelClass;

        // Procura o voo pela chave primária; devolve null se não existir
        $voo = $modelClass::findOne($id);

        // Se o voo não existir, lança uma exceção que o Yii converte numa resposta 404
        if ($voo === null) {
            throw new NotFoundHttpException("O voo com id $id não existe.");
        }

        // Devolve as escalas através da relação getEscalas() do modelo Voo;
        // o serializer converte os objetos Escala em JSON automaticamente
        return $voo->escalas;
    }


     //Ação RESTful para pesquisar voos por origem, destino e datas.
     //Rota: GET /api/voos/pesquisar?origem=1&destino=2&dataPartida=2026-12-20

     //Os parâmetros têm null por defeito para serem opcionais: os filtros não enviados no URL são ignorados pelo filterWhere.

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
            ->andFilterWhere(['DATE(hora_partida)' => $dataPartida])
            ->andFilterWhere(['DATE(hora_chegada)' => $dataChegada])
            ->orderBy(['hora_partida' => SORT_ASC])
            ->all();

        // Uma pesquisa sem resultados não é um erro: devolve 200 com []
        return $voos;

        /*
        Para pesquisar pelo nome ou código do aeroporto em vez do id,
        junta-se a tabela aeroporto duas vezes, com um alias diferente para cada relação:

        ->joinWith(['aeroportoOrigem ao', 'aeroportoDestino ad'])

        Funciona como um JOIN em SQL; depois filtra-se pelas colunas do aeroporto:

        CÓDIGO
        ->andFilterWhere(['like', 'ao.codigo', $origem])
        ->andFilterWhere(['like', 'ad.codigo', $destino])

        NOME
        ->andFilterWhere(['like', 'ao.nome', $origem])
        ->andFilterWhere(['like', 'ad.nome', $destino])

        (Com JOIN, as colunas do voo devem ser prefixadas: 'voo.hora_partida')
        */
    }
}