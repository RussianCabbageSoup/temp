<?php

namespace app\modules\api\components;

use app\models\User;
use app\modules\api\exceptions\ApiException;
use Yii;

trait RoleGuardTrait
{
    protected function currentUser(): User
    {
        $identity = Yii::$app->user->identity;

        if (!$identity instanceof User) {
            throw new ApiException(401, 'Не авторизован');
        }

        return $identity;
    }

    protected function requireAnyRole(string ...$roles): User
    {
        $user = $this->currentUser();

        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $user;
            }
        }

        throw new ApiException(403, 'Доступ запрещён', [
            'role' => ['Требуемая роль: ' . implode(' или ', $roles)],
        ]);
    }
}
