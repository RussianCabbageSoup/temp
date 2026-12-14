<?php

namespace app\models;

/**
 * This is the model class for table "auth_token".
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string $expires_at
 * @property string $created_at
 *
 * @property User $user
 */
class AuthToken extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'auth_token';
    }

    public function rules()
    {
        return [
            [['user_id', 'token_hash', 'expires_at'], 'required'],
            [['user_id'], 'integer'],
            [['expires_at', 'created_at'], 'safe'],
            [['token_hash'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'token_hash' => 'Token Hash',
            'expires_at' => 'Expires At',
            'created_at' => 'Created At',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
