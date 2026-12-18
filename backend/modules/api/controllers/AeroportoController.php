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
        $aeroportomodel = new $this->modelClass;
        $recs = $aeroportomodel::find()                 // recs -> records
            ->select(['id', 'nome', 'codigo_iata'])
            ->where(['or',
                    ['id' => Voo::find()->select('aeroporto_origem_id')],
                    ['id' => Voo::find()->select('aeroporto_destino_id')],
                ])
            ->andwhere(['not', ['codigo_iata' => null]])
            ->orderBy('nome')
            ->all();
        return $recs;
    }
}