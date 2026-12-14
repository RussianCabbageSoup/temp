<?php

namespace app\models;

use Yii;
use yii\base\Model;

class SignupForm extends Model
{
    public $username;
    public $email;
    public $password;

    public function rules()
    {
        return [
            [['username', 'email', 'password'], 'required'],
            ['username', 'trim'],
            ['username', 'string', 'max' => 255],
            ['username', 'match', 'pattern' => '/^[A-Za-z]+$/', 'message' => 'Username may contain only Latin letters.'],
            ['username', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'username'],
            ['email', 'trim'],
            ['email', 'email'],
            ['email', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'email'],
            ['password', 'string', 'min' => 6],
            ['password', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z0-9]+$/', 'message' => 'Password must contain only Latin letters and digits, and include at least one letter and one digit.'],
        ];
    }

    public function signup()
    {
        if (!$this->validate()) {
            return null;
        }

        $user = new User();
        $user->username = $this->username;
        $user->email = $this->email;
        $user->password_hash = Yii::$app->security->generatePasswordHash($this->password);
        $user->is_admin = 0;

        if (!$user->save()) {
            $this->addErrors($user->getErrors());
            return null;
        }

        return $user;
    }
}
