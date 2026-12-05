<?php

namespace frontend\controllers;

use common\models\Bilhete;
use common\models\Passageiro;
use common\models\Voo;
use frontend\models\BilheteSearch;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use common\models\Bagagem;

use common\models\TipoBagagem;

/**
 * BilheteController implements the CRUD actions for Bilhete model.
 */
class BilheteController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Bilhete models.
     *
     * @return string
     */
    public function actionIndex()
    {
            $searchModel = new BilheteSearch();
            $dataProvider = $searchModel->search($this->request->queryParams);

            //$meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];


            // A mesma pesquisa do BilheteSearch (só os bilhetes do passageiro), dividida em duas listas
            $agora = date('Y-m-d H:i:s');

            $proximasProvider = new ActiveDataProvider([
                'query' => (clone $dataProvider->query)->joinWith('voo')
                    ->andWhere(['>=', 'voo.hora_partida_prevista', $agora])
                    ->andWhere(['!=', 'bilhete.estado', Bilhete::ESTADO_CANCELADO])
                    ->orderBy('voo.hora_partida_prevista'),
                'pagination' => ['pageParam' => 'pag-proximas'],
            ]);

            $historicoProvider = new ActiveDataProvider([
                'query' => (clone $dataProvider->query)->joinWith('voo')
                    ->andWhere(['or', ['<', 'voo.hora_partida_prevista', $agora], ['bilhete.estado' => Bilhete::ESTADO_CANCELADO]])
                    ->orderBy(['voo.hora_partida_prevista' => SORT_DESC]),
                'pagination' => ['pageParam' => 'pag-historico'],
            ]);

            $nome = Yii::$app->user->identity->passageiro->nome ?? Yii::$app->user->identity->username;
            //$iata = fn($a) => $a->codigo_iata ?: $a->codigo;

            $proximasTotalCount = $proximasProvider->getTotalCount();

            $historicoTotalCount = $historicoProvider->getTotalCount();

            return $this->render('index', [
                'proximasProvider' => $proximasProvider,
                'historicoProvider' => $historicoProvider,
                'proximasTotalCount' => $proximasTotalCount,
                'historicoTotalCount' => $historicoTotalCount,
                //'meses' => $meses,
                //'iata' => $iata,
                'nome' => $nome,
            ]);
        //}
    }



    /**
     * Displays a single Bilhete model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        //Obtém o Voo
        $model =  $this->findModel($id);

        //Como a permissão não consegue ser apenas validada através do role
        //Usa-se a Rule e passa-se o bilhete para verificar se pertence ao user atual

        if (!Yii::$app->user->can('verBilhetes', ['bilhete' => $model]))
        {
            throw new \yii\web\ForbiddenHttpException('Apenas pode ver os seus bilhetes!');
        }

        //Obtém o voo
        $voo = $model->voo;

        //Dados de Partida e Chegada
        $partida = strtotime($voo->hora_partida_prevista);
        $chegada = strtotime($voo->hora_chegada_prevista);

        //Apresenta o código IATA se disponivel senão mostra o código
        $iata = fn($a) => $a->codigo_iata ?: $a->codigo;

        //Formato de euros
        $euros = fn($v) => number_format((float) $v, 2, ',', ' ') . '&nbsp;€';

        //BADGES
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

        // Só se pode cancelar antes da partida e se ainda não foi cancelado/utilizado
        $podeCancelar = $partida > time()
            && in_array($model->estado, [Bilhete::ESTADO_RESERVADO, Bilhete::ESTADO_PAGO]);

        //Atualizar o preco final com todas as bagagens associadas ao bilhete
        $model->calcularPrecoFinal();

            return $this->render('view', [
                'model' => $model,
                'voo' => $voo,
                'badge' => $badge,
                'partida' => $partida,
                'chegada' => $chegada,
                'iata' => $iata,
                'euros' => $euros,
                'podeCancelar' => $podeCancelar
            ]);
    }

    /**
     * Creates a new Bilhete model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate($voo_id)
    {
        // Apenas os passageiros é que podem comprar um bilhete
        if (!Yii::$app->user->can('comprarBilhete')) {
            throw new ForbiddenHttpException('Precisa de se registar ou realizar o login para comprar um bilhete!');
        }

        // Passageiro associado ao utilizador autenticado
        $passageiro = Passageiro::findOne(['user_id' => Yii::$app->user->id]);
        if ($passageiro === null) {
            throw new ForbiddenHttpException('A sua conta não tem um perfil de passageiro.');
        }

        // Voo escolhido (404 se não existir)
        $voo = Voo::findOne($voo_id);
        if ($voo === null) {
            throw new NotFoundHttpException('O voo pedido não existe.');
        }

        // Não deixa comprar voos cancelados, que já partiram ou cheios
        if (!$voo->VooParaVenda()) {
            Yii::$app->session->setFlash('error', 'Este voo já não está à venda.');
            return $this->redirect(['voo/view', 'id' => $voo->id]);
        }

        // Cria um novo bilhete
        $model = new Bilhete();

        if ($this->request->isPost && $model->load($this->request->post())) {

            // Definidos através das informações e redirecionamento o utilizador não insere estas informações
            $model->voo_id        = $voo->id;
            $model->passageiro_id = $passageiro->id;
            $model->numero        = 'SKY-' . strtoupper(bin2hex(random_bytes(3)));
            $model->estado        = Bilhete::ESTADO_RESERVADO;
            $model->data_compra   = date('Y-m-d H:i:s');

            // Tipo de bagagem escolhido no form
            $tipo = TipoBagagem::findOne($this->request->post('tipo_bagagem_id'));
            $temPorao = $tipo && $tipo->preco > 0;   // a de mão (preço 0) não se guarda

            // Tudo ou nada
            $transaction = Yii::$app->db->beginTransaction();

            try {
                // Guarda o bilhete (é aqui que fica com id)
                if (!$model->save()) {
                    throw new \Exception('Erro ao guardar o bilhete.');
                }

                // Guarda a bagagem de porão selecionada
                if ($temPorao) {
                    $bagagem = new Bagagem();
                    $bagagem->bilhete_id      = $model->id;
                    $bagagem->tipo_bagagem_id = $tipo->id;
                    $bagagem->peso            = $tipo->peso_maximo;
                    $bagagem->preco           = $tipo->preco;

                    if (!$bagagem->save()) {
                        throw new \Exception('Erro ao guardar a bagagem.');
                    }
                }

                // Calcula o preço final (voo + bagagens) e grava-o
                $model->calcularPrecoFinal();
                $model->estado = Bilhete::ESTADO_PAGO;
                $model->updateAttributes(['estado']);

                $transaction->commit();
                return $this->redirect(['view', 'id' => $model->id]);

            } catch (\Throwable $e) {
                $transaction->rollBack();

                // TEMPORÁRIO: mostra a causa real do erro
                $detalhe = $e->getMessage()
                    . ' | Bilhete: ' . json_encode($model->errors)
                    . (isset($bagagem) ? ' | Bagagem: ' . json_encode($bagagem->errors) : '');

                Yii::$app->session->setFlash('error', 'Não foi possível concluir a compra: ' . $detalhe);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model'        => $model,
            'voo'          => $voo,
            'tiposBagagem' => TipoBagagem::find()->orderBy('preco')->all(),
        ]);
    }
    public function actionDelete($id)
    {
        $model =  $this->findModel($id);

        if (!Yii::$app->user->can('apagarBilheteProprio', ['bilhete' => $model])) {
            throw new ForbiddenHttpException('Apenas pode apagar bilhetes próprios');
        }

        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Bilhete model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Bilhete the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Bilhete::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
