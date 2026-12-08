<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

// Público e só de leitura: serve para escolher a origem e o destino na Pesquisa
class AeroportoController extends ActiveController
{
    public $modelClass = 'common\models\Aeroporto';

    // desliga todas as ações automáticas; a lista é a nossa actionIndex
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }

    // GET api/aeroportos
    // Na app: listas "Origem" e "Destino" do ecrã Pesquisa
    public function actionIndex()
    {
        $modelClass = $this->modelClass;

        // só aeroportos com código IATA, por nome (como no _form das escalas)
        $aeroportos = $modelClass::find()
            ->where(['not', ['codigo_iata' => null]])
            ->orderBy('nome')
            ->all();

        $resultado = [];
        foreach ($aeroportos as $aeroporto) {
            $resultado[] = [
                'id' => $aeroporto->id,                  // é este que vai para a pesquisa (?origem=...)
                'nome' => $aeroporto->nome,              // ex.: Lisboa
                'codigo' => $aeroporto->codigo_iata,     // ex.: LIS
            ];
        }
        return $resultado;
    }
}