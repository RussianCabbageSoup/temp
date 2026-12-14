<?php

namespace app\modules\api\controllers;

use app\models\ProfileUpdateForm;
use app\modules\api\components\RoleGuardTrait;
use app\modules\api\exceptions\ApiException;
use Yii;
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

        return $this->serializeUser($user);
    }

    public function actionUpdate()
    {
        $user = $this->currentUser();
        $form = new ProfileUpdateForm($user);
        $form->load(Yii::$app->request->getBodyParams(), '');

        $updatedUser = $form->update();
        if ($updatedUser === null) {
            throw new ApiException(422, 'Ошибка валидации', $form->getErrors());
        }

        return $this->serializeUser($updatedUser);
    }

    private function serializeUser($user): array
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
