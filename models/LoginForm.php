<?php

namespace app\models;

use Yii;
use yii\base\Model;

class LoginForm extends Model
{
    public $username;

    public $password;

    public $rememberMe = false;

    private $_user = false;

    /**
     * Validation rules.
     */
    public function rules()
    {
        return [
            [['username'], 'trim'],

            [['username', 'password'], 'required'],

            ['rememberMe', 'boolean'],

            ['password', 'validatePassword'],
        ];
    }

    /**
     * Attribute labels.
     */
    public function attributeLabels()
    {
        return [
            'username' => 'Username',
            'password' => 'Password',
            'rememberMe' => 'Remember me',
        ];
    }

    /**
     * Validates the submitted password.
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {

            $user = $this->getUser();

            if (
                !$user ||
                !$user->validatePassword($this->password)
            ) {
                $this->addError(
                    $attribute,
                    'Incorrect username or password.'
                );
            }
        }
    }

    /**
     * Authenticates the user.
     */
    public function login()
    {
        if ($this->validate()) {

            return Yii::$app->user->login(
                $this->getUser(),
                0
            );
        }

        return false;
    }

    /**
     * Finds the active user by username.
     *
     * @return User|null
     */
    public function getUser()
    {
        if ($this->_user === false) {

            $this->_user = User::findByUsername(
                $this->username
            );
        }

        return $this->_user;
    }
}
