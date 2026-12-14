<?php

namespace app\models;

/**
 * This is the model class for table "habit".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property string $title
 * @property string $description
 * @property string $frequency
 * @property string|null $days_of_week
 * @property string $created_at
 *
 * @property Category $category
 * @property HabitMark[] $habitMarks
 * @property User $user
 */
class Habit extends \yii\db\ActiveRecord
{
    public const FREQUENCY_DAILY = 'daily';
    public const FREQUENCY_WEEKLY = 'weekly';
    public const FREQUENCY_SPECIFIC_DAYS = 'specific_days';

    public static function tableName()
    {
        return 'habit';
    }

    public function rules()
    {
        return [
            [['title', 'description'], 'required', 'message' => 'Укажите значение.'],
            [['user_id'], 'required'],
            [['title', 'description', 'days_of_week'], 'trim'],
            [['user_id', 'category_id'], 'integer'],
            [['description', 'frequency'], 'string'],
            [['created_at'], 'safe'],
            [['title', 'days_of_week'], 'string', 'max' => 255],
            [['frequency'], 'in', 'range' => [self::FREQUENCY_DAILY, self::FREQUENCY_WEEKLY, self::FREQUENCY_SPECIFIC_DAYS], 'message' => 'Недопустимое значение частоты.'],
            [['frequency'], 'default', 'value' => self::FREQUENCY_DAILY],
            [['category_id', 'days_of_week'], 'default', 'value' => null],
            [['days_of_week'], 'required', 'when' => function (self $model) {
                return $model->frequency === self::FREQUENCY_SPECIFIC_DAYS;
            }, 'whenClient' => "function () { return false; }", 'message' => 'Укажите дни недели.'],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id'], 'message' => 'Категория не найдена.'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'category_id' => 'Category ID',
            'title' => 'Title',
            'description' => 'Description',
            'frequency' => 'Frequency',
            'days_of_week' => 'Days Of Week',
            'created_at' => 'Created At',
        ];
    }

    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    public function getHabitMarks()
    {
        return $this->hasMany(HabitMark::class, ['habit_id' => 'id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}