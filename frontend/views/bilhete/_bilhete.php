<?php

use common\models\Bilhete;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */
/** @var bool $historico */

// Uma linha da lista de bilhetes (usada pelos ListView de index.php)
$meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$voo = $model->voo;
$partida = strtotime($voo->hora_partida_prevista);
$chegada = strtotime($voo->hora_chegada_prevista);
$nBagagens = count($model->bagagems);

if ($model->estado == Bilhete::ESTADO_CANCELADO) {
    $badge = ['danger', 'Cancelado'];
} elseif ($model->estado == Bilhete::ESTADO_UTILIZADO) {
    $badge = ['', 'Concluído'];
} elseif ($model->check_in) {
    $badge = ['ok', 'Check-in feito'];
} elseif ($model->estado == Bilhete::ESTADO_RESERVADO) {
    $badge = ['warn', 'Reservado'];
} else {
    $badge = ['info', 'Pago'];
}

$falta = max(0, $partida - time());
?>

    <details class="ticket-acc">
        <summary class="ticket-row">
            <div class="date-block">
                <span class="d"><?= date('d', $partida) ?></span>
                <span class="m"><?= $meses[date('n', $partida) - 1] . ' ' . date('Y', $partida) ?></span>
            </div>
            <div>
                <b style="font-size: 17px"><?= Html::encode($voo->aeroportoOrigem->nome . ' → ' . $voo->aeroportoDestino->nome) ?></b>
                <div class="small subtle" style="margin-top: 4px">
                    <span class="mono"><?= Html::encode($voo->numero) ?></span>
                    · <?= date('H:i', $partida) ?>–<?= date('H:i', $chegada) ?>
                    · <?= Html::encode($model->passageiro->nome) ?>
                    · <?= $nBagagens == 0 ? 'só bagagem de mão' : $nBagagens . ' bagagem' ?>
                </div>
            </div>
            <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
            <div class="row" style="gap: 6px">
                <?= Html::a($historico ? 'Ver' : 'Gerir', ['view', 'id' => $model->id], ['class' => 'btn btn-ghost btn-sm']) ?>
            </div>
        </summary>

        <div class="ticket-acc-body">
            <span class="eyebrow">Parte dentro de</span>
            <div class="countdown" style="margin-top: 10px">
                <div><b><?= sprintf('%02d', floor($falta / 86400)) ?></b><span>dias</span></div>
                <div><b><?= sprintf('%02d', floor(($falta % 86400) / 3600)) ?></b><span>horas</span></div>
                <div><b><?= sprintf('%02d', floor(($falta % 3600) / 60)) ?></b><span>min</span></div>
            </div>
        </div>
    </details>
