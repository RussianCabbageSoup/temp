<?php

namespace app\modules\api\controllers;

use app\modules\api\components\RoleGuardTrait;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class ProfileController extends Controller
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

    public function actionView()
    {
        $user = $this->currentUser();

        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'is_admin' => (int) $user->is_admin,
            'created_at' => $user->created_at,
        ];
    }
}