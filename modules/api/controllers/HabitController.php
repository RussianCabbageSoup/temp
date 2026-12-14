<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\Habit;
use app\models\HabitMark;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\db\IntegrityException;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class HabitController extends Controller
{
    use RoleGuardTrait;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']);

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                HttpBearerAuth::class,
            ],
        ];

        return $behaviors;
    }

    public function actionIndex()
    {
        $user = $this->currentUser();

        $habits = Habit::find()
            ->where(['user_id' => $user->id])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return array_map(function (Habit $habit) {
            return $this->serializeHabit($habit);
        }, $habits);
    }

    public function actionView($id)
    {
        $habit = $this->findHabit((int) $id);
        $this->assertCanAccess($habit);

        return $this->serializeHabit($habit);
    }

    public function actionCreate()
    {
        $user = $this->currentUser();
        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body)) {
            $body = [];
        }

        $habit = new Habit();
        $habit->user_id = (int) $user->id;
        $habit->title = array_key_exists('title', $body) ? $body['title'] : null;
        $habit->description = array_key_exists('description', $body) ? $body['description'] : null;
        $habit->frequency = array_key_exists('frequency', $body) ? $body['frequency'] : Habit::FREQUENCY_DAILY;
        $habit->days_of_week = array_key_exists('days_of_week', $body) ? $body['days_of_week'] : null;
        $categoryId = array_key_exists('category_id', $body) ? $body['category_id'] : null;
        $habit->category_id = ($categoryId === '') ? null : $categoryId;

        $this->normalizeHabit($habit);
        $errors = $this->validateHabitInput($habit, $body);
        if (!empty($errors)) {
            throw new ApiException(422, 'Ошибка валидации', $errors);
        }

        if (!$habit->save()) {
            throw new ApiException(422, 'Ошибка валидации', $habit->getErrors());
        }

        $habit->refresh();
        Yii::$app->response->setStatusCode(201);
        return $this->serializeHabit($habit);
    }

    public function actionUpdate($id)
    {
        $habit = $this->findHabit((int) $id);
        $this->assertCanAccess($habit);

        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body)) {
            $body = [];
        }

        $allowed = ['title', 'description', 'frequency', 'days_of_week', 'category_id'];
        $hasChanges = false;
        foreach ($allowed as $field) {
            if (array_key_exists($field, $body)) {
                $hasChanges = true;
                break;
            }
        }

        if (!$hasChanges) {
            throw new ApiException(422, 'Ошибка валидации', [
                'request' => ['Не переданы данные для обновления.'],
            ]);
        }

        if (array_key_exists('title', $body)) {
            $habit->title = $body['title'];
        }
        if (array_key_exists('description', $body)) {
            $habit->description = $body['description'];
        }
        if (array_key_exists('frequency', $body)) {
            $habit->frequency = $body['frequency'];
        }
        if (array_key_exists('days_of_week', $body)) {
            $habit->days_of_week = $body['days_of_week'];
        }
        if (array_key_exists('category_id', $body)) {
            $habit->category_id = ($body['category_id'] === '') ? null : $body['category_id'];
        }

        $this->normalizeHabit($habit);
        $errors = $this->validateHabitInput($habit, $body);
        if (!empty($errors)) {
            throw new ApiException(422, 'Ошибка валидации', $errors);
        }

        if (!$habit->save()) {
            throw new ApiException(422, 'Ошибка валидации', $habit->getErrors());
        }

        $habit->refresh();
        return $this->serializeHabit($habit);
    }

    public function actionDelete($id)
    {
        $habit = $this->findHabit((int) $id);
        $this->assertCanAccess($habit);

        if (!$habit->delete()) {
            throw new ApiException(500, 'Не удалось удалить привычку');
        }

        return [
            'message' => 'Привычка удалена',
        ];
    }

    public function actionMark($id)
    {
        $habit = $this->findHabit((int) $id);
        $this->assertCanAccess($habit);

        $markDate = date('Y-m-d');

        $existing = HabitMark::findOne([
            'habit_id' => $habit->id,
            'mark_date' => $markDate,
        ]);

        if ($existing !== null) {
            return [
                'message' => 'Привычка уже отмечена за эту дату',
                'mark' => $this->serializeMark($existing),
            ];
        }

        $mark = new HabitMark();
        $mark->habit_id = (int) $habit->id;
        $mark->mark_date = $markDate;

        try {
            if (!$mark->save()) {
                throw new ApiException(422, 'Ошибка валидации', $mark->getErrors());
            }
        } catch (IntegrityException $e) {
            $existing = HabitMark::findOne([
                'habit_id' => $habit->id,
                'mark_date' => $markDate,
            ]);
            if ($existing !== null) {
                return [
                    'message' => 'Привычка уже отмечена за эту дату',
                    'mark' => $this->serializeMark($existing),
                ];
            }
            throw $e;
        }

        $mark->refresh();
        Yii::$app->response->setStatusCode(201);

        return [
            'message' => 'Привычка отмечена',
            'mark' => $this->serializeMark($mark),
        ];
    }

    public function actionStats($id)
    {
        $habit = $this->findHabit((int) $id);
        $this->assertCanAccess($habit);

        $month = Yii::$app->request->getQueryParam('month', date('Y-m'));
        if (!is_string($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            throw new ApiException(422, 'Ошибка валидации', [
                'month' => ['Некорректный формат месяца. Используйте YYYY-MM.'],
            ]);
        }

        [$year, $monthNum] = array_map('intval', explode('-', $month));
        if ($monthNum < 1 || $monthNum > 12) {
            throw new ApiException(422, 'Ошибка валидации', [
                'month' => ['Некорректный месяц.'],
            ]);
        }

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $monthNum, $year);
        $start = sprintf('%04d-%02d-01', $year, $monthNum);
        $end = sprintf('%04d-%02d-%02d', $year, $monthNum, $daysInMonth);

        $markedCount = (int) HabitMark::find()
            ->where(['habit_id' => $habit->id])
            ->andWhere(['between', 'mark_date', $start, $end])
            ->count();

        $percent = $daysInMonth > 0 ? round(($markedCount / $daysInMonth) * 100, 2) : 0.0;

        return [
            'habit_id' => (int) $habit->id,
            'month' => sprintf('%04d-%02d', $year, $monthNum),
            'frequency' => $habit->frequency,
            'days_in_month' => $daysInMonth,
            'marked_count' => $markedCount,
            'completion_percent' => $percent,
        ];
    }

    private function normalizeDate($value, string $field): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new ApiException(422, 'Ошибка валидации', [
                $field => ['Некорректная дата. Используйте формат YYYY-MM-DD.'],
            ]);
        }

        [$y, $m, $d] = array_map('intval', explode('-', $value));
        if (!checkdate($m, $d, $y)) {
            throw new ApiException(422, 'Ошибка валидации', [
                $field => ['Некорректная дата.'],
            ]);
        }

        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    private function normalizeHabit(Habit $habit): void
    {
        if (is_string($habit->days_of_week)) {
            $trimmed = trim($habit->days_of_week);
            $habit->days_of_week = ($trimmed === '') ? null : $trimmed;
        }
    }

    private function validateHabitInput(Habit $habit, array $body): array
    {
        $errors = [];

        if (array_key_exists('category_id', $body) && $body['category_id'] !== null && $body['category_id'] !== '') {
            if (!is_int($body['category_id']) && !ctype_digit((string) $body['category_id'])) {
                $errors['category_id'][] = 'Некорректный идентификатор категории.';
            } else {
                $category = Category::findOne((int) $body['category_id']);
                if ($category === null) {
                    $errors['category_id'][] = 'Категория не найдена.';
                } elseif ((int) $category->user_id !== (int) $this->currentUser()->id) {
                    $errors['category_id'][] = 'Категория не принадлежит текущему пользователю.';
                }
            }
        }

        if (!$habit->validate()) {
            foreach ($habit->getErrors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[$field][] = $message;
                }
            }
        }

        foreach ($errors as $field => $messages) {
            $errors[$field] = array_values(array_unique($messages));
        }

        return $errors;
    }

    private function findHabit(int $id): Habit
    {
        $habit = Habit::findOne($id);
        if ($habit === null) {
            throw new ApiException(404, 'Привычка не найдена');
        }

        return $habit;
    }

    private function assertCanAccess(Habit $habit): void
    {
        $user = $this->currentUser();
        if ((int) $habit->user_id === (int) $user->id) {
            return;
        }

        if ((int) $user->is_admin === 1) {
            return;
        }

        throw new ApiException(403, 'Доступ запрещён');
    }

    private function serializeHabit(Habit $habit): array
    {
        return [
            'id' => (int) $habit->id,
            'category_id' => $habit->category_id !== null ? (int) $habit->category_id : null,
            'title' => $habit->title,
            'description' => $habit->description,
            'frequency' => $habit->frequency,
            'days_of_week' => $habit->days_of_week,
            'created_at' => $habit->created_at,
        ];
    }

    private function serializeMark(HabitMark $mark): array
    {
        $markDate = $mark->mark_date;
        if (is_string($markDate) && strlen($markDate) >= 10) {
            $markDate = substr($markDate, 0, 10);
        }

        return [
            'id' => (int) $mark->id,
            'habit_id' => (int) $mark->habit_id,
            'mark_date' => $markDate,
            'created_at' => $mark->created_at,
        ];
    }
}