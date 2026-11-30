<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Voo $model */
/** @var int $index */

// Um cartão de "Destinos em destaque" (usado pelo ListView de index.php)
$destino = $model->aeroportoDestino;
$cores = ['#e7edfb', '#fbf0dc', '#e3f2ea', '#fbe7e3'];   // uma cor por cartão
$nEscalas = count($model->escalas);
$minutos = (strtotime($model->hora_chegada_prevista) - strtotime($model->hora_partida_prevista)) / 60;
?>
<a href="<?= Url::to(['/voo/view', 'id' => $model->id]) ?>" class="card card-hover reveal" style="padding: 0; overflow: hidden">
    <div style="height: 150px; background: <?= $cores[$index % 4] ?>; display: grid; place-items: center">
        <span class="serif" style="font-size: 72px; color: #0e1726; opacity: 0.85; letter-spacing: -0.04em">
            <?= Html::encode($destino->codigo_iata ?: $destino->codigo) ?>
        </span>
    </div>
    <div style="padding: 18px 20px">
        <div class="row between">
            <b><?= Html::encode($destino->nome) ?></b>
            <span class="small subtle"><?= Html::encode($destino->codigo_pais) ?></span>
        </div>
        <div class="row between" style="margin-top: 6px">
            <span class="small muted">
                <?= $nEscalas == 0 ? 'Direto' : $nEscalas . ' escala(s)' ?>
                · <?= floor($minutos / 60) ?>h <?= $minutos % 60 ?>m
            </span>
            <span style="font-weight: 600">desde <?= number_format($model->preco_base, 2, ',', ' ') ?>&nbsp;€</span>
        </div>
    </div>
</a>