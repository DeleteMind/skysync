<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */
/** @var common\models\TipoBagagem[] $tiposBagagem */

$this->title = 'Comprar bilhete';
?>
<div class="bilhete-create" style="padding-top: 8px">

    <!-- Stepper (RNF-01: máx. 5 passos) -->
    <div class="stepper">
        <div class="step active"><span class="step-num">1</span>Passageiro</div>
        <span class="step-line"></span>
        <div class="step active"><span class="step-num">2</span>Bagagem</div>
        <span class="step-line"></span>
        <div class="step active"><span class="step-num">3</span>Pagamento</div>
    </div>

    <?= $this->render('_form', [
            'model' => $model,
            'tiposBagagem' => $tiposBagagem,   // ← passa os tipos ao _form
    ]) ?>

</div>