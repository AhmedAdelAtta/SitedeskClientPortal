
<?php

use yii\db\Migration;

class m261202_000001_create_department_table extends Migration
{
    public function up()
    {
        $this->createTable('{{%department}}', [
            'id' => $this->primaryKey(),

            'name' => $this->string(100)->notNull()->unique(),

            'description' => $this->text(),

            'created_at' => $this->integer()->notNull(),

            'updated_at' => $this->integer()->notNull(),
        ], 'ENGINE=InnoDB');
    }

    public function down()
    {
        $this->dropTable('{{%department}}');
    }
}
