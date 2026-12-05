<?php

namespace frontend\controllers;

use common\models\Voo;
use frontend\models\VooSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

use yii\helpers\ArrayHelper;
use common\models\Aeroporto;
use common\models\Bilhete;

/**
 * VooController implements the CRUD actions for Voo model.
 */
class VooController extends Controller
{

    // O VerbFilter restringe os métodos HTTP aceites por action.
    // Proteção básica contra CSRF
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
     * Lists all Voo models.
     *
     * @return string
     */
    public function actionIndex()
    {
        // Aeroportos para o filtro (só os que têm voos)
        $aeroportos = ArrayHelper::map(
            Aeroporto::find()
                ->where(['or',
                    ['id' => Voo::find()->select('aeroporto_origem_id')],
                    ['id' => Voo::find()->select('aeroporto_destino_id')],
                ])
                ->orderBy('nome')
                ->all(),
            'id',
            //função sem nome que recebe um aeroporto e devolve o texto que aparece no dropdown, por exemplo "LIS · Humberto Delgado"
            fn($a) => ($a->codigo_iata ?: $a->codigo) . ' · ' . $a->nome
        );

        // Estado do voo => [classe CSS, texto do badge]. As chaves são constantes do model
        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
            Voo::ESTADO_PARTIU => ['ok', 'Partiu'],
            Voo::ESTADO_ATERROU => ['', 'Aterrou'],
            Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
            Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];

        // O VooSearch é um model de pesquisa (padrão Gii): valida os filtros
        // vindos do GET e devolve um ActiveDataProvider com a query já filtrada.
        // Assim a lógica de filtragem fica fora do controller e é reutilizável.
        $searchModel = new VooSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        //Só os voos que são para depois da data atual
        $dataProvider->query->andWhere(['>=', 'hora_partida_prevista', date('Y-m-d H:i:s')]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'aeroportos' => $aeroportos,
            'estados' => $estados,
        ]);
    }

    /**
     * Displays a single Voo model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        //Detalhe de um Voo

        //Procura o voo (404 se não existir)
        $model = VOO::findOne($id);

        //Dados relacionados
        $origem = $model->aeroportoOrigem;
        $destino = $model->aeroportoDestino;
        $companhia = $model->aviao->companhiaAerea ?? null;

        $partida = strtotime($model->hora_partida_prevista);
        $chegada = strtotime($model->hora_chegada_prevista);
        $duracao = $chegada - $partida;

        $estados = [
            Voo::ESTADO_AGENDADO => ['info', 'Agendado'],
            Voo::ESTADO_PARTIU => ['ok', 'Partiu'],
            Voo::ESTADO_ATERROU => ['', 'Aterrou'],
            Voo::ESTADO_ATRASADO => ['warn', 'Atrasado'],
            Voo::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];

        // Badge do estado atual. O fallback com ?? cobre um estado que exista
        // na BD mas não no mapa: mostra o valor cru sem cor, em vez de dar erro.
        $badge = $estados[$model->estado] ?? ['', $model->estado];

        // Lugares livres = capacidade do avião - bilhetes não cancelados
        $vendidos = $model->getBilhetes()->where(['!=', 'estado', Bilhete::ESTADO_CANCELADO])->count();
        $lugares = $model->aviao ? $model->aviao->capacidade - $vendidos : null;

        // (IATA se existir, senão o código interno)
        $iata = fn($aeroporto) => $aeroporto->codigo_iata ?: $aeroporto->codigo;

        //escalas por ordem, com o aeroporto já carregado
        $escalas = $model->getEscalas()->orderBy('ordem')->all();

        // Horas previstas e duração
        $partida = strtotime($model->hora_partida_prevista);
        $chegada = strtotime($model->hora_chegada_prevista);
        $duracao = $chegada - $partida;
        $duracaoTexto = floor($duracao / 3600) . 'h ' . floor(($duracao % 3600) / 60) . 'm';


        // Lugares livres e se o voo pode ser comprado
        $lugares = $model->verificarCapacidadeLugares();
        $vendaDisponivel  = $model->vooParaVenda();

        return $this->render('view', [
            'model' => $model,
            'origem' => $origem,
            'destino' => $destino,
            'companhia' => $companhia,
            'partida' => $partida,
            'chegada' => $chegada,
            'duracaoTexto' => $duracaoTexto,
            'badge' => $badge,
            'lugares' => $lugares,
            'iata' => $iata,
            'escalas' => $escalas,
            'vendaDisponivel' => $vendaDisponivel,

        ]);
    }

    /**
     * Finds the Voo model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Voo the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        // Guarda o voo em $model e verifica se não é null (se existe)
        if (($model = Voo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
