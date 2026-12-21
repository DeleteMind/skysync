<?php

use common\models\User;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\User $model */


$this->title = "Utilizador: " . $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Utilizadores', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->username;
\yii\web\YiiAsset::register($this);
?>

<div class="user-view">



    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            //'id',
            'username',
            'email:email',
            'created_at:datetime:Criado em',
            [
                'label' => 'Cargo',
                'value' => function ($model) {
                    // Nomes dos roles do utilizador (ex: ['admin']) e passa a primeira letra para maiúscula
                    $roles = array_keys(Yii::$app->authManager->getRolesByUser($model->id));
                    return ucfirst(implode(', ', $roles));
                },
            ],
            [
                'attribute' => 'status', // Diz ao Yii que é sobre a coluna status do model que queremos mexer
                'value' => function ($model) {

                    return $model->status == User::STATUS_ACTIVE ? 'Ativo' : 'Inativo';
                },
            ],
            'passageiro.nome',    //chama automaticamente o metodo getPassageiro() que faz a relacao entre as duas tabelas (common/models/user)
            'passageiro.tipo_documento',
            'passageiro.numero_documento:text:Número Documento',
            'passageiro.nacionalidade',
            'passageiro.contacto',

        ],

    ]) ?>

</div>







<!--<p>-->
<!--    --><?php //= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
<!--    --><?php //= Html::a('Delete', ['delete', 'id' => $model->id], [
//            'class' => 'btn btn-danger',
//            'data' => [
//                    'confirm' => 'Are you sure you want to delete this item?',
//                    'method' => 'post',
//            ],
//    ]) ?>
<!--</p>-->
