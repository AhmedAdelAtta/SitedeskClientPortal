<?php

use yii\db\Migration;

class m261203_010001_create_client_user_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%client_user}}', [
            'id' => $this->primaryKey(),

            'client_id' => $this->integer()->notNull(),

            'user_id' => $this->integer()
                ->notNull()->unique(),

            'job_title' => $this->string(150),

            'can_approve' => $this->boolean()
                ->notNull()->defaultValue(false),

            'created_at' => $this->integer()->notNull(),
        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-client_user-client_id',
            '{{%client_user}}',
            'client_id'
        );

        $this->addForeignKey(
            'fk-client_user-client_id',
            '{{%client_user}}',
            'client_id',
            '{{%client}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-client_user-user_id',
            '{{%client_user}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropForeignKey(
            'fk-client_user-user_id',
            '{{%client_user}}'
        );

        $this->dropForeignKey(
            'fk-client_user-client_id',
            '{{%client_user}}'
        );

        $this->dropTable('{{%client_user}}');
    }
}
