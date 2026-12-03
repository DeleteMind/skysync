<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

class TipoBagagemController extends ActiveController
{
    public $modelClass = 'common\models\TipoBagagem';

    public function actionIndex()
    {
        return $this->render('index');
    }

}
