<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */

// Uma linha do quadro "Próximas partidas" (usada pelo ListView de index.php)
?>
<div class="board-row">
    <div class="board-time"><?= date('H:i', strtotime($model->hora_partida_prevista)) ?></div>
    <div class="mono small" style="font-weight: 600"><?= Html::encode($model->numero) ?></div>
    <div class="board-city">
        <?= Html::encode($model->aeroportoDestino->nome) ?>
        <span><?= Html::encode($model->aviao->companhiaAerea->nome ?? '') ?></span>
    </div>
    <div class="small muted"><?= Html::encode($model->aeroportoOrigem->nome) ?></div>
    <div class="gate"><?= Html::encode($model->porta_embarque ?: '—') ?></div>
    <div><span class="badge <?= $model->badge[0] ?>"><?= $model->badge[1] ?></span></div>
</div>