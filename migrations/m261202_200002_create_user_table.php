
<?php

use yii\db\Migration;

class m261202_200002_create_user_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%user}}', [

            'id' => $this->primaryKey(),

            'employee_id' => $this->integer()
                ->null()
                ->unique(),

            'username' => $this->string(100)
                ->notNull()
                ->unique(),

            'email' => $this->string(255)
                ->notNull()
                ->unique(),

            'password_hash' => $this->string(255)
                ->notNull(),

            'auth_key' => $this->string(64)
                ->notNull(),

            'status' => $this->smallInteger()
                ->notNull()
                ->defaultValue(10),

            'created_at' => $this->integer()
                ->notNull(),

            'updated_at' => $this->integer()
                ->notNull(),

        ], 'ENGINE=InnoDB');

        $this->addForeignKey(
            'fk-user-employee_id',
            '{{%user}}',
            'employee_id',
            '{{%employee}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropForeignKey(
            'fk-user-employee_id',
            '{{%user}}'
        );

        $this->dropTable('{{%user}}');
    }
}
