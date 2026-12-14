<?php

namespace app\models;

/**
 * This is the model class for table "task".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property string $title
 * @property string $description
 * @property string $due_date
 * @property string $priority
 * @property string $status
 * @property string $created_at
 * @property string|null $completed_at
 *
 * @property Category $category
 * @property User $user
 */
class Task extends \yii\db\ActiveRecord
{
    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    public static function tableName()
    {
        return 'task';
    }

    public function rules()
    {
        return [
            [['title', 'description', 'due_date'], 'required', 'message' => 'Укажите значение.'],
            [['user_id'], 'required'],
            [['title', 'description'], 'trim'],
            [['user_id', 'category_id'], 'integer'],
            [['description', 'priority', 'status'], 'string'],
            [['due_date', 'created_at', 'completed_at'], 'safe'],
            [['title'], 'string', 'max' => 255],
            [['priority'], 'in', 'range' => [self::PRIORITY_LOW, self::PRIORITY_MEDIUM, self::PRIORITY_HIGH], 'message' => 'Недопустимое значение приоритета.'],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_COMPLETED], 'message' => 'Недопустимый статус задачи.'],
            [['priority'], 'default', 'value' => self::PRIORITY_LOW],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['category_id', 'completed_at'], 'default', 'value' => null],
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
            'due_date' => 'Due Date',
            'priority' => 'Priority',
            'status' => 'Status',
            'created_at' => 'Created At',
            'completed_at' => 'Completed At',
        ];
    }

    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}