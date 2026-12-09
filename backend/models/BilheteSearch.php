<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Bilhete;

/**
 * BilheteSearch represents the model behind the search form of `common\models\Bilhete`.
 */
class BilheteSearch extends Bilhete
{
    //Acrescenta os atributos para haver a referência
    public $passageiro_nome;
    public $voo_numero;
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'passageiro_id', 'voo_id', 'check_in'], 'integer'],
            [['numero', 'estado', 'data_compra', 'data_check_in'], 'safe'],
            [['preco_total'], 'number'],
            [['passageiro_nome', 'voo_numero', 'check_in'], 'safe'] //aqui definimos as regras. Deixar o load() preencher a caixa com o que se escreve
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        //vai fazer a query com a relaçao do passageiro e voo
        $query = Bilhete::find()->joinWith(['passageiro', 'voo']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        //Ordenar e filtrar

        $dataProvider->sort->attributes['passageiro_nome'] = [ // variavel declarada a cima $passageiro_nome
            'asc'  => ['passageiro.nome' => SORT_ASC],
            'desc' => ['passageiro.nome' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['voo_numero'] = [
            'asc'  => ['voo.numero' => SORT_ASC],
            'desc' => ['voo.numero' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['check_in'] = [ // 'check_in' é o que aparece no index nos attribute:
                'asc' => ['bilhete.check_in' => SORT_ASC], // 'bilhete.check_in' é tabela mais a coluna
                'desc' => ['bilhete.check_in' => SORT_DESC],
            ];

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'bilhete.id' => $this->id,
            'bilhete.passageiro_id' => $this->passageiro_id,
            'bilhete.voo_id' => $this->voo_id,
            'bilhete.preco_total' => $this->preco_total,
            'bilhete.check_in' => $this->check_in,
            'bilhete.data_compra' => $this->data_compra,
            'bilhete.data_check_in' => $this->data_check_in,
        ]);

        $query->andFilterWhere(['like', 'bilhete.numero', $this->numero])
            ->andFilterWhere(['like', 'bilhete.estado', $this->estado])
            ->andFilterWhere(['like', 'passageiro.nome', $this->passageiro_nome])
            ->andFilterWhere(['like', 'voo.numero', $this->voo_numero]);


        return $dataProvider;
    }
}
