<?php

namespace common\models;

//instalar o phpMQTT através do compando (composer require bluerhinos/phpmqtt=@dev)
use Bluerhinos\phpMQTT;
use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "voo".
 *
 * @property int $id
 * @property string $numero
 * @property int $aviao_id
 * @property int $aeroporto_origem_id
 * @property int $aeroporto_destino_id
 * @property string|null $hora_partida
 * @property string|null $hora_chegada
 * @property string $hora_partida_prevista
 * @property string $hora_chegada_prevista
 * @property float $preco_base
 * @property string $estado
 * @property string|null $porta_embarque
 *
 * @property Aeroporto $aeroportoDestino
 * @property Aeroporto $aeroportoOrigem
 * @property Aviao $aviao
 * @property Bilhete[] $bilhetes
 * @property Escala[] $escalas
 */
class Voo extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_AGENDADO = 'agendado';
    const ESTADO_PARTIU = 'partiu';
    const ESTADO_ATERROU = 'aterrou';
    const ESTADO_ATRASADO = 'atrasado';
    const ESTADO_CANCELADO = 'cancelado';
    const ESTADO_EMBARQUE = 'embarque';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'voo';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['porta_embarque'], 'default', 'value' => null],
            [['estado'], 'default', 'value' => 'agendado'],
            [['numero', 'aviao_id', 'aeroporto_origem_id', 'aeroporto_destino_id', 'hora_partida', 'hora_chegada',
                'hora_partida_prevista', 'hora_chegada_prevista', 'preco_base'], 'required'],
            [['aviao_id', 'aeroporto_origem_id', 'aeroporto_destino_id'], 'integer'],
            [['hora_partida', 'hora_chegada', 'hora_partida_prevista', 'hora_chegada_prevista'], 'safe'],
            [['preco_base'], 'number', 'min' => 0],
            [['estado'], 'string'],
            [['numero'], 'string', 'max' => 10],
            [['porta_embarque'], 'string', 'max' => 5],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['aeroporto_destino_id'], 'exist', 'skipOnError' => true, 'targetClass' => Aeroporto::class, 'targetAttribute' => ['aeroporto_destino_id' => 'id']],
            [['aeroporto_origem_id'], 'exist', 'skipOnError' => true, 'targetClass' => Aeroporto::class, 'targetAttribute' => ['aeroporto_origem_id' => 'id']],
            [['aviao_id'], 'exist', 'skipOnError' => true, 'targetClass' => Aviao::class, 'targetAttribute' => ['aviao_id' => 'id']],
            ['aeroporto_destino_id', 'compare', 'compareAttribute' => 'aeroporto_origem_id', 'operator' => '!=',
                'message' => 'O destino tem de ser diferente da origem.'],
            // a chegada tem de ser depois da partida mas pode ser no mesmo dia
            ['hora_chegada', 'validarChegada'],
        ];
    }


    // metodo usado nas rules para comparar a hora de chegada e partida
    public function validarChegada()
    {
        // a chegada tem de ser depois da partida, strtotime converte a data num numero em segundos
        if (strtotime($this->hora_chegada) <= strtotime($this->hora_partida)) {
            $this->addError('hora_chegada', 'A hora de chegada tem de ser depois da hora de partida');
        }

        // a chegada prevista tem de ser depois da partida prevista
        if (strtotime($this->hora_chegada_prevista) <= strtotime($this->hora_partida_prevista)) {
            $this->addError('hora_chegada_prevista', 'A hora chegada prevista tem de ser depois da hora de partida prevista');
        }

        // a partida prevista não pode ser antes da partida real
        if (strtotime($this->hora_partida_prevista) < strtotime($this->hora_partida)) {
            $this->addError('hora_partida_prevista', 'A partida prevista não pode ser antes da partida real');
        }

        // a chegada prevista não pode ser antes da chegada real
        if (strtotime($this->hora_chegada_prevista) < strtotime($this->hora_chegada)) {
            $this->addError('hora_chegada_prevista', 'A chegada prevista não pode ser antes da chegada real');
        }
    }


    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'numero' => 'Numero',
            'aviao_id' => 'Aviao ID',
            'aeroporto_origem_id' => 'Aeroporto Origem ID',
            'aeroporto_destino_id' => 'Aeroporto Destino ID',
            'hora_partida' => 'Hora Partida',
            'hora_chegada' => 'Hora Chegada',
            'hora_partida_prevista' => 'Hora Partida Prevista',
            'hora_chegada_prevista' => 'Hora Chegada Prevista',
            'preco_base' => 'Preco Base',
            'estado' => 'Estado',
            'porta_embarque' => 'Porta Embarque',
        ];
    }

    /**
     * Gets query for [[AeroportoDestino]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAeroportoDestino()
    {
        return $this->hasOne(Aeroporto::class, ['id' => 'aeroporto_destino_id']);
    }

    /**
     * Gets query for [[AeroportoOrigem]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAeroportoOrigem()
    {
        return $this->hasOne(Aeroporto::class, ['id' => 'aeroporto_origem_id']);
    }

    /**
     * Gets query for [[Aviao]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAviao()
    {
        return $this->hasOne(Aviao::class, ['id' => 'aviao_id']);
    }

    /**
     * Gets query for [[Bilhetes]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBilhetes()
    {
        return $this->hasMany(Bilhete::class, ['voo_id' => 'id']);
    }

    /**
     * Gets query for [[Escalas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEscalas()
    {
        // para encontrar todas as escalas deste voo, vai a tabela escala e traz todas as linhas
        // cujo o 'voo_id' seja igual ao 'id' do voo
        return $this->hasMany(Escala::class, ['voo_id' => 'id'])->orderBy('ordem');
    }


    /**
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_AGENDADO => 'agendado',
            self::ESTADO_EMBARQUE => 'embarque',
            self::ESTADO_PARTIU => 'partiu',
            self::ESTADO_ATERROU => 'aterrou',
            self::ESTADO_ATRASADO => 'atrasado',
            self::ESTADO_CANCELADO => 'cancelado',
        ];
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        return self::optsEstado()[$this->estado];
    }

    /**
     * @return bool
     */
    public function isEstadoAgendado()
    {
        return $this->estado === self::ESTADO_AGENDADO;
    }

    public function setEstadoToAgendado()
    {
        $this->estado = self::ESTADO_AGENDADO;
    }

    /**
     * @return bool
     */
    public function isEstadoPartiu()
    {
        return $this->estado === self::ESTADO_PARTIU;
    }

    public function setEstadoToPartiu()
    {
        $this->estado = self::ESTADO_PARTIU;
    }

    /**
     * @return bool
     */
    public function isEstadoAterrou()
    {
        return $this->estado === self::ESTADO_ATERROU;
    }

    public function setEstadoToAterrou()
    {
        $this->estado = self::ESTADO_ATERROU;
    }

    /**
     * @return bool
     */
    public function isEstadoAtrasado()
    {
        return $this->estado === self::ESTADO_ATRASADO;
    }

    public function setEstadoToAtrasado()
    {
        $this->estado = self::ESTADO_ATRASADO;
    }

    /**
     * @return bool
     */
    public function isEstadoCancelado()
    {
        return $this->estado === self::ESTADO_CANCELADO;
    }

    public function setEstadoToCancelado()
    {
        $this->estado = self::ESTADO_CANCELADO;
    }

    public static function getVoosCount() : int
    {
        // SELECT COUNT(*) FROM voo
        return self::find()->count() ? self::find()->count()  : 0;
    }

    /*
    public static function getVoos()
    {
        return self::find()->all();
    }*/

    public static function getVoosFiltro ($data, $estado)
    {
        return self::find() // self é a mesma coisa que fazer SELECT * FROM
            ->andFilterWhere([ // WHERE
                'DATE(hora_partida)' => $data,
                'estado' => $estado,
            ])
            ->all();
        // andFilterWhere permite que um dos resultados seja null
    }


    // Conta a escalas de um voo
    public function getEscalasCount ()
    {
        //também poderia ser return $this->getEscalas()->count();
        return count($this->escalas);
    }


    // Frontend

    // Cor e texto do badge do estado do voo
    public function getBadge()
    {
        if ($this->estado == self::ESTADO_PARTIU) {
            $badge = ['ok', 'Partiu'];
        } elseif ($this->estado == self::ESTADO_ATERROU) {
            $badge = ['', 'Aterrou'];
        } elseif ($this->estado == self::ESTADO_ATRASADO) {
            $badge = ['warn', 'Atrasado'];
        } elseif ($this->estado == self::ESTADO_CANCELADO) {
            $badge = ['danger', 'Cancelado'];
        } elseif ($this->estado == self::ESTADO_EMBARQUE) {
            $badge = ['info live', 'Embarque'];
        } else {
            $badge = ['info', 'Agendado'];
        }

        return $badge;
    }

    //Estados para o Voo Controller - utilizado no index + view do frontend
    public static function estados()
    {
        return [
            self::ESTADO_AGENDADO  => ['info', 'Agendado'],
            self::ESTADO_EMBARQUE  => ['info live', 'Embarque'],
            self::ESTADO_PARTIU    => ['ok', 'Partiu'],
            self::ESTADO_ATERROU   => ['', 'Aterrou'],
            self::ESTADO_ATRASADO  => ['warn', 'Atrasado'],
            self::ESTADO_CANCELADO => ['danger', 'Cancelado'],
        ];
    }

    public function verificarCapacidadeLugares()
    {
        //Verifica se tem um avião atribuído
        if (!$this->aviao)
        {
            return null;
        }

        //Verifica todos os bilhetes comprados e se há lugares disponíveis para novas compras de bilhetes
        $lugaresVendidos = $this->getBilhetes()
            ->andWhere(['!=', 'estado', Bilhete::ESTADO_CANCELADO])
            ->count();

        //Atualização do valor da capacidade de lugares
        return $this->aviao->capacidade - $lugaresVendidos;
    }

   //Verifica se um voo pode estar à venda
    public function VooParaVenda(): bool
    {
        // Só está à venda se estiver agendado ou atrasado
        if ($this->estado != self::ESTADO_AGENDADO && $this->estado != self::ESTADO_ATRASADO) {
            return false;
        }

        // Se já passou a hora de partida, não está à venda
        if (strtotime($this->hora_partida_prevista) <= time()) {
            return false;
        }

        $lugares = $this->verificarCapacidadeLugares();
        if ($lugares !== null && $lugares <= 0) {
            return false;
        }

        //Passou em todas as verificações
        return true;
    }


    // gera o número do voo, código da companhia + 4 dígitos (ex: TP1003)
    public function gerarNumero(): ?string      // devolve string ou ?null
    {

        if ($this->aviao) {
            // o voo tem avião portanto vai buscar a companhia desse avião, voo -> Avião -> Companhia, de acordo com a bd para ir pra companhia aerea
            $companhia = $this->aviao->companhiaAerea;
        } else {
            // o voo não tem avião portanto não há companhia
            $companhia = null;
        }

        // sem avião ou sem código não dá para gerar
        if (!$companhia || empty($companhia->codigo)) {
            return null;
        }


        // vai buscar o codigo e coloca em maiusculas
        $prefixo = strtoupper(trim($companhia->codigo));

        // obtem a ultima referencia registada nesta companhia
        $ultimoNumero = self::find()
            ->select('numero')
            ->where(['like', 'numero', $prefixo . '%', false])      // só os numeros que comecam, por exemplo 'TP..'
            ->orderBy(['id' => SORT_DESC])
            ->scalar();                                      // devolve só o primeiro valor, ou seja, o mais recente


        // tira o código da companhia do início e soma 1, se ainda não houver nenhum começa no 1000
        if ($ultimoNumero) {
            $proximoNumero = (int) substr($ultimoNumero, strlen($prefixo)) + 1;
        } else {
            $proximoNumero = 1000;
        }

        // máximo de 4 dígitos, depois do 9999 volta ao 1000
        if ($proximoNumero > 9999) {
            $proximoNumero = 1000;
        }

        return $prefixo . $proximoNumero;
    }

    //Funções para notificar os clientes de alterações nos voos
    // afterSave: corre automaticamente depois de qualquer save() com sucesso

    public function afterSave($insert, $changedAttributes)
    {
        // chama o afterSave original para os eventos do Yii continuarem a funcionar
        parent::afterSave($insert, $changedAttributes);

        //obter os dados do registo em causa
        //ou seja, um voo que sofreu alteração
        $id = $this->id;
        $numero = $this->numero;
        $aviao = $this->aviao->matricula;
        $aeroporto_origem = $this->aeroportoOrigem->nome;
        $aeroporto_destino = $this->aeroportoDestino->nome;
        $hora_partida_prevista = $this->hora_partida_prevista;
        $hora_chegada_prevista = $this->hora_chegada_prevista;
        $porta_embarque = $this->porta_embarque;
        $estado = $this->estado;
        //exclui-se o preço pois os preços não sofrem alterações

        //Criar um objeto com uma classe genérica para o JSON
        $myObj = new \stdClass();

        //o id irá ser usadao na app para filtrar: só notifica quem tem bilhetes neste voo
        $myObj->id = $id;
        $myObj->numero = $numero;
        $myObj->aviao = $aviao;
        $myObj->aeroportoOrigem = $aeroporto_origem;
        $myObj->aeroportoChegada = $aeroporto_destino;
        $myObj->horaPartida = $hora_partida_prevista;
        $myObj->horaChegada = $hora_chegada_prevista;
        $myObj->portaEmbarque = $porta_embarque;
        $myObj->estado = $estado;
        $myJSON = json_encode($myObj);

        //apenas notifica para a ação update dos voos se houver alguma alteração
        // $insert = true quando é um voo novo (ainda sem bilhetes, ninguém a notificar)
        // $changedAttributes vem vazio quando se faz save() sem mudar nada
        if (!$insert && !empty($changedAttributes))
            $this->FazPublishNoMosquitto("VOO_UPDATED", $myJSON);

    }

    // afterDelete: corre automaticamente depois de o registo ser apagado da BD
    public function afterDelete()
    {
        parent::afterDelete();

        //o registo já não existe na BD, mas o objeto ainda tem os valores em memória
        $voo_numero = $this->numero; //interessa ao cliente ver o voo

        //necessário para a app filtrar
        $voo_id = $this->id;

        $myObj = new \stdClass();
        $myObj->id = $voo_id;

        //interessa ao cliente ver o número do voo
        $myObj->numero = $voo_numero;
        $myJson = json_encode($myObj);

        $this->FazPublishNoMosquitto("VOO_DELETED", $myJson);
    }

    //Publica uma mensagem no broker Mosquitto
    //$canal = tópico onde se publica | $msg = JSON com os dados do voo
    public function FazPublishNoMosquitto($canal, $msg)
    {
        //Define- se o broker
        //Alterar para o número do servidor
        $server = "127.0.0.1";
        $port = 1883;
        $username = "";
        $password = "";
        $client_id = "phpMQTT-publisher-" . uniqid(); // define o unique id para evitar dois publishers com o mesmo id

        $mqtt = new phpMQTT($server, $port, $client_id);

        try {
            if ($mqtt->connect(true, null, $username, $password)) {
                $mqtt->publish($canal, $msg, 0);
                $mqtt->close();
            }
        } catch (\Throwable $e) {
            Yii::error('Mosquitto indisponível: ' . $e->getMessage());
        }
    }
}
