<?php

namespace app\models;

use app\utils\Helpers;
use Yii;

/**
 * User model (skeleton for habits API).
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password
 * @property string $createdAt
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
            [['username', 'email', 'password'], 'required'],
            [['createdAt'], 'safe'],
            [['username', 'email', 'password'], 'string', 'max' => 255],
            [['username'], 'unique'],
            [['email'], 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'createdAt' => 'Created At',
        ];
    }

    public function getAuthTokens()
    {
        return $this->hasMany(AuthToken::class, ['userId' => 'id']);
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
            ->where(['token' => Helpers::hashToken($token)])
            ->andWhere(['>', 'expiresAt', date('Y-m-d H:i:s')])
            ->one();

        return $authToken ? $authToken->user : null;
    }

    public function getId()
    {
        return (string) $this->id;
    }

    public function getAuthKey()
    {
        return hash_hmac('sha256', (string) $this->id, $this->password);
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
        return Yii::$app->security->validatePassword($password, $this->password);
    }
}
