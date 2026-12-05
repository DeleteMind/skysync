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

        $vooId = $this->request->get('voo_id');

        // só deixa criar escala se vier um voo que exista
        if (Voo::findOne($vooId) === null) {
            throw new NotFoundHttpException('Voo não encontrado.');
        }

        $model = new Escala();
        $model->voo_id = $vooId;

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {

                $transaction = Yii::$app->db->beginTransaction();

                // só empurra se já existir uma escala com esta ordem neste voo
                $ocupada = Escala::find()
                    ->where(['voo_id' => $model->voo_id, 'ordem' => $model->ordem])
                    ->exists();

                if ($ocupada) {
                    // escalas deste voo com ordem igual ou maior à nova, da maior para a menor
                    $escalas = Escala::find()
                        ->where(['voo_id' => $model->voo_id])
                        ->andWhere(['>=', 'ordem', $model->ordem])
                        ->orderBy(['ordem' => SORT_DESC])
                        ->all();

                    // empurrar cada uma +1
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

        // voltar ao criar escala com o mesmo voo, como no create e no update
        return $this->redirect(['create', 'voo_id' => $vooId]);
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
