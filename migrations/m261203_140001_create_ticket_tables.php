<?php

use yii\db\Migration;

class m261203_140001_create_ticket_tables extends Migration
{
    public function up()
    {
        $this->createIndex(
            'uq-website-id-client',
            '{{%website}}',
            ['id', 'client_id'],
            true
        );

        $this->createTable('{{%ticket}}', [
            'id' => $this->primaryKey(),

            'client_id' => $this->integer()->notNull(),

            'website_id' => $this->integer()->notNull(),

            'created_by' => $this->integer()->notNull(),

            'assigned_to' => $this->integer(),

            'subject' => $this->string(200)->notNull(),

            'description' => $this->text()->notNull(),

            'priority' => $this->string(20)
                ->notNull()->defaultValue('medium'),

            'status' => $this->string(30)
                ->notNull()->defaultValue('open'),

            'version' => $this->integer()
                ->notNull()->defaultValue(0),

            'resolved_at' => $this->integer(),

            'closed_at' => $this->integer(),

            'created_at' => $this->integer()->notNull(),

            'updated_at' => $this->integer()->notNull(),

        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-ticket-client-status',
            '{{%ticket}}',
            ['client_id', 'status']
        );

        $this->createIndex(
            'idx-ticket-assigned-status',
            '{{%ticket}}',
            ['assigned_to', 'status']
        );

        $this->addForeignKey(
            'fk-ticket-client',
            '{{%ticket}}',
            'client_id',
            '{{%client}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-ticket-website-client',
            '{{%ticket}}',
            ['website_id', 'client_id'],
            '{{%website}}',
            ['id', 'client_id'],
            'RESTRICT',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-ticket-created-by',
            '{{%ticket}}',
            'created_by',
            '{{%user}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-ticket-assigned-to',
            '{{%ticket}}',
            'assigned_to',
            '{{%user}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->createTable('{{%ticket_activity}}', [
            'id' => $this->primaryKey(),

            'ticket_id' => $this->integer()->notNull(),

            'user_id' => $this->integer()->notNull(),

            'action' => $this->string(50)->notNull(),

            'description' => $this->text()->notNull(),

            'created_at' => $this->integer()->notNull(),

        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-ticket_activity-ticket',
            '{{%ticket_activity}}',
            ['ticket_id', 'created_at']
        );

        $this->addForeignKey(
            'fk-ticket_activity-ticket',
            '{{%ticket_activity}}',
            'ticket_id',
            '{{%ticket}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );

        $this->addForeignKey(
            'fk-ticket_activity-user',
            '{{%ticket_activity}}',
            'user_id',
            '{{%user}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );
    }

    public function down()
    {
        $this->dropTable('{{%ticket_activity}}');

        $this->dropTable('{{%ticket}}');

        $this->dropIndex(
            'uq-website-id-client',
            '{{%website}}'
        );
    }
}
