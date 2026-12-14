<?php

namespace app\models;

/**
 * This is the model class for table "habit_mark".
 *
 * @property int $id
 * @property int $habit_id
 * @property string $mark_date
 * @property string $created_at
 *
 * @property Habit $habit
 */
class HabitMark extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'habit_mark';
    }

    public function rules()
    {
        return [
            [['habit_id', 'mark_date'], 'required'],
            [['habit_id'], 'integer'],
            [['mark_date', 'created_at'], 'safe'],
            [['habit_id'], 'exist', 'skipOnError' => true, 'targetClass' => Habit::class, 'targetAttribute' => ['habit_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'habit_id' => 'Habit ID',
            'mark_date' => 'Mark Date',
            'created_at' => 'Created At',
        ];
    }

    public function getHabit()
    {
        return $this->hasOne(Habit::class, ['id' => 'habit_id']);
    }
}
