<?php

namespace app\modules\api\components;

use Yii;
use app\modules\api\exceptions\ApiException;
use yii\base\UserException;
use yii\web\ErrorHandler;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class JsonErrorHandler extends ErrorHandler
{
    protected function renderException($exception)
    {
        $response = Yii::$app->has('response') ? Yii::$app->getResponse() : new Response();

        // сбросить частично подготовленный ответ
        $response->isSent = false;
        $response->stream = null;
        $response->data = null;
        $response->content = null;

        $status = $exception instanceof HttpException ? $exception->statusCode : 500;
        $message = $this->messageFor($status);
        $errors = [];

        if ($exception instanceof NotFoundHttpException) {
            $request = Yii::$app->getRequest();
            $text = $request->getMethod() . ' ' . $request->getUrl() . ' не найден';
            $message = $text;
            $errors  = ['route' => [$text]];
        }

        // собственные ошибки валидации / бизнес-логики
        if ($exception instanceof ApiException) {
            $status = $exception->statusCode;
            $message = $exception->getMessage() ?: $message;
            $errors = $exception->errors;
        }

        // не раскрывать внутренние детали в проде
        if (!YII_DEBUG && !($exception instanceof HttpException) && !($exception instanceof UserException)) {
            $message = 'Внутренняя ошибка сервера';
            $errors = [];
        }

        $response->setStatusCode($status);
        $response->format = Response::FORMAT_JSON; // принудительно, несмотря на Accept
        $response->data = [
            'error' => [
                'code' => $status,
                'message' => $message,
                'errors' => $errors,
            ],
        ];

        $response->send();
    }

    private function messageFor(int $status): string
    {
        $map = [
            400 => 'Некорректный запрос',
            401 => 'Не авторизован',
            403 => 'Доступ запрещён',
            404 => 'Не найдено',
            405 => 'Метод не поддерживается',
            422 => 'Ошибка валидации',
            500 => 'Внутренняя ошибка сервера',
        ];

        return $map[$status] ?? 'Ошибка';
    }
}
