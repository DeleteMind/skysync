<?php

namespace backend\modules\api\controllers;

class BagagemController extends \yii\web\Controller
{

    public $modelClass = 'common\models\Bagagem';

    // user autenticado (guardado na função authCustom)
    public $user = null;

    
    public function actionIndex()
    {
        return $this->render('index');
    }

}
