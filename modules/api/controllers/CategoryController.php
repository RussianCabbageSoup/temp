<?php

namespace app\modules\api\controllers;

use app\models\Category;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class CategoryController extends Controller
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

        $categories = Category::find()
            ->where(['user_id' => $user->id])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return array_map(function (Category $category) {
            return $this->serializeCategory($category);
        }, $categories);
    }

    public function actionView($id)
    {
        $category = $this->findCategory((int) $id);
        $this->assertCanAccess($category);

        return $this->serializeCategory($category);
    }

    public function actionCreate()
    {
        $user = $this->currentUser();
        $body = Yii::$app->request->getBodyParams();

        $category = new Category();
        $category->user_id = (int) $user->id;
        $category->name = is_array($body) && array_key_exists('name', $body) ? $body['name'] : null;

        if (!$category->save()) {
            throw new ApiException(422, 'Ошибка валидации', $category->getErrors());
        }

        $category->refresh();

        Yii::$app->response->setStatusCode(201);
        return $this->serializeCategory($category);
    }

    public function actionUpdate($id)
    {
        $category = $this->findCategory((int) $id);
        $this->assertCanAccess($category);

        $body = Yii::$app->request->getBodyParams();
        if (!is_array($body) || !array_key_exists('name', $body)) {
            throw new ApiException(422, 'Ошибка валидации', ['name' => ['Укажите название категории.']]);
        }

        $category->name = $body['name'];
        if (!$category->save()) {
            throw new ApiException(422, 'Ошибка валидации', $category->getErrors());
        }

        $category->refresh();
        return $this->serializeCategory($category);
    }

    public function actionDelete($id)
    {
        $category = $this->findCategory((int) $id);
        $this->assertCanAccess($category);

        if (!$category->delete()) {
            throw new ApiException(500, 'Не удалось удалить категорию');
        }

        return [
            'message' => 'Категория удалена',
        ];
    }

    private function findCategory(int $id): Category
    {
        $category = Category::findOne($id);
        if ($category === null) {
            throw new ApiException(404, 'Категория не найдена');
        }

        return $category;
    }

    private function assertCanAccess(Category $category): void
    {
        $user = $this->currentUser();
        if ((int) $category->user_id === (int) $user->id) {
            return;
        }

        if ((int) $user->is_admin === 1) {
            return;
        }

        throw new ApiException(403, 'Доступ запрещён');
    }

    private function serializeCategory(Category $category): array
    {
        return [
            'id' => (int) $category->id,
            'name' => $category->name,
            'created_at' => $category->created_at,
        ];
    }
}