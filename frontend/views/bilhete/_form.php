<?php

use common\models\Bilhete;
use common\models\Voo;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Bilhete $model */
/** @var common\models\TipoBagagem[] $tiposBagagem */   // NOVO: vem do actionCreate
/** @var yii\widgets\ActiveForm $form */

// O voo vem do botão "Comprar" do detalhe do voo: /bilhete/create?voo_id=1
if (!$model->voo_id) {
    $model->voo_id = Yii::$app->request->get('voo_id');
}
$voo = Voo::findOne($model->voo_id);

// O passageiro é sempre o utilizador com sessão iniciada
$passageiro = Yii::$app->user->isGuest ? null : Yii::$app->user->identity->passageiro;

$euros = fn($v) => number_format((float) $v, 2, ',', ' ') . '&nbsp;€';
$iata = fn($a) => $a->codigo_iata ?: $a->codigo;
?>

<?php if (!$voo): ?>
    <div class="empty">
        <span class="feature-icon"><i data-lucide="plane"></i></span>
        <h3>Escolha primeiro um voo</h3>
        <p class="small" style="margin-top: 6px"><?= Html::a('Pesquisar voos', ['/voo/index'], ['style' => 'font-weight: 600; color: var(--accent)']) ?></p>
    </div>

<?php elseif (!$passageiro): ?>
    <div class="empty">
        <span class="feature-icon"><i data-lucide="user"></i></span>
        <h3>Inicie sessão para comprar</h3>
        <p class="small" style="margin-top: 6px"><?= Html::a('Entrar', ['/site/login'], ['style' => 'font-weight: 600; color: var(--accent)']) ?></p>
    </div>

