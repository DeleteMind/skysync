<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

// Público (sem token) e só de leitura: tipos de bagagem do ecrã de compra
class TipoBagagemController extends ActiveController
{
    public $modelClass = 'common\models\TipoBagagem';

    // das ações automáticas ficam:
    // GET .../api/tipo-bagagems       → lista dos tipos de bagagem
    // GET .../api/tipo-bagagems/{id}  → um tipo de bagagem
    public function actions()
    {
        // vai buscar a lista de ações automáticas
        $actions = parent::actions();

        // desativa as ações de criar, alterar e apagar
        unset($actions['create'], $actions['update'], $actions['delete']);

        return $actions;
    }
}