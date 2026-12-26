<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

// controller público (não pede token) e só de leitura
// serve para mostrar os tipos de bagagem no ecrã de compra do bilhete
class TipoBagagemController extends ActiveController
{
    public $modelClass = 'common\models\TipoBagagem';

    // das actions automáticas só ficam as de leitura:

    // GET .../api/tipo-bagagems => lista de todos os tipos de bagagem
    // usado na aplicação android: getTiposBagagemAPI() no Singleton, chamado na CompraActivity

    // GET .../api/tipo-bagagems/{id} => dados de um tipo de bagagem
    // apenas para o projeto da uc de sis: a app já recebe todos os tipos na lista
    public function actions()
    {
        // vai buscar as actions que o ActiveController cria sozinho
        $actions = parent::actions();

        // tira as de criar, alterar e apagar, assim ninguém manipula nos tipos através da api
        unset($actions['create'], $actions['update'], $actions['delete']);

        return $actions;
    }
}