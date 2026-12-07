<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;

/**
 * Model class for the employee table.
 *
 * @property int $id
 * @property int $department_id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $position
 * @property string $hire_date
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Department $department
 * @property string $fullName
 */
class Employee extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'employee';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [
                ['first_name', 'last_name', 'email', 'position'],
                'trim'
            ],

            [
                [
                    'department_id',
                    'first_name',
                    'last_name',
                    'email',
                    'position',
                    'hire_date'
                ],
                'required'
            ],

            [['department_id'], 'integer'],

            [['hire_date'], 'date', 'format' => 'php:Y-m-d'],

            [['first_name', 'last_name'], 'string', 'max' => 100],

            [['email'], 'string', 'max' => 255],

            [['email'], 'email'],

            [['email'], 'unique'],

            [['position'], 'string', 'max' => 150],

            [
                ['department_id'],
                'exist',
                'skipOnError' => true,
                'targetClass' => Department::class,
                'targetAttribute' => [
                    'department_id' => 'id'
                ]
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'department_id' => 'Department',
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'email' => 'Email Address',
            'position' => 'Position',
            'hire_date' => 'Joining Date',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function getDepartment()
    {
        return $this->hasOne(
            Department::class,
            ['id' => 'department_id']
        );
    }

    public function getFullName()
    {
        return $this->first_name . ' ' . $this->last_name;
    }
}
