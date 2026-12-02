<?php

namespace frontend\controllers;

use common\models\Bilhete;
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
        //if(Yii::$app->user->can('verBilhetes')) {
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
        $model =  $this->findModel($id);

        if (!Yii::$app->user->can('verBilhetes', ['bilhete' => $model]))
        {
            throw new \yii\web\ForbiddenHttpException('Não pode ver este bilhete.');
        }

        //if (Yii::$app->user->can('verBilhetes', ['bilhete' => $model])) {
            return $this->render('view', [
                'model' => $model,
            ]);
        /*} else {
            throw new ForbiddenHttpException();
        }*/
    }

    /**
     * Creates a new Bilhete model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        if (!Yii::$app->user->can('comprarBilhete')) {   // usa o nome da vossa permissão
            throw new ForbiddenHttpException('Não tem acesso');
        }

        $model = new Bilhete();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {

                // Tipo de bagagem escolhido no form (radio "tipo_bagagem_id")
                $tipo = TipoBagagem::findOne($this->request->post('tipo_bagagem_id'));
                $temPorao = $tipo && $tipo->preco > 0;   // a de mão (preço 0) não se guarda

                if ($temPorao) {
                    $model->preco_total += $tipo->preco;   // total = voo + mala
                }

                if ($model->save()) {
                    // Só depois do save() é que o bilhete tem id
                    if ($temPorao) {
                        $bagagem = new Bagagem();
                        $bagagem->bilhete_id = $model->id;
                        $bagagem->tipo_bagagem_id = $tipo->id;
                        $bagagem->peso = $tipo->peso_maximo;
                        $bagagem->preco = $tipo->preco;
                        $bagagem->save();
                    }
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
            'tiposBagagem' => TipoBagagem::find()->orderBy('preco')->all(),
        ]);
    }

    /**
     * Updates an existing Bilhete model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */

    /**
     * Deletes an existing Bilhete model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        if (!Yii::$app->user->can('apagarBilheteProprio')) {   // usa o nome da vossa permissão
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
