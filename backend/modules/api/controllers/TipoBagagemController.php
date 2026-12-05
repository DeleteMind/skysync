<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

class TipoBagagemController extends ActiveController
{
    public $modelClass = 'common\models\TipoBagagem';

    public function actions()
    {
        // vai buscar a lista de acoes automaticas
        $actions = parent::actions();

        //desativa as opcoes/acoes
        unset($actions['create'], $actions['update'], $actions['delete']);

        return $actions;
    }

}
