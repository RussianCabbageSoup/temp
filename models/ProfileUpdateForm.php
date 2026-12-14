<?php

namespace app\models;

use Yii;
use yii\base\Model;

class ProfileUpdateForm extends Model
{
    public $username;
    public $email;
    public $currentPassword;
    public $newPassword;

    /** @var User */
    private $user;

    /** @var array<string,bool> */
    private $provided = [];

    public function __construct(User $user, $config = [])
    {
        $this->user = $user;
        parent::__construct($config);
    }

    public function load($data, $formName = null)
    {
        $scope = $formName === '' ? $data : ($data[$formName] ?? []);
        if (is_array($scope)) {
            foreach (['username', 'email', 'currentPassword', 'newPassword'] as $field) {
                if (array_key_exists($field, $scope)) {
                    $this->provided[$field] = true;
                }
            }
        }

        return parent::load($data, $formName);
    }

    public function rules()
    {
        return [
            [['username', 'email', 'currentPassword', 'newPassword'], 'trim'],

            ['username', 'string', 'min' => 1, 'max' => 255, 'tooShort' => 'Укажите имя пользователя.', 'skipOnEmpty' => false, 'when' => function ($model) { return $model->isProvided('username'); }],
            ['username', 'match', 'pattern' => '/^[A-Za-z0-9]+$/', 'message' => 'Имя пользователя может содержать только латинские буквы и цифры.', 'when' => function ($model) { return $model->isProvided('username'); }],
            ['username', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'username', 'filter' => function ($query) {
                $query->andWhere(['not', ['id' => $this->user->id]]);
            }, 'when' => function ($model) { return $model->isProvided('username') && $model->username !== ''; }],

            ['email', 'string', 'min' => 1, 'max' => 255, 'tooShort' => 'Укажите email.', 'skipOnEmpty' => false, 'when' => function ($model) { return $model->isProvided('email'); }],
            ['email', 'email', 'when' => function ($model) { return $model->isProvided('email'); }],
            ['email', 'unique', 'targetClass' => User::class, 'targetAttribute' => 'email', 'filter' => function ($query) {
                $query->andWhere(['not', ['id' => $this->user->id]]);
            }, 'when' => function ($model) { return $model->isProvided('email') && $model->email !== ''; }],

            ['newPassword', 'string', 'min' => 6, 'skipOnEmpty' => false, 'when' => function ($model) { return $model->isProvided('newPassword'); }],
            ['newPassword', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z0-9]+$/', 'message' => 'Пароль должен содержать только латинские буквы и цифры и включать хотя бы одну букву и одну цифру.', 'when' => function ($model) { return $model->isProvided('newPassword'); }],

            ['currentPassword', 'string', 'skipOnEmpty' => true],
            ['currentPassword', 'validateCurrentPassword', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'username' => 'Имя пользователя',
            'email' => 'Электронная почта',
            'currentPassword' => 'Текущий пароль',
            'newPassword' => 'Новый пароль',
        ];
    }

    public function isProvided(string $field): bool
    {
        return !empty($this->provided[$field]);
    }

    public function hasChanges(): bool
    {
        return $this->isProvided('username')
            || $this->isProvided('email')
            || $this->isProvided('newPassword');
    }

    public function validateCurrentPassword($attribute)
    {
        if ($this->hasErrors()) {
            return;
        }

        if (!$this->hasChanges()) {
            return;
        }

        $currentPassword = is_string($this->currentPassword) ? trim($this->currentPassword) : $this->currentPassword;
        if (!is_string($currentPassword) || $currentPassword === '') {
            $this->addError($attribute, 'Укажите текущий пароль.');
            return;
        }

        if (!$this->user->validatePassword($currentPassword)) {
            $this->addError($attribute, 'Неверный текущий пароль.');
        }
    }

    public function update(): ?User
    {
        if (!$this->validate()) {
            return null;
        }

        if (!$this->hasChanges()) {
            $this->addError('request', 'Не переданы данные для обновления.');
            return null;
        }

        if ($this->isProvided('username')) {
            $this->user->username = $this->username;
        }

        if ($this->isProvided('email')) {
            $this->user->email = $this->email;
        }

        if ($this->isProvided('newPassword')) {
            $this->user->password_hash = Yii::$app->security->generatePasswordHash($this->newPassword);
        }

        if (!$this->user->save()) {
            $this->addErrors($this->user->getErrors());
            return null;
        }

        return $this->user;
    }
}
