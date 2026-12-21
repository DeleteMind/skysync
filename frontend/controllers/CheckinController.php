<?php

namespace frontend\controllers;

use common\models\Bilhete;
use frontend\models\CheckinSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use common\models\Voo;

class CheckinController extends Controller
{
    // Behaviors: filtros que correm ANTES de cada action
    public function behaviors()
    {

        return array_merge(
        // Behaviors herdados do Controller
            parent::behaviors(),
            [
                // ACF (Access Control Filter)
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            // Só estas actions; qualquer outra fica bloqueada
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'], // ? = visitante | @ = com sessão → público
                        ],
                    ],
                ],
            ]
        );
    }

    // Pesquisa o bilhete (GET) e confirma o check-in (POST)
    public function actionIndex()
    {
        // Cria o model de pesquisa (vazio)
        $searchModel = new CheckinSearch();

        // Se o pedido é POST → carregou no botão "Confirmar check-in"
        if ($this->request->isPost) {
            // Preenche o $searchModel->numero com o valor vindo do POST
            $searchModel->load($this->request->post());
            // Lê o documento do POST; trim tira espaços; (string) evita null
            $documento = trim((string) $this->request->post('documento'));
            // Senão é GET → pesquisa normal do formulário
        } else {
            // Preenche o $searchModel->numero com o valor vindo do URL
            $searchModel->load($this->request->queryParams);
            // Lê o documento do URL
            $documento = trim((string) $this->request->get('documento'));
        }

        // Número do bilhete escrito pelo utilizador, sem espaços
        $numero = trim((string) $searchModel->numero);

        // Bilhete encontrado (começa vazio)
        $bilhete = null;

        $erro = null; // mensagem de erro que irá ser alterada consoante o outcome

        // Só irá passar para a validação se houver um bilhete
        if ($numero !== '') {
            $bilhete = Bilhete::findOne(['numero' => $numero]); //procura o bilhete

            // Erro se: não existe, documento vazio, sem passageiro, ou documento diferente
            if (
                $bilhete == null || $documento === '' || $bilhete->passageiro == null
                || $bilhete->passageiro->numero_documento != $documento
            ) {
                // Mensagem genérica: não revela se o bilhete existe
                $erro = 'Não encontrámos nenhum bilhete com estes dados.';
                $bilhete = null;

                // Só bilhetes pagos podem fazer check-in
            } elseif ($bilhete->estado != Bilhete::ESTADO_PAGO) {
                // Mensagem para cancelados, utilizados ou não pagos
                $erro = 'Este bilhete não permite check-in.';
                $bilhete = null;

                // O voo foi cancelado, o bilhete continua "pago" mas o voo não se realiza
            } elseif ($bilhete->voo->estado == Voo::ESTADO_CANCELADO) {
                $erro = 'Este voo foi cancelado.';
                $bilhete = null;

                // Se ainda NÃO fez check-in, verifica a janela de tempo
            } elseif (!$bilhete->check_in) {
                // Converte a data de partida para segundos (timestamp)
                $partida = strtotime($bilhete->voo->hora_partida_prevista);

                // Antes das 48h → ainda não abriu (48 * 3600 = 48 horas em segundos)
                if (time() < $partida - 48 * 3600) {
                    // Mostra a data em que abre
                    $erro = 'O check-in só abre a ' . date('d/m/Y \à\s H:i', $partida - 48 * 3600) . '.';
                    // Descarta o bilhete
                    $bilhete = null;
                    // Depois de 1h antes da partida → já fechou (3600 = 1 hora)
                } elseif (time() > $partida - 3600) {
                    // Mensagem de fechado
                    $erro = 'O check-in deste voo já fechou.';
                    // Descarta o bilhete
                    $bilhete = null;
                }
            }
        }

        // Grava só se: é POST (confirmou) + bilhete válido + ainda sem check-in
        if ($this->request->isPost && $bilhete != null && !$bilhete->check_in) {
            // Marca o check-in como feito
            $bilhete->check_in = 1;
            // Data do check-in vem do servidor (nunca do formulário)
            $bilhete->data_check_in = date('Y-m-d H:i:s');
            // Grava só estas duas colunas na BD (sem passar pelas rules)
            $bilhete->updateAttributes(['check_in', 'data_check_in']);
        }

        // Se o bilhete é válido e já tem check-in → vai para o cartão de embarque
        if ($bilhete != null && $bilhete->check_in) {
            // Redireciona com nº + documento (a view volta a validar)
            return $this->redirect(['view', 'numero' => $numero, 'documento' => $documento]);
        }

        // Caso contrário → mostra o formulário (ou o ecrã de confirmação)
        return $this->render('index', [
            // Model de pesquisa (para preencher o campo do número)
            'searchModel' => $searchModel,
            // Documento escrito (para preencher o campo e o hidden do POST)
            'documento' => $documento,
            // Bilhete válido → mostra "Confirme os seus dados"; null → mostra o form
            'bilhete' => $bilhete,
            // Mensagem de erro (ou null)
            'erro' => $erro,
        ]);
    }

    // Cartão de embarque: exige nº do bilhete + documento (não basta o id)
    public function actionView($numero, $documento)
    {
        // Tira espaços aos dois valores do URL
        $numero = trim($numero);
        $documento = trim($documento);

        // Procura o bilhete com aquele número
        $bilhete = Bilhete::findOne(['numero' => $numero]);

        // Se não existe, documento vazio, sem passageiro ou documento diferente → 404
        if (
            $bilhete == null || $documento === '' || $bilhete->passageiro == null
            || $bilhete->passageiro->numero_documento != $documento
        ) {
            // 404 em vez de 403: não revela que o bilhete existe
            throw new NotFoundHttpException('Não encontrámos nenhum bilhete com estes dados.');
        }

        // Sem check-in não há cartão → volta ao index para o fazer
        if (!$bilhete->check_in) {
            return $this->redirect(['index', 'CheckinSearch[numero]' => $numero, 'documento' => $documento]);
        }

        $voo = $bilhete->voo;
        $partida = strtotime($voo->hora_partida_prevista);
        $chegada = strtotime($voo->hora_chegada_prevista);
        $iata = fn($a) => $a->codigo_iata ?: $a->codigo;

        // Mostra o cartão de embarque
        return $this->render('view', [
            'model' => $bilhete,
            'voo' => $voo,
            'partida' => $partida,
            'chegada' => $chegada,
            'iata' => $iata

        ]);
    }
}
