<?php

namespace app\controllers;

use Yii;
use app\models\Client;
use app\models\Website;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class WebsiteController extends Controller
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

        $clientId = Yii::$app->request->get('client_id', '');

        $clientId = is_scalar($clientId)
            && ctype_digit((string) $clientId)
            ? (int) $clientId
            : '';

        $technology = Yii::$app->request->get('technology', '');

        $technology = is_string($technology)
            && array_key_exists(
                $technology,
                Website::technologyOptions()
            )
            ? $technology
            : '';

        $status = Yii::$app->request->get('status', '');

        $status = is_string($status)
            && array_key_exists(
                $status,
                Website::statusOptions()
            )
            ? $status
            : '';

        // Join websites with their associated clients.
        $query = Website::find()
            ->alias('w')
            ->joinWith(['client c'])
            ->select('w.*');

        // Search across website and client information.
        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', 'w.name', $search],
                ['like', 'w.production_url', $search],
                ['like', 'w.staging_url', $search],
                ['like', 'w.hosting_provider', $search],
                ['like', 'w.technology', $search],
                ['like', 'w.domain_registrar', $search],
                ['like', 'w.status', $search],
                ['like', 'c.company_name', $search],
            ]);
        }

        // Apply dropdown filters.
        $query->andFilterWhere([
            'w.client_id' => $clientId,
            'w.technology' => $technology,
            'w.status' => $status,
        ]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,

            'pagination' => [
                'pageSize' => 9,
                'pageSizeLimit' => [9, 9],
            ],

            'sort' => [
                'attributes' => [
                    'name' => [
                        'asc' => ['w.name' => SORT_ASC],
                        'desc' => ['w.name' => SORT_DESC],
                    ],
                ],
                'defaultOrder' => [
                    'name' => SORT_ASC,
                ],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => $search,
            'clientId' => $clientId,
            'technology' => $technology,
            'status' => $status,
            'clients' => $this->getClientOptions(),

            'totalWebsites' => (int) Website::find()->count(),

            'activeWebsites' => (int) Website::find()
                ->where(['status' => Website::STATUS_ACTIVE])
                ->count(),

            'archivedWebsites' => (int) Website::find()
                ->where(['status' => Website::STATUS_ARCHIVED])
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
        $model = new Website();

        $model->status = Website::STATUS_ACTIVE;

        $clientId = Yii::$app->request->get('client_id');

        if (
            is_scalar($clientId)
            && ctype_digit((string) $clientId)
        ) {
            $client = Client::findOne([
                'id' => (int) $clientId,
                'status' => Client::STATUS_ACTIVE,
            ]);

            if ($client !== null) {
                $model->client_id = $client->id;
            }
        }

        if (
            $model->load(Yii::$app->request->post())
            && $model->save()
        ) {
            Yii::$app->session->setFlash(
                'success',
                'Website added successfully.'
            );

            return $this->redirect([
                'view',
                'id' => $model->id,
            ]);
        }

        return $this->render('form', [
            'model' => $model,
            'clients' => $this->getClientOptions(true),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        $originalClientId = $model->client_id;

        if (
            $model->load(Yii::$app->request->post())
            && $model->save()
        ) {
            Yii::$app->session->setFlash(
                'success',
                'Website updated successfully.'
            );

            return $this->redirect([
                'view',
                'id' => $model->id,
            ]);
        }

        return $this->render('form', [
            'model' => $model,
            'clients' => $this->getClientOptions(
                true,
                $originalClientId
            ),
        ]);
    }

    protected function findModel($id)
    {
        if (
            !is_scalar($id)
            || !ctype_digit((string) $id)
        ) {
            throw new NotFoundHttpException(
                'Invalid website ID.'
            );
        }

        $model = Website::find()
            ->with('client')
            ->where(['id' => (int) $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(
                'The requested website does not exist.'
            );
        }

        return $model;
    }

    protected function getClientOptions(
        $activeOnly = false,
        $existingClientId = null
    ) {
        $query = Client::find();

        if ($activeOnly) {

            $query->where([
                'status' => Client::STATUS_ACTIVE,
            ]);

            if ($existingClientId !== null) {
                $query->orWhere([
                    'id' => $existingClientId,
                ]);
            }
        }

        return ArrayHelper::map(
            $query
                ->orderBy(['company_name' => SORT_ASC])
                ->all(),
            'id',
            'company_name'
        );
    }
}
