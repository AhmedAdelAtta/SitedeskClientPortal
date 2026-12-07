
<?php

use yii\db\Migration;

class m261202_220001_create_client_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%client}}', [
            'id' => $this->primaryKey(),
            'account_manager_id' => $this->integer()->notNull(),
            'company_name' => $this->string(150)->notNull()->unique(),
            'industry' => $this->string(100)->notNull(),
            'country' => $this->string(100)->notNull(),
            'city' => $this->string(100)->notNull(),
            'contact_name' => $this->string(150)->notNull(),
            'contact_position' => $this->string(150),
            'contact_email' => $this->string(255)->notNull(),
            'contact_phone' => $this->string(50),
            'currency' => $this->string(3)->notNull(),
            'client_since' => $this->date()->notNull(),
            'description' => $this->text(),
            'status' => $this->string(20)
                ->notNull()
                ->defaultValue('active'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-client-account_manager',
            '{{%client}}',
            'account_manager_id'
        );

        $this->createIndex(
            'idx-client-status',
            '{{%client}}',
            'status'
        );

        $this->addForeignKey(
            'fk-client-account_manager',
            '{{%client}}',
            'account_manager_id',
            '{{%employee}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropForeignKey(
            'fk-client-account_manager',
            '{{%client}}'
        );

        $this->dropTable('{{%client}}');
    }
}
