<?php

namespace backend\modules\api\controllers;

use common\models\Voo;
use yii\rest\ActiveController;

// Público (sem token) e só de leitura: listas Origem e Destino da Pesquisa
class AeroportoController extends ActiveController
{
    public $modelClass = 'common\models\Aeroporto';

    // desliga todas as automáticas (o index automático só dava 20 de cada vez)
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // GET .../api/aeroportos  → dropdowns Origem e Destino do ecrã Pesquisa
    public function actionIndex()
    {
        // para apresentar apenas o voo que ainda está a venda na app
        $voosDisponiveis = date('Y-m-d H:i:s');
        $estadosVenda = [Voo::ESTADO_AGENDADO, Voo::ESTADO_ATRASADO];

        $aeroportomodel = new $this->modelClass;

        // para filtrar os dois na app, assim aparece aeroportos com voos na origem e destino separados
        // ORIGENS: aeroportos de onde parte algum voo à venda
        $origens = $aeroportomodel::find()
            ->select(['id', 'nome', 'codigo_iata'])
            ->where(['id' => Voo::find()
                ->select('aeroporto_origem_id')
                ->where(['estado' => $estadosVenda])
                ->andWhere(['>', 'hora_partida_prevista', $voosDisponiveis])])
            ->andWhere(['not', ['codigo_iata' => null]])
            ->orderBy('nome')
            ->all();

        // DESTINOS: aeroportos onde chega algum voo à venda
        $destinos = $aeroportomodel::find()
            ->select(['id', 'nome', 'codigo_iata'])
            ->where(['id' => Voo::find()
                ->select('aeroporto_destino_id')
                ->where(['estado' => $estadosVenda])
                ->andWhere(['>', 'hora_partida_prevista', $voosDisponiveis])])
            ->andWhere(['not', ['codigo_iata' => null]])
            ->orderBy('nome')
            ->all();

        return [
            'origens' => $origens,
            'destinos' => $destinos,
        ];
    }
}