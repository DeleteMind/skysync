<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "escala".
 *
 * @property int $id
 * @property int $voo_id
 * @property int $aeroporto_id
 * @property int $ordem
 * @property string $hora_chegada
 * @property string $hora_partida
 *
 * @property Aeroporto $aeroporto
 * @property Voo $voo
 */
class Escala extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'escala';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['voo_id', 'aeroporto_id', 'ordem', 'hora_chegada', 'hora_partida'], 'required'],
            [['voo_id', 'aeroporto_id', 'ordem'], 'integer'],
            [['hora_chegada', 'hora_partida'], 'safe'],
            [['voo_id', 'ordem'], 'unique', 'targetAttribute' => ['voo_id', 'ordem']],
            [['aeroporto_id'], 'exist', 'skipOnError' => true, 'targetClass' => Aeroporto::class, 'targetAttribute' => ['aeroporto_id' => 'id']],
            [['voo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Voo::class, 'targetAttribute' => ['voo_id' => 'id']],
            ['ordem', 'integer', 'min' => 1],       // a primeira escala é a 1
            ['ordem', 'validarOrdem'],              // não deixa buracos (1, 2, 5)
            ['hora_partida', 'validarHoras'],       // horas coerentes com o voo
            ['aeroporto_id', 'validarAeroporto'],   // nem na origem, nem no destino
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'voo_id' => 'Voo ID',
            'aeroporto_id' => 'Aeroporto ID',
            'ordem' => 'Ordem',
            'hora_chegada' => 'Hora Chegada',
            'hora_partida' => 'Hora Partida',
        ];
    }

    /**
     * Gets query for [[Aeroporto]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAeroporto()
    {
        return $this->hasOne(Aeroporto::class, ['id' => 'aeroporto_id']);
    }

    /**
     * Gets query for [[Voo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVoo()
    {
        // procura na tabela Voo onde o 'id' seja igual ao 'voo_id' da tabela da escala
        return $this->hasOne(Voo::class, ['id' => 'voo_id']);
    }


    // a ordem não pode deixar buracos: com 2 escalas, a nova só pode ser 1, 2 ou 3
    public function validarOrdem()
    {
        $total = Escala::find()->where(['voo_id' => $this->voo_id])->count();
        if ($this->isNewRecord) {
            $total = $total + 1; // a nova escala ainda não está na BD
        }
        if ($this->ordem > $total) {
            $this->addError('ordem', 'A ordem não pode ser maior que ' . $total . '.');
        }
    }

    public function validarHoras()
    {
        // na escala, o avião primeiro chega e só depois parte
        if (strtotime($this->hora_partida) <= strtotime($this->hora_chegada)) {
            $this->addError('hora_partida', 'A partida da escala tem de ser depois da chegada.');
        }

        // a escala tem de acontecer durante o voo
        if ($this->voo != null) {
            if (strtotime($this->hora_chegada) <= strtotime($this->voo->hora_partida_prevista)) {
                $this->addError('hora_chegada', 'A escala tem de ser depois da partida do voo.');
            }
            if (strtotime($this->hora_partida) >= strtotime($this->voo->hora_chegada_prevista)) {
                $this->addError('hora_partida', 'A escala tem de ser antes da chegada do voo.');
            }
        }
    }

    // a escala tem de ser num aeroporto intermédio
    public function validarAeroporto()
    {
        if ($this->voo != null && ($this->aeroporto_id == $this->voo->aeroporto_origem_id
                || $this->aeroporto_id == $this->voo->aeroporto_destino_id)) {
            $this->addError('aeroporto_id', 'A escala não pode ser no aeroporto de origem nem no de destino.');
        }
    }

}
