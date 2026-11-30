<?php

/** @var yii\web\View $this */
/** @var array $origens */
/** @var array $destinos */
/** @var yii\data\ActiveDataProvider $partidasProvider */
/** @var yii\data\ActiveDataProvider $destinosProvider */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ListView;

$this->title = 'Voar começa aqui';
$this->params['larguraTotal'] = true; // a página traz o seu próprio .container
?>
<div>
    <!-- HERO + PESQUISA (RF-FO-01) -->
    <section class="hero">
        <svg class="hero-art" viewBox="0 0 560 320" fill="none" aria-hidden="true">
            <path
                    d="M20 300 C 160 40, 400 20, 540 140"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-dasharray="2 8"
                    stroke-linecap="round"
            ></path>
            <circle cx="20" cy="300" r="6" fill="var(--bg)" stroke="var(--ink-3)" stroke-width="1.5"></circle>
            <circle cx="540" cy="140" r="6" fill="var(--ink)"></circle>
            <g transform="translate(372 52) rotate(18)" color="var(--accent)">
                <path
                        d="M-14 0 L14 0 M2 0 L-6 -12 M2 0 L-6 12 M-12 0 L-16 -5 M-12 0 L-16 5"
                        stroke="currentColor"
                        stroke-width="2.4"
                        stroke-linecap="round"
                ></path>
            </g>
        </svg>

        <div class="container">
            <span class="eyebrow">Aeroporto de Lisboa · LIS</span>
            <h1 class="hero-title" style="margin-top: 14px">
                Voar começa
                <br />
                <em>aqui.</em>
            </h1>
            <p class="hero-sub">
                Pesquise voos diretos e com escalas, compre bilhetes para quem viaja consigo e faça check-in em segundos.
            </p>

            <!-- Pesquisa: envia os campos do VooSearch para /voo/index -->
            <form class="search-card" method="get" action="<?= Url::to(['/voo/index']) ?>">
                <div class="search-top">
        <span class="small subtle row" style="gap: 6px">
            <i data-lucide="shield-check"></i>
            Preço final calculado sem surpresas
        </span>
                </div>
                <div class="search-grid" style="grid-template-columns: 1fr auto 1fr auto">
                    <div class="search-cell">
                        <label for="o">Origem</label>
                        <?= Html::dropDownList('VooSearch[aeroporto_origem_id]', null, $origens, ['id' => 'o', 'prompt' => 'Qualquer']) ?>
                        <div class="hint">Aeroporto de partida</div>
                    </div>
                    <button type="button" class="swap-btn" aria-label="Trocar origem e destino" id="swap">
                        <i data-lucide="arrow-left-right"></i>
                    </button>
                    <div class="search-cell">
                        <label for="d">Destino</label>
                        <?= Html::dropDownList('VooSearch[aeroporto_destino_id]', null, $destinos, ['id' => 'd', 'prompt' => 'Para onde?']) ?>
                        <div class="hint">Aeroporto de chegada</div>
                    </div>
                    <button class="btn btn-accent btn-lg search-submit">
                        <i data-lucide="search"></i>
                        Pesquisar
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- PARTIDAS AO VIVO (RF-FO-05) -->
    <section class="section" style="padding-top: 24px">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="badge ok live">Em direto</span>
                    <h2 class="section-title" style="margin-top: 12px">Próximas partidas</h2>
                </div>
                <a href="<?= Url::to(['/partida-chegada/index']) ?>" class="btn btn-ghost">
                    Ver painel completo
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
            <div class="board reveal">
                <div class="board-row board-head">
                    <div>Hora</div>
                    <div>Voo</div>
                    <div>Destino</div>
                    <div>Origem</div>
                    <div>Porta</div>
                    <div>Estado</div>
                </div>
                <?= ListView::widget([
                        'dataProvider' => $partidasProvider,
                        'itemView' => '_partida',              // uma linha por voo (views/site/_partida.php)
                        'layout' => '{items}',
                        'options' => ['id' => 'liveBoard'],
                        'itemOptions' => ['tag' => false],
                        'emptyText' => 'Não há partidas previstas.',
                        'emptyTextOptions' => ['class' => 'board-row small muted'],
                ]) ?>
            </div>

            </div>
        </div>
    </section>

    <!-- DESTINOS -->
    <section class="section" style="padding-top: 0">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title">Destinos em destaque</h2>
                <p class="muted" style="max-width: 360px">
                    Preços base por passageiro, já com taxas. A bagagem de porão é escolhida na compra.
                </p>
            </div>
            <?= ListView::widget([
                    'dataProvider' => $destinosProvider,
                    'itemView' => '_destino',                  // um cartão por voo (views/site/_destino.php)
                    'layout' => '{items}',
                    'options' => ['class' => 'grid g-4', 'id' => 'destinos'],
                    'itemOptions' => ['tag' => false],
                    'emptyText' => 'Sem voos disponíveis de momento.',
                    'emptyTextOptions' => ['class' => 'muted'],
            ]) ?>
        </div>
    </section>

  <?php if (Yii::$app->user->isGuest): ?>
    <!-- FUNCIONALIDADES -->
    <section class="section" style="padding-top: 0">
        <div class="container">
            <div class="grid g-3">
                <div class="feature reveal">
                    <span class="feature-icon"><i data-lucide="qr-code"></i></span>
                    <h3>Check-in sem conta</h3>
                    <p class="muted">
                        Basta o número do bilhete e o documento de identificação. O cartão de embarque fica pronto a descarregar.
                    </p>
                    <a href="<?= Url::to(['/checkin/index']) ?>" class="link">
                        Fazer check-in
                        <i data-lucide="arrow-right"></i>
                    </a>
                </div>
                <div class="feature reveal">
                    <span class="feature-icon"><i data-lucide="users"></i></span>
                    <h3>Viaje acompanhado</h3>
                    <p class="muted">
                        Compre bilhetes para si e para quem vai consigo, com bagagem individual para cada passageiro.
                    </p>
                    <a href="<?= Url::to(['/voo/index']) ?>" class="link">
                        Pesquisar voos
                        <i data-lucide="arrow-right"></i>
                    </a>
                </div>
                <div class="feature reveal">
                    <span class="feature-icon"><i data-lucide="bell"></i></span>
                    <h3>Alertas do seu voo</h3>
                    <p class="muted">Atrasos, cancelamentos ou mudanças de porta chegam ao seu email em menos de um minuto.</p>
                    <a href="<?= Url::to(['/site/signup']) ?>" class="link">
                        Criar conta grátis
                        <i data-lucide="arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>
</div>
