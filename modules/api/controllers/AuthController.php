<?php

namespace app\modules\api\controllers;

use app\models\AuthToken;
use app\models\LoginForm;
use app\models\SignupForm;
use app\models\User;
use app\modules\api\exceptions\ApiException;
use app\utils\Helpers;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;

class AuthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']);

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                HttpBearerAuth::class,
            ],
            'except' => ['register', 'login'],
        ];

        return $behaviors;
    }

    public function actionRegister()
    {
        $form = new SignupForm();
        $form->load(Yii::$app->request->post(), '');

        $user = $form->signup();
        if ($user === null) {
            throw new ApiException(422, 'Ошибка валидации', $form->getErrors());
        }

        Yii::$app->response->setStatusCode(201);
        return [
            'message' => 'Пользователь зарегистрирован',
            'user' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ];
    }

    public function actionLogin()
    {
        $form = new LoginForm();
        $form->load(Yii::$app->request->post(), '');

        if (!$form->validate()) {
            $errors = $form->getErrors();
            if (isset($errors['password'])) {
                throw new ApiException(401, 'Неверный email или пароль');
            }
            throw new ApiException(422, 'Ошибка валидации', $errors);
        }

        /** @var User $user */
        $user = $form->getUser();
        $rawToken = Yii::$app->security->generateRandomString(48);
        $expiresAt = date('Y-m-d H:i:s', time() + 30 * 24 * 3600);

        $authToken = AuthToken::findOne(['user_id' => $user->id]);
        if ($authToken === null) {
            $authToken = new AuthToken();
            $authToken->user_id = $user->id;
        }

        $authToken->token_hash = Helpers::hashToken($rawToken);
        $authToken->expires_at = $expiresAt;

        if (!$authToken->save()) {
            throw new ApiException(500, 'Не удалось создать токен авторизации', $authToken->getErrors());
        }

        Yii::$app->response->setStatusCode(201);
        return [
            'token' => $rawToken,
            'expiresAt' => $expiresAt,
            'user' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ];
    }

    public function actionLogout()
    {
        $header = (string) Yii::$app->request->getHeaders()->get('Authorization', '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
            throw new ApiException(401, 'Не авторизован');
        }

        $token = trim($m[1]);
        if ($token !== '') {
            AuthToken::deleteAll(['token_hash' => Helpers::hashToken($token)]);
        }

        Yii::$app->response->setStatusCode(204);
        return null;
    }
}
