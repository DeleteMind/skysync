<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;

/**
 * UserSearch represents the model behind the search form of `common\models\User`.
 */
class UserSearch extends User
{
    // Novo atributo safe
    public $role_name;

    /**
     * {@inheritdoc}
     */
    public function rules() : array
    {
        return [
            [['id', 'status', 'created_at', 'updated_at'], 'integer'],
            [['username', 'auth_key', 'password_hash', 'password_reset_token', 'email', 'verification_token', 'role_name'], 'safe'],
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
        // Junta a tabela auth_assignment (relação getAssignments() do User.php)
        // e exclui os utilizadores com status deleted
        $query = User::find()
            ->joinWith('assignments')
            ->where(['!=', 'user.status', User::STATUS_DELETED]);
        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        // Permite ordenar pelo cargo (coluna item_name da tabela auth_assignment)
        // role_name é o 'attribute' da coluna "Cargos" no index
        $dataProvider->sort->attributes['role_name'] = // role_name que aparece no index
            [
                'asc' => ['auth_assignment.item_name' => SORT_ASC],
                'desc' => ['auth_assignment.item_name' => SORT_DESC],
            ];

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }



        // grid filtering conditions
        $query->andFilterWhere([
            'user.id' => $this->id,
            'user.status' => $this->status,
            'user.created_at' => $this->created_at,
            'user.updated_at' => $this->updated_at,
            // valor que vem diretamente da base de dados 
            'auth_assignment.item_name' => $this->role_name,
        ]);

        $query->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'auth_key', $this->auth_key])
            ->andFilterWhere(['like', 'password_hash', $this->password_hash])
            ->andFilterWhere(['like', 'password_reset_token', $this->password_reset_token])
            ->andFilterWhere(['like', 'email', $this->email])
            ->andFilterWhere(['like', 'verification_token', $this->verification_token]);


        return $dataProvider;
    }
}
