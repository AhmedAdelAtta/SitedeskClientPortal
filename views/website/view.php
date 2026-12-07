<?php

use app\models\Website;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Website $model */

$this->title = $model->name;

$this->params['breadcrumbs'][] = [
    'label' => 'Websites',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="sd-website-profile">

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">WEBSITE PROFILE</span>

            <h1><?= Html::encode($model->name) ?></h1>

            <p>
                <?= Html::encode($model->domain) ?>
                &middot;
                <?= Html::encode($model->technology) ?>
            </p>

        </div>

        <?= Html::a(
            'Edit Website',
            ['update', 'id' => $model->id],
            ['class' => 'btn sd-primary-button']
        ) ?>

    </div>

    <div class="sd-profile-tabs">

        <span class="active">Overview</span>
        <span class="disabled">Monitoring</span>
        <span class="disabled">Performance</span>
        <span class="disabled">Maintenance</span>
        <span class="disabled">Support</span>
        <span class="disabled">Activity</span>

    </div>

    <div class="sd-profile-grid">

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">
                    <h2>Website overview</h2>
                </div>

                <div class="sd-form-body">

                    <p class="sd-company-description">

                        <?= $model->description
                            ? nl2br(Html::encode($model->description))
                            : 'No website overview provided.' ?>

                    </p>

                    <div class="sd-profile-details">

                        <div class="sd-client-info">
                            <span>Technology</span>
                            <strong>
                                <?= Html::encode($model->technology) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Launch date</span>
                            <strong>
                                <?= Html::encode(
                                    $model->launch_date ?: 'Not provided'
                                ) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Hosting provider</span>
                            <strong>
                                <?= Html::encode($model->hosting_provider) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Website status</span>
                            <strong>
                                <?= Html::encode(ucfirst($model->status)) ?>
                            </strong>
                        </div>

                    </div>

                </div>

            </section>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <div>
                        <h2>Environments</h2>
                        <p>Registered website endpoints</p>
                    </div>

                </div>

                <div class="sd-form-body">

                    <div class="sd-environment">

                        <div class="sd-environment-icon">P</div>

                        <div class="sd-client-info">

                            <strong>Production</strong>

                            <span>
                                <?= Html::encode($model->production_url) ?>
                            </span>

                        </div>

                    </div>

                    <div class="sd-environment">

                        <div class="sd-environment-icon staging">S</div>

                        <div class="sd-client-info">

                            <strong>Staging</strong>

                            <span>
                                <?= Html::encode(
                                    $model->staging_url ?: 'Not configured'
                                ) ?>
                            </span>

                        </div>

                    </div>

                </div>

            </section>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <div>
                        <h2>Website health</h2>
                        <p>Availability and performance monitoring</p>
                    </div>

                </div>

                <div class="sd-health-metrics">

                    <div>
                        <span>Uptime</span>
                        <strong>—</strong>
                    </div>

                    <div>
                        <span>Response time</span>
                        <strong>—</strong>
                    </div>

                    <div>
                        <span>SSL certificate</span>
                        <strong>Unknown</strong>
                    </div>

                </div>

                <div class="sd-empty-state">

                    <div class="sd-empty-icon">HM</div>

                    <h3>Monitoring not configured</h3>

                    <p>
                        Website health checks and performance history
                        will appear once monitoring is enabled.
                    </p>

                </div>

            </section>

        </div>

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <h2>Client account</h2>

                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <strong>
                            <?= Html::encode(
                                $model->client->company_name
                            ) ?>
                        </strong>

                        <small>
                            <?= Html::encode(
                                $model->client->location
                            ) ?>
                        </small>

                    </div>

                    <hr>

                    <?= Html::a(
                        'View Client Profile →',
                        [
                            '/client/view',
                            'id' => $model->client_id,
                        ],
                        ['class' => 'sd-profile-link']
                    ) ?>

                </div>

            </section>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">
                    <h2>Domain information</h2>
                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <span>Domain</span>

                        <strong>
                            <?= Html::encode($model->domain) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Registrar</span>

                        <strong>
                            <?= Html::encode(
                                $model->domain_registrar
                                    ?: 'Not provided'
                            ) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Registered renewal date</span>

                        <strong>
                            <?= $model->domain_expiry
                                ? Html::encode(
                                    date(
                                        'd M Y',
                                        strtotime($model->domain_expiry)
                                    )
                                )
                                : 'Not tracked separately' ?>
                        </strong>

                    </div>

                </div>

            </section>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">
                    <h2>Record information</h2>
                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <span>Created</span>

                        <strong>
                            <?= Html::encode(
                                date('d M Y', $model->created_at)
                            ) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Last updated</span>

                        <strong>
                            <?= Html::encode(
                                date(
                                    'd M Y, H:i',
                                    $model->updated_at
                                )
                            ) ?>
                        </strong>

                    </div>

                </div>

            </section>

        </div>

    </div>

</div>