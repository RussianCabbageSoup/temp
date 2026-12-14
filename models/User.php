<?php

namespace app\models;

use app\utils\Helpers;
use Yii;

/**
 * This is the model class for table "user".
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password_hash
 * @property int $is_admin
 * @property string $created_at
 *
 * @property AuthToken[] $authTokens
 * @property Category[] $categories
 * @property Habit[] $habits
 * @property Task[] $tasks
 */
class User extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    public static function tableName()
    {
        return 'user';
    }

    public function rules()
    {
        return [
            [['username', 'email', 'password_hash'], 'required'],
            [['is_admin'], 'integer'],
            [['is_admin'], 'default', 'value' => 0],
            [['created_at'], 'safe'],
            [['username', 'email', 'password_hash'], 'string', 'max' => 255],
            [['username'], 'unique'],
            [['email'], 'unique'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'password_hash' => 'Password Hash',
            'is_admin' => 'Is Admin',
            'created_at' => 'Created At',
        ];
    }

    public function getAuthTokens()
    {
        return $this->hasMany(AuthToken::class, ['user_id' => 'id']);
    }

    public function getCategories()
    {
        return $this->hasMany(Category::class, ['user_id' => 'id']);
    }

    public function getHabits()
    {
        return $this->hasMany(Habit::class, ['user_id' => 'id']);
    }

    public function getTasks()
    {
        return $this->hasMany(Task::class, ['user_id' => 'id']);
    }

    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        $token = (string) $token;
        if ($token === '') {
            return null;
        }

        $authToken = AuthToken::find()
            ->where(['token_hash' => Helpers::hashToken($token)])
            ->andWhere(['>', 'expires_at', date('Y-m-d H:i:s')])
            ->one();

        return $authToken ? $authToken->user : null;
    }

    public function getId()
    {
        return (string) $this->id;
    }

    public function getAuthKey()
    {
        return hash_hmac('sha256', (string) $this->id, $this->password_hash);
    }

    public function validateAuthKey($authKey)
    {
        return is_string($authKey)
            && $authKey !== ''
            && hash_equals($this->getAuthKey(), $authKey);
    }

    public static function findByEmail($email)
    {
        return static::findOne(['email' => $email]);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }
}
