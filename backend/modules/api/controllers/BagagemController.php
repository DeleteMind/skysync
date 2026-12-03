<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;

class BagagemController extends ActiveController
{
    public $modelClass = 'common\models\Bagagem';

    public function actionIndex()
    {
        return $this->render('index');
    }

}
