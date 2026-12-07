<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property int $client_id
 * @property int $user_id
 * @property string|null $job_title
 * @property bool $can_approve
 * @property int $created_at
 *
 * @property Client $client
 * @property User $user
 */
class ClientUser extends ActiveRecord
{
    public static function tableName()
    {
        return 'client_user';
    }

    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false,
            ],
        ];
    }

    public function rules()
    {
        return [
            [['client_id', 'user_id'], 'required'],

            [['client_id', 'user_id'], 'integer'],

            [['user_id'], 'unique'],

            [['job_title'], 'string', 'max' => 150],

            [['can_approve'], 'boolean'],

            [['can_approve'], 'default', 'value' => false],

            [
                ['client_id'],
                'exist',
                'targetClass' => Client::class,
                'targetAttribute' => ['client_id' => 'id'],
            ],

            [
                ['user_id'],
                'exist',
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
        ];
    }

    public function getClient()
    {
        return $this->hasOne(
            Client::class,
            ['id' => 'client_id']
        );
    }

    public function getUser()
    {
        return $this->hasOne(
            User::class,
            ['id' => 'user_id']
        );
    }
}
