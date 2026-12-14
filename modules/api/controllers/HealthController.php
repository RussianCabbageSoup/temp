<?php

namespace app\modules\api\controllers;

use yii\rest\Controller;

class HealthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['contentNegotiator']);
        return $behaviors;
    }

    public function actionIndex()
    {
        return ['status' => 'ok'];
    }
}
