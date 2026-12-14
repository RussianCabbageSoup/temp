<?php

namespace app\modules\api\controllers;

use app\models\User;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class AdminUserController extends Controller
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
        $this->assertAdmin();

        $users = User::find()->orderBy(['id' => SORT_ASC])->all();

        return array_map(function (User $user) {
            return $this->serializeUser($user);
        }, $users);
    }

    public function actionDelete($id)
    {
        $admin = $this->assertAdmin();
        $user = $this->findUser((int) $id);

        if ((int) $user->id === (int) $admin->id) {
            throw new ApiException(422, 'Нельзя удалить самого себя');
        }

        if (!$user->delete()) {
            throw new ApiException(500, 'Не удалось удалить пользователя');
        }

        return [
            'message' => 'Пользователь удалён',
        ];
    }

    private function assertAdmin(): User
    {
        $user = $this->currentUser();
        if ((int) $user->is_admin !== 1) {
            throw new ApiException(403, 'Доступ запрещён');
        }

        return $user;
    }

    private function findUser(int $id): User
    {
        $user = User::findOne($id);
        if ($user === null) {
            throw new ApiException(404, 'Пользователь не найден');
        }

        return $user;
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'is_admin' => (int) $user->is_admin,
            'created_at' => $user->created_at,
        ];
    }
}
