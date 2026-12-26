<?php

namespace backend\modules\api\controllers;

use common\models\Voo;
use yii\rest\ActiveController;

// controller público (não pede token): só de leitura
// Fornece à app Android os aeroportos para as listas de Origem e Destino da pesquisa de voos

class AeroportoController extends ActiveController
{
    public $modelClass = 'common\models\Aeroporto';


    // Retira as actions automáticas do ActiveController:
    // - index: para ser usado o actionIndex() definido em baixo
    // - view, create, update e delete: para ninguém consultar ou alterar aeroportos através da API
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // GET .../api/aeroportos
    // Devolve os aeroportos que têm pelo menos um voo à venda, em duas listas: origens e destinos
    public function actionIndex()
    {
        // Um voo está à venda se ainda não partiu e se está agendado ou atrasado
        $dataAtual = date('Y-m-d H:i:s');
        $estadosVenda = [Voo::ESTADO_AGENDADO, Voo::ESTADO_ATRASADO];

        $aeroportomodel = new $this->modelClass;

        // as origens e os destinos vão em listas separadas para a aplicação Android
        // assim cada dropdown só mostra aeroportos que têm voos nesse sentido

        // Origens: aeroportos de onde parte pelo menos um voo à venda com a data atual
        $origens = $aeroportomodel::find()
            ->select(['id', 'nome', 'codigo_iata'])
            ->where(['id' => Voo::find()
                ->select('aeroporto_origem_id')
                ->where(['estado' => $estadosVenda])
                ->andWhere(['>', 'hora_partida_prevista', $dataAtual])])
            ->andWhere(['not', ['codigo_iata' => null]])  // ignora aeroportos sem código IATA
            ->orderBy('nome')
            ->all();

        // Destinos: aeroportos de onde chega pelo menos um voo à venda com a data atual
        $destinos = $aeroportomodel::find()
            ->select(['id', 'nome', 'codigo_iata'])
            ->where(['id' => Voo::find()
                ->select('aeroporto_destino_id')
                ->where(['estado' => $estadosVenda])
                ->andWhere(['>', 'hora_partida_prevista', $dataAtual])])
            ->andWhere(['not', ['codigo_iata' => null]])
            ->orderBy('nome')
            ->all();

        // a app lê as duas listas pelos nomes "origens" e "destinos"
        return [
            'origens' => $origens,
            'destinos' => $destinos,
        ];
    }
}