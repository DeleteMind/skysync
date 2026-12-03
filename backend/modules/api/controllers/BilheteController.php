<?php

namespace backend\modules\api\controllers;

use yii\rest\ActiveController;
use yii\web\Controller;

class BilheteController extends ActiveController
{
    //Ligação do modelo Bilhete
    public $modelClass = 'common\models\Bilhete';

}
