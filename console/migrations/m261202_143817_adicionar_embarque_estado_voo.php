<?php

use yii\db\Migration;

class m261202_143817_adicionar_embarque_estado_voo extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // alter crescenta embarque à lista de estados do voo
        $this->alterColumn(
            '{{%voo}}',
            'estado',
            "ENUM('agendado','embarque','partiu','aterrou','atrasado','cancelado') NOT NULL DEFAULT 'agendado'"
        );
    }

    /**
     * {@inheritdoc}
     */

    // caso queira tirar (php yii migrate/down), retira sempre a ultima atualizacao
    public function safeDown()
    {
        // volta à lista antiga sem embarque
        $this->alterColumn(
            '{{%voo}}',
            'estado',
            "ENUM('agendado','partiu','aterrou','atrasado','cancelado') NOT NULL DEFAULT 'agendado'"
        );
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261202_143817_adicionar_embarque_estado_voo cannot be reverted.\n";

        return false;
    }
    */
}
