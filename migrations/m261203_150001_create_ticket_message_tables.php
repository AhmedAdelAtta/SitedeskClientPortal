<?php

use yii\db\Migration;

class m261203_150001_create_ticket_message_tables extends Migration
{
    public function up()
    {
        $this->addColumn(
            '{{%ticket}}',
            'first_response_due_at',
            $this->integer()
        );

        $this->addColumn(
            '{{%ticket}}',
            'first_response_at',
            $this->integer()
        );

        $this->createTable('{{%ticket_message}}', [
            'id' => $this->primaryKey(),

            'ticket_id' => $this->integer()->notNull(),

            'author_id' => $this->integer()->notNull(),

            'author_name' => $this->string(150)->notNull(),

            'author_type' => $this->string(20)->notNull(),

            'body' => $this->text()->notNull(),

            'visibility' => $this->string(20)
                ->notNull()->defaultValue('public'),

            'attachment_name' => $this->string(255),

            'attachment_key' => $this->string(64)->unique(),

            'attachment_size' => $this->integer(),

            'created_at' => $this->integer()->notNull(),

        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-ticket-message-visibility',
            '{{%ticket_message}}',
            ['ticket_id', 'visibility', 'id']
        );

        $this->addForeignKey(
            'fk-ticket-message-ticket',
            '{{%ticket_message}}',
            'ticket_id',
            '{{%ticket}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-ticket-message-author',
            '{{%ticket_message}}',
            'author_id',
            '{{%user}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->createTable('{{%ticket_message_read}}', [
            'message_id' => $this->integer()->notNull(),

            'user_id' => $this->integer()->notNull(),

            'read_at' => $this->integer()->notNull(),

            'PRIMARY KEY (message_id, user_id)',

        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-ticket-message-read-user',
            '{{%ticket_message_read}}',
            'user_id'
        );

        $this->addForeignKey(
            'fk-message-read-message',
            '{{%ticket_message_read}}',
            'message_id',
            '{{%ticket_message}}',
            'id',
            'CASCADE',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-message-read-user',
            '{{%ticket_message_read}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'RESTRICT'
        );
    }

    public function down()
    {
        $this->dropTable('{{%ticket_message_read}}');

        $this->dropTable('{{%ticket_message}}');

        $this->dropColumn(
            '{{%ticket}}',
            'first_response_at'
        );

        $this->dropColumn(
            '{{%ticket}}',
            'first_response_due_at'
        );
    }
}
