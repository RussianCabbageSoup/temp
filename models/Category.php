<?php

namespace app\models;

/**
 * This is the model class for table "category".
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $created_at
 *
 * @property Habit[] $habits
 * @property Task[] $tasks
 * @property User $user
 */
class Category extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'category';
    }

    public function rules()
    {
        return [
            [['name'], 'required', 'message' => 'Укажите название категории.'],
            [['user_id'], 'required'],
            [['name'], 'trim'],
            [['user_id'], 'integer'],
            [['created_at'], 'safe'],
            [['name'], 'string', 'min' => 1, 'max' => 255, 'tooShort' => 'Укажите название категории.', 'tooLong' => 'Название категории должно содержать не более 255 символов.'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'name' => 'Name',
            'created_at' => 'Created At',
        ];
    }

    public function getHabits()
    {
        return $this->hasMany(Habit::class, ['category_id' => 'id']);
    }

    public function getTasks()
    {
        return $this->hasMany(Task::class, ['category_id' => 'id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
