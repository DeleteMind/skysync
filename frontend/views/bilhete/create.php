<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */

$this->title = 'Comprar bilhete';
?>
<div class="bilhete-create" style="padding-top: 8px">

    <!-- Stepper (RNF-01: máx. 5 passos) -->
    <div class="stepper">
        <div class="step active"><span class="step-num">1</span>Passageiro</div>
        <span class="step-line"></span>
        <div class="step active"><span class="step-num">2</span>Pagamento</div>
        <span class="step-line"></span>
        <div class="step"><span class="step-num">3</span>Bilhete</div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
