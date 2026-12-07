<?php

use yii\db\Migration;

class m261204_160001_create_support_session_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%support_session}}', [
            'id' => $this->primaryKey(),
            'ticket_id' => $this->integer()->notNull(),
            'requester_id' => $this->integer()->notNull(),
            'developer_id' => $this->integer()->notNull(),
            'offer_sdp' => $this->text(),
            'answer_sdp' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'expires_at' => $this->integer()->notNull(),
            'accepted_at' => $this->integer(),
            'requester_connected_at' => $this->integer(),
            'developer_connected_at' => $this->integer(),
            'connected_at' => $this->integer(),
            'ended_at' => $this->integer(),
            'ended_reason' => $this->string(30),
        ], 'ENGINE=InnoDB');

        $this->createIndex('idx-support-session-ticket-ended', '{{%support_session}}', ['ticket_id', 'ended_at']);
        $this->createIndex('idx-support-session-expiry', '{{%support_session}}', ['expires_at']);

        foreach ([
            'ticket' => ['ticket_id', '{{%ticket}}'],
            'requester' => ['requester_id', '{{%user}}'],
            'developer' => ['developer_id', '{{%user}}'],
        ] as $name => [$column, $table]) {
            $this->addForeignKey('fk-support-session-' . $name, '{{%support_session}}', $column, $table, 'id', 'RESTRICT', 'RESTRICT');
        }
    }

    public function down()
    {
        $this->dropTable('{{%support_session}}');
    }
}
