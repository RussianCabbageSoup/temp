<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'habits-api',
    'basePath' => dirname(__DIR__),
    'language' => 'ru-RU',
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'modules' => [
        'api' => [
            'class' => app\modules\api\Module::class,
        ],
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'change-me',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => yii\web\JsonParser::class,
            ],
        ],
        'response' => [
            'class' => yii\web\Response::class,
            'format' => yii\web\Response::FORMAT_JSON,
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => app\models\User::class,
            'enableAutoLogin' => false,
            'enableSession' => false,
        ],
        'errorHandler' => [
            'class' => app\modules\api\components\JsonErrorHandler::class,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                '' => 'api/health/index',

                'POST api/register' => 'api/auth/register',
                'POST api/login' => 'api/auth/login',
                'POST api/logout' => 'api/auth/logout',

                'GET api/profile' => 'api/profile/view',
                'PATCH api/profile' => 'api/profile/update',

                'GET api/categories' => 'api/category/index',
                'POST api/categories' => 'api/category/create',
                'GET api/categories/<id:\d+>' => 'api/category/view',
                'PATCH api/categories/<id:\d+>' => 'api/category/update',
                'DELETE api/categories/<id:\d+>' => 'api/category/delete',

                'GET api/tasks' => 'api/task/index',
                'POST api/tasks' => 'api/task/create',
                'GET api/tasks/<id:\d+>' => 'api/task/view',
                'PATCH api/tasks/<id:\d+>' => 'api/task/update',
                'DELETE api/tasks/<id:\d+>' => 'api/task/delete',
                'POST api/tasks/<id:\d+>/mark' => 'api/task/mark',

                'GET api/habits' => 'api/habit/index',
                'POST api/habits' => 'api/habit/create',
                'GET api/habits/<id:\d+>' => 'api/habit/view',
                'PATCH api/habits/<id:\d+>' => 'api/habit/update',
                'DELETE api/habits/<id:\d+>' => 'api/habit/delete',
                'POST api/habits/<id:\d+>/mark' => 'api/habit/mark',
                'GET api/habits/<id:\d+>/stats' => 'api/habit/stats',

                'GET api/admin/users' => 'api/admin-user/index',
                'DELETE api/admin/users/<id:\d+>' => 'api/admin-user/delete',
            ],
        ],
    ],
    'params' => $params,
];

return $config;
