<?php

namespace app\controllers;

use Yii;
use app\models\Client;
use app\models\Employee;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class ClientController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            return Yii::$app->user
                                ->identity->employee_id !== null;
                        },
                    ],
                ],
            ],

            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get'],
                    'view' => ['get'],
                    'create' => ['get', 'post'],
                    'update' => ['get', 'post'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $search = Yii::$app->request->get('q', '');

        $search = is_string($search)
            ? trim(mb_substr($search, 0, 150))
            : '';

        $status = Yii::$app->request->get('status', '');

        $status = is_string($status)
            && array_key_exists($status, Client::statusOptions())
            ? $status
            : '';

        $query = Client::find()->with('accountManager');

        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', 'company_name', $search],
                ['like', 'industry', $search],
                ['like', 'contact_name', $search],
                ['like', 'city', $search],
                ['like', 'country', $search],
            ]);
        }

        if ($status !== '') {
            $query->andWhere(['status' => $status]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 9,
                'pageSizeLimit' => [9, 9],
            ],
            'sort' => [
                'defaultOrder' => [
                    'company_name' => SORT_ASC,
                ],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => $search,
            'status' => $status,
            'totalClients' => (int) Client::find()->count(),
            'activeClients' => (int) Client::find()
                ->where(['status' => Client::STATUS_ACTIVE])
                ->count(),
            'archivedClients' => (int) Client::find()
                ->where(['status' => Client::STATUS_ARCHIVED])
                ->count(),
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate()
    {
        $model = new Client();

        $model->status = Client::STATUS_ACTIVE;

        $model->client_since = date('Y-m-d');

        if (
            $model->load(Yii::$app->request->post())
            && $model->save()
        ) {
            Yii::$app->session->setFlash(
                'success',
                'Client created successfully.'
            );

            return $this->redirect([
                'view',
                'id' => $model->id,
            ]);
        }

        return $this->render('form', [
            'model' => $model,
            'managers' => $this->getManagers(),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if (
            $model->load(Yii::$app->request->post())
            && $model->save()
        ) {
            Yii::$app->session->setFlash(
                'success',
                'Client details updated successfully.'
            );

            return $this->redirect([
                'view',
                'id' => $model->id,
            ]);
        }

        return $this->render('form', [
            'model' => $model,
            'managers' => $this->getManagers(),
        ]);
    }

    protected function findModel($id)
    {
        $model = Client::find()
            ->with('accountManager')
            ->where(['id' => $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(
                'The requested client does not exist.'
            );
        }

        return $model;
    }

    protected function getManagers()
    {
        return ArrayHelper::map(
            Employee::find()
                ->orderBy(['first_name' => SORT_ASC])
                ->all(),
            'id',
            'fullName'
        );
    }
}
