<?php

use common\models\Bilhete;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var frontend\models\CheckinSearch $searchModel */
/** @var string $documento */
/** @var common\models\Bilhete|null $bilhete */
/** @var string|null $erro */

$this->title = 'Check-in online';


?>
<div class="bilhete-index ci-wrap">

    <?php if (!$bilhete): ?>

        <div class="ci-hero">
            <span class="eyebrow">Abre 48 h antes · fecha 1 h antes</span>
            <h1 class="page-title" style="margin-top: 14px">Check-in <em class="serif" style="color: var(--accent)">online</em></h1>
            <p class="muted" style="margin-top: 14px">Não precisa de conta. Use os dados que estão no seu bilhete.</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert danger" style="margin-bottom: 16px">
                <i data-lucide="circle-alert"></i>
                <div><?= Html::encode($erro) ?></div>
            </div>
        <?php endif ?>

        <?php $form = ActiveForm::begin([
            'action' => ['index'],
            'method' => 'get',
            'options' => ['class' => 'card ci-form'],
        ]); ?>
            <div class="field">
                <label for="tk">Número do bilhete</label>
                <div class="input-icon">
                    <i data-lucide="ticket"></i>
                    <?= Html::activeTextInput($searchModel, 'numero', ['id' => 'tk', 'class' => 'input mono', 'placeholder' => 'SKY-XXXXXX', 'required' => true]) ?>
                </div>
            </div>
            <div class="field">
                <label for="dc">Nº do documento</label>
                <div class="input-icon">
                    <i data-lucide="id-card"></i>
                    <?= Html::textInput('documento', $documento, ['id' => 'dc', 'class' => 'input mono', 'placeholder' => 'Passaporte ou CC', 'required' => true]) ?>
                </div>
            </div>
            <?= Html::submitButton('Continuar <i data-lucide="arrow-right"></i>', ['class' => 'btn btn-accent btn-lg']) ?>
        <?php ActiveForm::end(); ?>

        <?php if (Yii::$app->user->isGuest): ?>
            <p class="small muted" style="text-align: center; margin-top: 20px">
                Tem conta?
                <?= Html::a('Entre', ['/site/login'], ['style' => 'font-weight: 600; color: var(--ink)']) ?>
                para ver todos os seus bilhetes.
            </p>
        <?php endif ?>

        <div class="rules" style="margin-top: 40px">
            <div class="rule">
                <i data-lucide="luggage"></i>
                <div><b>Bagagem</b><br /><span class="muted">Deixe a bagagem de porão no balcão até 60 min antes.</span></div>
            </div>
            <div class="rule">
                <i data-lucide="id-card"></i>
                <div><b>Documento</b><br /><span class="muted">Leve o mesmo documento indicado na compra.</span></div>
            </div>
            <div class="rule">
                <i data-lucide="door-open"></i>
                <div><b>Embarque</b><br /><span class="muted">A porta fecha 20 min antes da partida.</span></div>
            </div>
        </div>

    <?php elseif ($bilhete->check_in): ?>
        <!-- Já tinha feito check-in -->
        <div style="padding-top: 48px">
            <div class="alert ok" style="margin-bottom: 24px">
                <i data-lucide="circle-check"></i>
                <div><b>Este bilhete já tem check-in feito.</b></div>
            </div>
            <?= Html::a('Ver cartão de embarque', ['view', 'id' => $bilhete->id], ['class' => 'btn btn-accent btn-lg btn-block']) ?>
        </div>

    <?php else: ?>
        <?php $voo = $bilhete->voo; ?>
        <!-- Confirmar dados -->
        <div style="padding-top: 48px">
            <?= Html::a('<i data-lucide="arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-text btn-sm', 'style' => 'margin-bottom: 16px']) ?>
            <h1 class="page-title" style="font-size: 44px">Confirme os seus dados</h1>

            <div class="card" style="margin-top: 24px">
                <div class="row between wrap">
                    <div class="row">
                        <span class="avatar" style="width: 48px; height: 48px"><?= Html::encode(mb_strtoupper(mb_substr($bilhete->passageiro->nome, 0, 1))) ?></span>
                        <div>
                            <b style="font-size: 18px"><?= Html::encode($bilhete->passageiro->nome) ?></b>
                            <div class="small subtle">
                                <?= Html::encode(['cc' => 'Cartão de Cidadão', 'passaporte' => 'Passaporte', 'outro' => 'Documento'][$bilhete->passageiro->tipo_documento] ?? $bilhete->passageiro->tipo_documento) ?> ·
                                <?= Html::encode($bilhete->passageiro->numero_documento) ?> ·
                                <?= Html::encode($bilhete->passageiro->nacionalidade) ?>
                            </div>
                        </div>
                    </div>
                    <span class="badge info">Bilhete válido</span>
                </div>
                <hr class="divider" />
                <div class="grid g-3">
                    <div>
                        <div class="eyebrow">Voo</div>
                        <div style="font-weight: 600; margin-top: 4px" class="mono"><?= Html::encode($voo->numero) ?></div>
                    </div>
                    <div>
                        <div class="eyebrow">Rota</div>
                        <div style="font-weight: 600; margin-top: 4px"><?= Html::encode($voo->aeroportoOrigem->nome . ' → ' . $voo->aeroportoDestino->nome) ?></div>
                    </div>
                    <div>
                        <div class="eyebrow">Partida</div>
                        <div style="font-weight: 600; margin-top: 4px"><?= date('d/m/Y', strtotime($voo->hora_partida_prevista)) ?> · <span class="mono"><?= date('H:i', strtotime($voo->hora_partida_prevista)) ?></span></div>
                    </div>
                </div>
                <hr class="divider" />
                <div class="row between">
                    <span class="muted">Bagagem</span>
                    <span>
                        <?php if (empty($bilhete->bagagems)): ?>
                            Só bagagem de mão
                        <?php else: ?>
                            <?= Html::encode(implode(', ', array_map(fn($b) => $b->tipoBagagem->nome . ' (' . (float) $b->peso . ' kg)', $bilhete->bagagems))) ?>
                        <?php endif ?>
                    </span>
                </div>
            </div>

            <!-- Confirmar = muda check_in para 1 através da actionUpdate -->
            <?= Html::beginForm(['update', 'id' => $bilhete->id], 'post') ?>
                <?= Html::hiddenInput('Bilhete[check_in]', 1) ?>
                <?= Html::hiddenInput('Bilhete[data_check_in]', date('Y-m-d H:i:s')) ?>
                <label class="check" style="margin-top: 20px">
                    <input type="checkbox" required />
                    Declaro que não transporto artigos proibidos na bagagem.
                </label>
                <?= Html::submitButton('Confirmar check-in', ['class' => 'btn btn-accent btn-lg btn-block', 'style' => 'margin-top: 20px']) ?>
            <?= Html::endForm() ?>
        </div>
    <?php endif ?>

</div>
