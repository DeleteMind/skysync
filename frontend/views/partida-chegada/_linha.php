<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */
/** @var string $tipo 'partida' ou 'chegada' */
/** @var array $estados */

// Uma linha do painel (usada pelos dois ListView de index.php)
if ($tipo == 'partida') {
    $prevista = $model->hora_partida_prevista;
    $real = $model->hora_partida;
    $aeroporto = $model->aeroportoDestino;   // nas partidas mostra-se o destino
} else {
    $prevista = $model->hora_chegada_prevista;
    $real = $model->hora_chegada;
    $aeroporto = $model->aeroportoOrigem;    // nas chegadas mostra-se a origem
}

// Se houve atraso, a hora original aparece riscada e a prevista (nova) ao lado
$hora = date('H:i', strtotime($prevista));
if ($real && date('H:i', strtotime($real)) != $hora) {
    $hora = '<s>' . date('H:i', strtotime($real)) . '</s>' . $hora;
}

$badge = $estados[$model->estado] ?? ['', $model->estado];
?>
<a class="board-row" href="<?= Url::to(['/voo/view', 'id' => $model->id]) ?>">
    <div class="board-time">
        <?= $hora ?>
        <span class="xs subtle" style="display: block; font-family: var(--font-sans)"><?= date('d/m', strtotime($prevista)) ?></span>
    </div>
    <div class="mono small" style="font-weight: 600"><?= Html::encode($model->numero) ?></div>
    <div class="board-city">
        <?= Html::encode($aeroporto->nome) ?>
        <span><?= Html::encode($aeroporto->codigo_iata ?: $aeroporto->codigo) ?></span>
    </div>
    <div class="small muted"><?= Html::encode($model->aviao->companhiaAerea->nome ?? '—') ?></div>
    <div class="gate"><?= Html::encode($model->porta_embarque ?: '—') ?></div>
    <div><span class="badge <?= $badge[0] ?>"><?= Html::encode($badge[1]) ?></span></div>
</a>
