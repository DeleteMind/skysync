<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Passageiro $model */

$this->title = 'Editar os meus dados';
$this->params['breadcrumbs'][] = 'Editar os meus dados'; // não existe view de perfil
?>
<div class="passageiro-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
            'model' => $model,
    ]) ?>

    <hr>

</div>

<!-- Zona de perigo: eliminar conta -->
<div class="card" style="margin-top: 40px; border-color: var(--danger, #c0392b)">
    <div class="row between wrap">
        <div>
            <b>Eliminar conta</b>
            <div class="small muted" style="margin-top: 4px">A sessão termina e deixa de conseguir entrar.</div>
        </div>
        <?= Html::a('<i data-lucide="trash-2"></i> Eliminar conta', ['delete'], [
                'class' => 'btn btn-danger',
                'data' => [
                        'method' => 'post',
                        'confirm' => 'Tem a certeza que quer eliminar a sua conta? Esta ação não pode ser desfeita.',
                ],
        ]) ?>
    </div>
</div>