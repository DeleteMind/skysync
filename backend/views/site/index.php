<?php

use common\models\CompanhiaAerea;
use common\models\User;
use common\models\Aeroporto;
use common\models\Voo;
use common\models\Bilhete;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;


$this->title = 'Administração';
$this->params['breadcrumbs'] = [['label' => $this->title]];

?>
<div class="container-fluid">

    <div class="row">
        <div class="col-12">
            <h3>Bem vindo, <?= $username ?>!</h3>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Utilizadores do Sistema',
                    'number' => $totalUsersCount,
                    'icon' => 'fas fa-users',
            ]) ?>
        </div>
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Gestores Operacionais',
                    'number' => $gestoresCount,
                    'theme' => 'success',
                    'icon' => 'fas fa-user-tie',
            ]) ?>
        </div>
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Passageiros',
                    'number' => $passageirosCount,
                    'theme' => 'info',
                    'icon' => 'fas fa-user',
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Companhias Aéreas',
                    'number' => $companhiasCount,
                    'icon' => 'fas fa-plane',
            ]) ?>
        </div>
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Voos',
                    'number' => $voosCount,
                    'theme' => 'warning',
                    'icon' => 'fas fa-plane-departure',
            ]) ?>
        </div>
        <div class="col-md-4 col-sm-6 col-12">
            <?= \hail812\adminlte\widgets\InfoBox::widget([
                    'text' => 'Bilhetes Vendidos',
                    'number' => $bilhetesCount,
                    'theme' => 'danger',
                    'icon' => 'fas fa-ticket-alt',
            ]) ?>
        </div>

    </div>

    <h3>Voos</h3>

    <div class="card mb-3">
        <div class="card-body">

            <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex justify-content-between align-items-end']) ?>
            <div>
                <label for="data" class="form-label mb-1">Data de partida</label>
                <input type="date" id="data" name="data" value="<?= Html::encode($data) ?>" class="form-control">
            </div>

            <!--Para fazer uma dropdownList a assinatura é:
            Html::dropDownList($name, $selection = null, $items = [], $options = [])
            name é o o que chega do POST
            null quer dizer que nenhuma opção vem selecionada
            array de valor => texto visível
            opções do HTML select-->

            <div>
                <label for="estado" class="form-label mb-1">Estado</label>
                <?= Html::dropDownList('estado', null, [
                        'Partiu' => 'Partiu',
                        'Aterrou' => 'Aterrou',
                        'atrasado' => 'Atrasado',
                        'agendado' => 'Agendado',
                        'cancelado' => 'Cancelado'

                ],[
                        'id' => 'estado',
                        'class' => 'form-control',
                        'prompt' => 'Todos os estados',
                ]) ?>

            </div>

            <div class="d-flex" style="gap: 15px;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <?= Html::a('Limpar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>

            <?= Html::endForm() ?>
        </div>
    </div>
    
    <table class="table table-striped">

        <?php if (empty($voos)): ?>
            <tr><td colspan="6">Sem voos com os filtros aplicados</td></tr>

        <?php else: ?>
        <tr>
            <th>Voo</th>
            <th>Origem</th>
            <th>Destino</th>
            <th>Partida</th>
            <th>Chegada</th>
            <th>Estado</th>
        </tr>

        <?php foreach ($voos as $voo): ?>
            <tr>
                <td><?= $voo->numero ?></td>
                <td><?= $voo->aeroportoOrigem->nome ?></td>
                <td><?= $voo->aeroportoDestino->nome ?></td>
                <td><?= $voo->hora_partida ?></td>
                <td><?= $voo->hora_chegada ?></td>
                <td><?= $voo->estado ?></td>
            </tr>
        <?php endforeach; ?>

        <?php endif; ?>

    </table>

</div>