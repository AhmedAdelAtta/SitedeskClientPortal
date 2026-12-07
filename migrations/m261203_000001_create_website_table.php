<?php

use yii\db\Migration;

class m261203_000001_create_website_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%website}}', [
            'id' => $this->primaryKey(),
            'client_id' => $this->integer()->notNull(),
            'name' => $this->string(150)->notNull(),
            'production_url' => $this->string(255)
                ->notNull()->unique(),
            'staging_url' => $this->string(255),
            'technology' => $this->string(100)->notNull(),
            'hosting_provider' => $this->string(100)->notNull(),
            'domain_registrar' => $this->string(100),
            'domain_expiry' => $this->date(),
            'launch_date' => $this->date(),
            'description' => $this->text(),
            'status' => $this->string(20)
                ->notNull()
                ->defaultValue('active'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-website-client_id',
            '{{%website}}',
            'client_id'
        );

        $this->createIndex(
            'idx-website-status',
            '{{%website}}',
            'status'
        );

        $this->addForeignKey(
            'fk-website-client_id',
            '{{%website}}',
            'client_id',
            '{{%client}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropForeignKey(
            'fk-website-client_id',
            '{{%website}}'
        );

        $this->dropTable('{{%website}}');
    }
}
