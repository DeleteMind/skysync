<?php

namespace backend\controllers;

use common\models\Escala;
use backend\models\EscalaSearch;

use common\models\Voo;
use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;


/**
 * EscalaController implements the CRUD actions for Escala model.
 */
class EscalaController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['gestor']],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    /**
     * Lists all Escala models.
     *
     * @return string
     */
//    public function actionIndex()
//    {
//        if(!Yii::$app->user->can('verEscalas')){
//            throw new ForbiddenHttpException("Não tem acesso");
//        }
//
//        $searchModel = new EscalaSearch();
//        $dataProvider = $searchModel->search($this->request->queryParams);
//
//        return $this->render('index', [
//            'searchModel' => $searchModel,
//            'dataProvider' => $dataProvider,
//        ]);
//    }

    /**
     * Displays a single Escala model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
//    public function actionView($id)
//    {
//        if(!Yii::$app->user->can('verEscalas')){
//            throw new ForbiddenHttpException("Não tem acesso");
//        }
//
//        return $this->render('view', [
//            'model' => $this->findModel($id),
//        ]);
//    }

    /**
     * Creates a new Escala model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        if (!Yii::$app->user->can('adicionarEscalas')) {
            throw new ForbiddenHttpException("Não tem acesso");
        }

        // lê o 'voo_id' do endereço ex.: /escala/create?voo_id=7,
        // que vem do botão "Criar Escala" na página do voo
        $vooId = $this->request->get('voo_id');

        // Se  $vooId vier a null(não vier o endereço ou não existir na tabela voo) manda uma mensagem de erro
        // só deixa criar escala se vier um voo que exista
        if (Voo::findOne($vooId) === null) {
            throw new NotFoundHttpException('Voo não encontrado.');
        }

        // Cria um novo modelo da escala
        $model = new Escala();
        // Dá ao voo_id do modelo criado, o mesmo id gravado na variável '$vooId' acima.
        // Liga a nova escala criada, ao voo que veio no endereço
        $model->voo_id = $vooId;

        // Verifica se o formulário foi enviado quando clicamos em no botão save na view create, é
        // É o pedido HTTP que chega do browser e chama o metodo POST
        if ($this->request->isPost) {
            // Devolve um array com os todos os dados do formulário (aeroporto, ordem, horas)
            // e preenche o $model com os valores do formulário
            if ($model->load($this->request->post())) {

                // começa uma transação: as alterações seguintes só ficam gravadas com commit()
                // e são todas desfeitas com rollBack() se algo correr mal
                $transaction = Yii::$app->db->beginTransaction();


                // procura na tabela Escala onde 'voo_id' == ao voo_id do modelo novo e se as ordens são iguais
                // só empurra se já existir uma escala com esta ordem neste voo
                $ocupada = Escala::find()
                    ->where(['voo_id' => $model->voo_id, 'ordem' => $model->ordem])
                    ->exists();

                // se a variavel $ocupada devolver true quere dizer que o que tanto o voo_id como a ordem são iguais
                // se a ordem já estiver ocupada, é preciso abrir espaço para a nova escala
                if ($ocupada) {
                    // escalas deste voo com ordem igual ou maior à nova, da maior para a menor
                    // escalas deste voo com ordem igual ou maior à nova, da maior para a menor
                    $escalas = Escala::find()
                        ->where(['voo_id' => $model->voo_id])
                        ->andWhere(['>=', 'ordem', $model->ordem])
                        ->orderBy(['ordem' => SORT_DESC])
                        ->all();

                    // empurra cada uma +1, começando pela maior,
                    // para nunca ficarem duas escalas com a mesma ordem
                    foreach ($escalas as $escala) {
                        $escala->ordem = $escala->ordem + 1;
                        $escala->save(false);
                    }
                }

                if ($model->save()) {
                    $transaction->commit();
                    return $this->redirect(['voo/view', 'id' => $model->voo_id]);
                }

                // se a nova escala tiver erros, desfaz as mudanças de ordem
                $transaction->rollBack();
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }
    /**
     * Updates an existing Escala model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        if (!Yii::$app->user->can('editarEscalas')) {
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $model = $this->findModel($id);
        $ordemAntiga = $model->ordem;   // guardar a ordem antes de carregar o formulário

        if ($this->request->isPost && $model->load($this->request->post())) {

            $ordemNova = $model->ordem;
            $transaction = Yii::$app->db->beginTransaction();

            if ($ordemNova != $ordemAntiga) {

                // tirar esta escala do lugar antigo por um momento
                Escala::updateAll(['ordem' => 0], ['id' => $model->id]);

                if ($ordemNova < $ordemAntiga) {
                    // sobe: as do meio andam +1, da maior para a menor
                    $escalas = Escala::find()
                        ->where(['voo_id' => $model->voo_id])
                        ->andWhere(['>=', 'ordem', $ordemNova])
                        ->andWhere(['<', 'ordem', $ordemAntiga])
                        ->orderBy(['ordem' => SORT_DESC])
                        ->all();

                    foreach ($escalas as $escala) {
                        $escala->ordem = $escala->ordem + 1;
                        $escala->save(false);
                    }
                } else {
                    // desce: as do meio andam -1, da menor para a maior
                    $escalas = Escala::find()
                        ->where(['voo_id' => $model->voo_id])
                        ->andWhere(['>', 'ordem', $ordemAntiga])
                        ->andWhere(['<=', 'ordem', $ordemNova])
                        ->orderBy(['ordem' => SORT_ASC])
                        ->all();

                    foreach ($escalas as $escala) {
                        $escala->ordem = $escala->ordem - 1;
                        $escala->save(false);
                    }
                }
            }

            if ($model->save()) {
                $transaction->commit();
                return $this->redirect(['voo/view', 'id' => $model->voo_id]);
            }

            $transaction->rollBack();
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Escala model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        if (!Yii::$app->user->can('apagarEscalas')) {
            throw new ForbiddenHttpException("Não tem acesso");
        }

        $model = $this->findModel($id);

        // guardar antes de apagar, porque depois o modelo já não existe na BD
        $vooId = $model->voo_id;
        $ordem = $model->ordem;

        $transaction = Yii::$app->db->beginTransaction();

        $model->delete();

        // as escalas depois da apagada andam -1, da menor para a maior
        $escalas = Escala::find()
            ->where(['voo_id' => $vooId])
            ->andWhere(['>', 'ordem', $ordem])
            ->orderBy(['ordem' => SORT_ASC])
            ->all();

        foreach ($escalas as $escala) {
            $escala->ordem = $escala->ordem - 1;
            $escala->save(false);
        }

        $transaction->commit();

        return $this->redirect(['voo/view', 'id' => $vooId]);
    }

    /**
     * Finds the Escala model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Escala the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Escala::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
