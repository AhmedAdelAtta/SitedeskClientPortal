
<?php

use yii\db\Migration;

class m261202_144039_create_employee_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%employee}}', [
            'id' => $this->primaryKey(),
            'department_id' => $this->integer()->notNull(),
            'first_name' => $this->string(100)->notNull(),
            'last_name' => $this->string(100)->notNull(),
            'email' => $this->string(255)->notNull()->unique(),
            'position' => $this->string(150)->notNull(),
            'hire_date' => $this->date()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ], 'ENGINE=InnoDB');

        // Index for department lookups.
        $this->createIndex(
            'idx-employee-department_id',
            '{{%employee}}',
            'department_id'
        );

        // Foreign key relationship with department.
        $this->addForeignKey(
            'fk-employee-department_id',
            '{{%employee}}',
            'department_id',
            '{{%department}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function down()
    {
        $this->dropForeignKey(
            'fk-employee-department_id',
            '{{%employee}}'
        );

        $this->dropIndex(
            'idx-employee-department_id',
            '{{%employee}}'
        );

        $this->dropTable('{{%employee}}');
    }
}
