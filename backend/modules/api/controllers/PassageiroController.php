<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

class PassageiroController extends ActiveController
{
    public $modelClass = 'common\models\Passageiro';

    public function actionIndex()
    {
        return $this->render('index');
    }

}
