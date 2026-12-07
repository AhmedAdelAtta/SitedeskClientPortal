<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;
use yii\behaviors\TimestampBehavior;

/**
 * Database-backed SiteDesk user identity.
 *
 * @property int $id
 * @property int|null $employee_id
 * @property string $username
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property int $status
 * @property int $created_at
 * @property int $updated_at
 * @property Employee|null $employee
 * @property ClientUser|null $clientMembership
 */
class User extends ActiveRecord implements IdentityInterface
{
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 10;

    public static function tableName()
    {
        return 'user';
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
            [['username', 'email'], 'trim'],

            [['username', 'email'], 'required'],

            [['username'], 'string', 'max' => 100],

            [['email'], 'string', 'max' => 255],

            [['email'], 'email'],

            [['username'], 'unique'],

            [['email'], 'unique'],
        ];
    }

    public static function findIdentity($id)
    {
        return static::findOne([
            'id' => $id,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    public static function findIdentityByAccessToken(
        $token,
        $type = null
    ) {
        return null;
    }

    public static function findByUsername($username)
    {
        return static::findOne([
            'username' => trim($username),
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    public function getId()
    {
        return $this->getPrimaryKey();
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey)
    {
        return is_string($authKey)
            && hash_equals($this->auth_key, $authKey);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword(
            $password,
            $this->password_hash
        );
    }

    public function setPassword($password)
    {
        $this->password_hash =
            Yii::$app->security->generatePasswordHash(
                $password
            );
    }

    public function generateAuthKey()
    {
        $this->auth_key =
            Yii::$app->security->generateRandomString(64);
    }

    public function getEmployee()
    {
        return $this->hasOne(
            Employee::class,
            ['id' => 'employee_id']
        );
    }

    public function fields()
    {
        return [
            'id',
            'employee_id',
            'username',
            'email',
            'status',
        ];
    }

    /**
     * Returns the user's external client membership.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClientMembership()
    {
        return $this->hasOne(
            ClientUser::class,
            ['user_id' => 'id']
        );
    }
}
