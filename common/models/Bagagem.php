<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "bagagem".
 *
 * @property int $id
 * @property int $bilhete_id
 * @property int $tipo_bagagem_id
 * @property float $peso
 * @property float $preco
 *
 * @property Bilhete $bilhete
 * @property TipoBagagem $tipoBagagem
 */
class Bagagem extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'bagagem';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['bilhete_id', 'tipo_bagagem_id', 'peso', 'preco'], 'required'],
            [['bilhete_id', 'tipo_bagagem_id'], 'integer'],
            [['peso', 'preco'], 'number'],
            ['peso', 'number', 'min' => 0.1, 'tooSmall' => 'O peso tem de ser maior que 0.'],
            ['preco', 'number', 'min' => 0],
            [['bilhete_id'], 'exist', 'skipOnError' => true, 'targetClass' => Bilhete::class, 'targetAttribute' => ['bilhete_id' => 'id']],
            [['tipo_bagagem_id'], 'exist', 'skipOnError' => true, 'targetClass' => TipoBagagem::class, 'targetAttribute' => ['tipo_bagagem_id' => 'id']],

            // Só se pode adicionar bagagem a bilhetes no estado "reservado".
            // 'when': só corre no create. skipOnError: não corre se o 'exist' do bilhete já falhou
            ['bilhete_id', 'validarBilhete', 'skipOnError' => true, 'when' => fn($model) => $model->isNewRecord],
            ['tipo_bagagem_id', 'validarPeso', 'skipOnError' => true, 'when' => fn($model) => $model->isNewRecord],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'bilhete_id' => 'Bilhete',
            'tipo_bagagem_id' => 'Tipo de bagagem',
            'peso' => 'Peso (kg)',
            'preco' => 'Preço',
        ];
    }

    //Definição da nova regra para bagagem
    public function validarBilhete($attribute)
    {
        $bilhete = $this->bilhete;
        if ($bilhete !== null && in_array($bilhete->estado, [Bilhete::ESTADO_PAGO, Bilhete::ESTADO_CANCELADO, Bilhete::ESTADO_UTILIZADO], true)) {
            $this->addError($attribute, 'Não é possível adicionar bagagem a um bilhete já pago ou emitido.');
        }

    }

    public function validarPeso($attribute)
    {
        $tipo_bagagem = $this->tipoBagagem;
        if ($tipo_bagagem !== null && $tipo_bagagem->peso_maximo < $this->peso) {
            $this->addError($attribute, 'Não é possível adicionar um peso superior ao limite definido do tipo de bagagem.');
        }
    }

    /**
     * Gets query for [[Bilhete]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBilhete()
    {
        return $this->hasOne(Bilhete::class, ['id' => 'bilhete_id']);
    }

    /**
     * Gets query for [[TipoBagagem]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTipoBagagem()
    {
        return $this->hasOne(TipoBagagem::class, ['id' => 'tipo_bagagem_id']);
    }

}
