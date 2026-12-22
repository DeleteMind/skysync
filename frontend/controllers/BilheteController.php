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
                // só utilizadores com sessão iniciada, os visitantes vão para o login
                'access' => [
                    'class' => \yii\filters\AccessControl::class,
                    'rules' => [
                        [
                            'actions' => ['index', 'view', 'create', 'delete', 'cancelar'],
                            'allow' => true,
                            'roles' => ['@'], // apenas com sessão iniciada
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                        'cancelar' => ['POST'],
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
        // Passageiro do user autenticado
        $passageiro = Passageiro::findOne(['user_id' => Yii::$app->user->id]);

        if ($passageiro == null) {
            throw new ForbiddenHttpException('A sua conta não tem um perfil de passageiro.');
        }

        // SÓ os bilhetes deste passageiro (Em vez do RBAC define-se aqui a permissão)
        $query = Bilhete::find()
            ->joinWith('voo')
            ->where(['bilhete.passageiro_id' => $passageiro->id]);

        $agora = date('Y-m-d H:i:s');

        // Próximas viagens: voo ainda não partiu e bilhete não cancelado
        $proximasProvider = new ActiveDataProvider([
            'query' => (clone $query)
                ->andWhere(['>=', 'voo.hora_partida_prevista', $agora])
                ->andWhere(['!=', 'bilhete.estado', Bilhete::ESTADO_CANCELADO])
                ->orderBy('voo.hora_partida_prevista'),
            'pagination' => ['pageParam' => 'pag-proximas'], // paginação independente
        ]);

        // Histórico: voo já partiu OU bilhete cancelado
        $historicoProvider = new ActiveDataProvider([
            'query' => (clone $query)
                ->andWhere(['or',
                    ['<', 'voo.hora_partida_prevista', $agora],
                    ['bilhete.estado' => Bilhete::ESTADO_CANCELADO],
                ])
                ->orderBy(['voo.hora_partida_prevista' => SORT_DESC]),
            'pagination' => ['pageParam' => 'pag-historico'], // paginação independente
        ]);

        return $this->render('index', [
            'proximasProvider' => $proximasProvider,
            'historicoProvider' => $historicoProvider,
            'proximasTotalCount' => $proximasProvider->getTotalCount(),
            'historicoTotalCount' => $historicoProvider->getTotalCount(),
            'nome' => $passageiro->nome,
        ]);
    }

    public function actionView($id)
    {
        //Obtém o Voo
        $model =  $this->findModel($id);

        //Como a permissão não consegue ser apenas validada através do role
        //Usa-se a Rule e passa-se o bilhete para verificar se pertence ao user atual

        if (!Yii::$app->user->can('verBilhetesProprio', ['bilhete' => $model])) {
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

        // voo escolhido (404 se não existir)
        $voo = Voo::findOne($voo_id);
        if ($voo === null) {
            throw new NotFoundHttpException('O voo pedido não existe.');
        }


        // o voo tem de estar à venda, agendado/atrasado, ainda não partiu e com lugares livres
        if (!$voo->VooParaVenda()) {
            Yii::$app->session->setFlash('error', 'Este voo não está disponível para venda.');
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
            $temPorao = $tipo != null;   // guarda sempre a bagagem escolhida (também a de mão, igual à API)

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
                Yii::$app->session->setFlash('error', 'Não foi possível concluir a compra. Tente novamente.');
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


    // cancela um bilhete do passageiro, muda o estado para  cancelado
    public function actionCancelar($id)
    {
        $model = $this->findModel($id);

        if (!Yii::$app->user->can('editarBilhetesProprio', ['bilhete' => $model])) {
            throw new ForbiddenHttpException('Apenas pode cancelar os seus bilhetes!');
        }

        // só se pode cancelar antes da partida e se estiver reservado ou pago
        $partida = strtotime($model->voo->hora_partida_prevista);
        if ($partida <= time() || !in_array($model->estado, [Bilhete::ESTADO_RESERVADO, Bilhete::ESTADO_PAGO])) {
            Yii::$app->session->setFlash('error', 'Este bilhete já não pode ser cancelado.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        // o estado é definido aqui no metodo cancelar() do model
        if ($model->cancelar()) {
            Yii::$app->session->setFlash('success', 'Bilhete cancelado.');
        } else {
            Yii::$app->session->setFlash('error', 'Não foi possível cancelar o bilhete.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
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