<?php else: ?>
    <?php
    // Valores que o passageiro não escolhe (mais tarde podem passar para o controller)
    if ($model->isNewRecord) {
        $model->passageiro_id = $passageiro->id;
        $model->preco_total = $voo->preco_base;
        $model->estado = Bilhete::ESTADO_PAGO;
        $model->data_compra = date('Y-m-d H:i:s');
        if (!$model->numero) {
            $model->numero = 'SKY-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        }
    }
    ?>
    <div class="bilhete-form checkout">

        <!-- ===== COLUNA DA ESQUERDA: o formulário ===== -->
        <div>
            <?php $form = ActiveForm::begin(['id' => 'form-compra']); ?>

            <?= Html::activeHiddenInput($model, 'voo_id') ?>
            <?= Html::activeHiddenInput($model, 'passageiro_id') ?>
            <?= Html::activeHiddenInput($model, 'numero') ?>
            <?= Html::activeHiddenInput($model, 'preco_total') ?>
            <?= Html::activeHiddenInput($model, 'estado') ?>
            <?= Html::activeHiddenInput($model, 'data_compra') ?>

            <?= $form->errorSummary($model, ['class' => 'alert danger', 'style' => 'margin-bottom: 20px']) ?>

            <!-- PASSO 1 — Passageiro (RF-FO-12) -->
            <h1 class="page-title" style="font-size: 44px; margin-bottom: 8px">Quem vai viajar?</h1>
            <p class="muted" style="margin-bottom: 28px">Os dados vêm do seu perfil e têm de coincidir com o documento de identificação.</p>

            <div class="card pax-card">
                <div class="pax-head">
                    <span class="avatar"><?= Html::encode(mb_strtoupper(mb_substr($passageiro->nome, 0, 1))) ?></span>
                    <div class="grow">
                        <b><?= Html::encode($passageiro->nome) ?></b>
                        <div class="xs subtle">Titular da conta</div>
                    </div>
                    <?= Html::a('Editar', ['/passageiro/update', 'id' => Yii::$app->user->id], ['class' => 'btn btn-text btn-sm']) ?>
                </div>
                <div class="grid g-3">
                    <div><div class="eyebrow">Documento</div><div class="mono" style="margin-top: 4px"><?= Html::encode($passageiro->numero_documento) ?></div></div>
                    <div><div class="eyebrow">Nacionalidade</div><div style="margin-top: 4px"><?= Html::encode($passageiro->nacionalidade) ?></div></div>
                    <div><div class="eyebrow">Contacto</div><div style="margin-top: 4px"><?= Html::encode($passageiro->contacto) ?></div></div>
                </div>
            </div>

            <!-- NOVO: PASSO 2 — Bagagem (RF-FO-18) — dentro do form para ser enviado -->
            <h2 class="page-title" style="font-size: 36px; margin: 40px 0 8px">Bagagem</h2>
            <p class="muted" style="margin-bottom: 20px">A bagagem de mão está incluída. Escolha se quer levar mala de porão.</p>
            <div class="stack" style="--gap: 10px">
                <?php foreach ($tiposBagagem as $tipo): ?>
                    <label class="option-card">
                        <input type="radio" name="tipo_bagagem_id" value="<?= $tipo->id ?>" <?= $tipo->preco == 0 ? 'checked' : '' ?> />
                        <div class="grow">
                            <b><?= Html::encode($tipo->nome) ?></b>
                            <div class="small subtle">Até <?= (float) $tipo->peso_maximo ?> kg</div>
                        </div>
                        <b><?= $tipo->preco == 0 ? 'Incluída' : '+ ' . $euros($tipo->preco) ?></b>
                    </label>
                <?php endforeach ?>
            </div>

            <!-- PASSO 3 — Pagamento (RF-FO-15) — só visual, não é guardado -->
            <h2 class="page-title" style="font-size: 36px; margin: 40px 0 8px">Pagamento</h2>
            <p class="muted" style="margin-bottom: 20px">Pagamento simulado: não guardamos dados de cartão.</p>
            <div class="stack" style="--gap: 10px">
                <label class="option-card">
                    <input type="radio" name="pagamento" value="mbway" checked />
                    <span class="pay-logo" style="background: #d6002a">MB<br />WAY</span>
                    <div class="grow"><b>MB WAY</b><div class="small subtle">Confirme no seu telemóvel</div></div>
                </label>
                <label class="option-card">
                    <input type="radio" name="pagamento" value="cartao" />
                    <span class="pay-logo" style="background: #1a1f71">VISA</span>
                    <div class="grow"><b>Cartão de crédito ou débito</b><div class="small subtle">Visa, Mastercard</div></div>
                </label>
                <label class="option-card">
                    <input type="radio" name="pagamento" value="mb" />
                    <span class="pay-logo" style="background: #3a7bd5">MB</span>
                    <div class="grow"><b>Referência Multibanco</b><div class="small subtle">Pague no prazo de 24 horas</div></div>
                </label>
            </div>

            <div class="row between" style="margin-top: 32px">
                <?= Html::a('<i data-lucide="arrow-left"></i> Voltar', ['/voo/view', 'id' => $voo->id], ['class' => 'btn btn-text']) ?>
                <!-- NOVO: sem preço no botão (o total com a mala é calculado no controller) -->
                <?= Html::submitButton('Pagar <i data-lucide="arrow-right"></i>', ['class' => 'btn btn-accent btn-lg']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>

        <!-- ===== COLUNA DA DIREITA: Resumo (RF-FO-14) ===== -->
        <aside class="card summary">
            <div class="row between">
                <span class="eyebrow">O seu voo</span>
                <span class="mono small"><?= Html::encode($voo->numero) ?></span>
            </div>
            <div style="margin: 16px 0 4px">
                <div class="row between">
                    <div>
                        <div class="mono" style="font-size: 22px"><?= date('H:i', strtotime($voo->hora_partida_prevista)) ?></div>
                        <b><?= Html::encode($iata($voo->aeroportoOrigem)) ?></b>
                    </div>
                    <div style="flex: 1; text-align: center" class="xs subtle">
                        <?= count($voo->escalas) == 0 ? 'direto' : count($voo->escalas) . ' escala(s)' ?>
                        <div style="height: 1px; background: var(--line-strong); margin: 4px 12px"></div>
                    </div>
                    <div style="text-align: right">
                        <div class="mono" style="font-size: 22px"><?= date('H:i', strtotime($voo->hora_chegada_prevista)) ?></div>
                        <b><?= Html::encode($iata($voo->aeroportoDestino)) ?></b>
                    </div>
                </div>
                <div class="xs subtle" style="margin-top: 8px">
                    <?= date('d/m/Y', strtotime($voo->hora_partida_prevista)) ?>
                    <?= $voo->aviao && $voo->aviao->companhiaAerea ? ' · ' . Html::encode($voo->aviao->companhiaAerea->nome) : '' ?>
                </div>
            </div>
            <hr class="divider" />
            <div class="summary-line">
                <span><?= Html::encode($passageiro->nome) ?></span>
                <b><?= $euros($voo->preco_base) ?></b>
            </div>
            <div class="summary-total">
                <span style="font-weight: 600">Voo</span>
                <span class="price"><?= $euros($model->preco_total) ?></span>
            </div>
            <!-- NOVO: substitui a frase antiga -->
            <p class="xs subtle" style="margin-top: 10px">A mala de porão escolhida é somada ao total no pagamento.</p>
        </aside>
    </div>
<?php endif ?>