<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\Task;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class TaskController extends Controller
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
        $query = Task::find()->where(['user_id' => $user->id]);

        $status = Yii::$app->request->getQueryParam('status');
        if ($status !== null && $status !== '') {
            if (!in_array($status, [Task::STATUS_ACTIVE, Task::STATUS_COMPLETED], true)) {
                throw new ApiException(422, 'Ошибка валидации', [
                    'status' => ['Недопустимый статус задачи.'],
                ]);
            }
            $query->andWhere(['status' => $status]);
        }

        $categoryId = Yii::$app->request->getQueryParam('category_id');
        if ($categoryId !== null && $categoryId !== '') {
            if (!preg_match('/^\d+$/', (string) $categoryId)) {
                throw new ApiException(422, 'Ошибка валидации', [
                    'category_id' => ['Некорректный идентификатор категории.'],
                ]);
            }
            $query->andWhere(['category_id' => (int) $categoryId]);
        }

        $priority = Yii::$app->request->getQueryParam('priority');
        if ($priority !== null && $priority !== '') {
            if (!in_array($priority, [Task::PRIORITY_LOW, Task::PRIORITY_MEDIUM, Task::PRIORITY_HIGH], true)) {
                throw new ApiException(422, 'Ошибка валидации', [
                    'priority' => ['Недопустимое значение приоритета.'],
                ]);
            }
            $query->andWhere(['priority' => $priority]);
        }

        $dueDate = Yii::$app->request->getQueryParam('due_date');
        if ($dueDate !== null && $dueDate !== '') {
            if (!is_string($dueDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                throw new ApiException(422, 'Ошибка валидации', [
                    'due_date' => ['Некорректная дата. Используйте формат YYYY-MM-DD.'],
                ]);
            }
            [$y, $m, $d] = array_map('intval', explode('-', $dueDate));
            if (!checkdate($m, $d, $y)) {
                throw new ApiException(422, 'Ошибка валидации', [
                    'due_date' => ['Некорректная дата.'],
                ]);
            }
            $normalizedDate = sprintf('%04d-%02d-%02d', $y, $m, $d);
            $query->andWhere(new \yii\db\Expression('DATE([[due_date]]) = :due_date', [':due_date' => $normalizedDate]));
        }

        $tasks = $query->orderBy(['id' => SORT_ASC])->all();

        return array_map(function (Task $task) {
            return $this->serializeTask($task);
        }, $tasks);
    }

    public function actionView($id)
    {
        $task = $this->findTask((int) $id);
        $this->assertCanAccess($task);

        return $this->serializeTask($task);
    }

    public function actionCreate()
    {
        $user = $this->currentUser();
        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body)) {
            $body = [];
        }

        $task = new Task();
        $task->user_id = (int) $user->id;
        $task->title = array_key_exists('title', $body) ? $body['title'] : null;
        $task->description = array_key_exists('description', $body) ? $body['description'] : null;
        $task->due_date = array_key_exists('due_date', $body) ? $body['due_date'] : null;
        $task->priority = array_key_exists('priority', $body) ? $body['priority'] : Task::PRIORITY_LOW;
        $categoryId = array_key_exists('category_id', $body) ? $body['category_id'] : null;
        $task->category_id = ($categoryId === '') ? null : $categoryId;
        $task->status = Task::STATUS_ACTIVE;
        $task->completed_at = null;

        $errors = $this->validateTaskInput($task, $body, true);
        if (!empty($errors)) {
            throw new ApiException(422, 'Ошибка валидации', $errors);
        }

        if (!$task->save()) {
            throw new ApiException(422, 'Ошибка валидации', $task->getErrors());
        }

        $task->refresh();
        Yii::$app->response->setStatusCode(201);
        return $this->serializeTask($task);
    }

    public function actionUpdate($id)
    {
        $task = $this->findTask((int) $id);
        $this->assertCanAccess($task);

        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body)) {
            $body = [];
        }

        $allowed = ['title', 'description', 'due_date', 'priority', 'category_id', 'status'];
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
            $task->title = $body['title'];
        }
        if (array_key_exists('description', $body)) {
            $task->description = $body['description'];
        }
        if (array_key_exists('due_date', $body)) {
            $task->due_date = $body['due_date'];
        }
        if (array_key_exists('priority', $body)) {
            $task->priority = $body['priority'];
        }
        if (array_key_exists('category_id', $body)) {
            $task->category_id = ($body['category_id'] === '') ? null : $body['category_id'];
        }
        if (array_key_exists('status', $body)) {
            $task->status = $body['status'];
        }

        $errors = $this->validateTaskInput($task, $body, false);
        if (!empty($errors)) {
            throw new ApiException(422, 'Ошибка валидации', $errors);
        }

        // apply completed_at logic
        if (array_key_exists('status', $body)) {
            if ($task->status === Task::STATUS_COMPLETED) {
                if (empty($task->completed_at)) {
                    $task->completed_at = date('Y-m-d H:i:s');
                }
            } elseif ($task->status === Task::STATUS_ACTIVE) {
                $task->completed_at = null;
            }
        }

        if (!$task->save()) {
            throw new ApiException(422, 'Ошибка валидации', $task->getErrors());
        }

        $task->refresh();
        return $this->serializeTask($task);
    }

    public function actionMark($id)
    {
        $task = $this->findTask((int) $id);
        $this->assertCanAccess($task);

        $changed = false;

        if ($task->status !== Task::STATUS_COMPLETED) {
            $task->status = Task::STATUS_COMPLETED;
            $changed = true;
        }

        if (empty($task->completed_at)) {
            $task->completed_at = date('Y-m-d H:i:s');
            $changed = true;
        }

        if ($changed) {
            if (!$task->save(false, ['status', 'completed_at'])) {
                throw new ApiException(500, 'Не удалось отметить задачу выполненной');
            }
            $task->refresh();
        }

        return $this->serializeTask($task);
    }

    public function actionDelete($id)
    {
        $task = $this->findTask((int) $id);
        $this->assertCanAccess($task);

        if (!$task->delete()) {
            throw new ApiException(500, 'Не удалось удалить задачу');
        }

        return [
            'message' => 'Задача удалена',
        ];
    }

    private function validateTaskInput(Task $task, array $body, bool $isCreate): array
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

        // due_date format check
        $dueDate = $task->due_date;
        $checkDueDate = $isCreate || array_key_exists('due_date', $body);
        if ($checkDueDate && $dueDate !== null && $dueDate !== '') {
            if (!is_string($dueDate) && !is_numeric($dueDate)) {
                $errors['due_date'][] = 'Некорректная дата.';
            } else {
                $ts = strtotime((string) $dueDate);
                if ($ts === false) {
                    $errors['due_date'][] = 'Некорректная дата.';
                } else {
                    $task->due_date = date('Y-m-d H:i:s', $ts);
                }
            }
        }

        // Let model rules collect the rest
        if (!$task->validate()) {
            foreach ($task->getErrors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[$field][] = $message;
                }
            }
        }

        // de-duplicate
        foreach ($errors as $field => $messages) {
            $errors[$field] = array_values(array_unique($messages));
        }

        return $errors;
    }

    private function findTask(int $id): Task
    {
        $task = Task::findOne($id);
        if ($task === null) {
            throw new ApiException(404, 'Задача не найдена');
        }

        return $task;
    }

    private function assertCanAccess(Task $task): void
    {
        $user = $this->currentUser();
        if ((int) $task->user_id === (int) $user->id) {
            return;
        }

        if ((int) $user->is_admin === 1) {
            return;
        }

        throw new ApiException(403, 'Доступ запрещён');
    }

    private function serializeTask(Task $task): array
    {
        return [
            'id' => (int) $task->id,
            'category_id' => $task->category_id !== null ? (int) $task->category_id : null,
            'title' => $task->title,
            'description' => $task->description,
            'due_date' => $task->due_date,
            'priority' => $task->priority,
            'status' => $task->status,
            'created_at' => $task->created_at,
            'completed_at' => $task->completed_at,
        ];
    }
}