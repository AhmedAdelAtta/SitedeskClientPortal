<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;

class WebrtcLabController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        if (
            !YII_ENV_DEV
            || !Yii::$app->user->can('manageTeam')
        ) {
            throw new ForbiddenHttpException();
        }

        return $this->render('index');
    }
}
