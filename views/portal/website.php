<?php

use app\models\Client;
use app\models\Website;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Client $client */
/** @var Website $website */

$this->title = $website->name;

?>

<div class="sd-portal-website-profile">

    <div class="sd-portal-back">

        <?= Html::a(
            '← Back to your websites',
            [
                '/portal/index',
                '#' => 'websites',
            ],
            ['class' => 'sd-profile-link']
        ) ?>

    </div>

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">YOUR WEBSITE</span>

            <h1>
                <?= Html::encode($website->name) ?>
            </h1>

            <p>
                <?= Html::encode($website->domain) ?>
            </p>

        </div>

        <span class="sd-client-status is-active">
            Active
        </span>

    </div>

    <div class="sd-profile-grid">

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <h2>Website overview</h2>

                </div>

                <div class="sd-form-body">

                    <p class="sd-company-description">

                        <?= $website->description
                            ? nl2br(
                                Html::encode($website->description)
                            )
                            : 'No website description provided.' ?>

                    </p>

                    <div class="sd-profile-details">

                        <div class="sd-client-info">

                            <span>Website address</span>

                            <strong>
                                <?= Html::encode(
                                    $website->production_url
                                ) ?>
                            </strong>

                        </div>

                        <div class="sd-client-info">

                            <span>Technology</span>

                            <strong>
                                <?= Html::encode(
                                    $website->technology
                                ) ?>
                            </strong>

                        </div>

                        <div class="sd-client-info">

                            <span>Launch date</span>

                            <strong>
                                <?= Html::encode(
                                    $website->launch_date
                                        ?: 'Not provided'
                                ) ?>
                            </strong>

                        </div>

                        <div class="sd-client-info">

                            <span>Managed by</span>

                            <strong>Northline Digital</strong>

                        </div>

                    </div>

                </div>

            </section>

            <section class="sd-panel">

                <div class="sd-panel-header">

                    <h2>Website health</h2>

                </div>

                <div class="sd-empty-state">

                    <div class="sd-empty-icon">HM</div>

                    <h3>Monitoring not configured</h3>

                    <p>
                        Website availability and performance
                        information will be available once
                        monitoring is enabled.
                    </p>

                </div>

            </section>

        </div>

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <h2>Technical support</h2>

                </div>

                <div class="sd-form-body">

                    <p class="sd-company-description">

                        Your agency team is responsible
                        for ongoing website support and
                        maintenance.

                    </p>

                    <div class="sd-client-info">

                        <span>Account manager</span>

                        <strong>
                            <?= Html::encode(
                                $client->accountManager->fullName
                            ) ?>
                        </strong>

                        <?= Html::mailto(
                            Html::encode(
                                $client->accountManager->email
                            ),
                            $client->accountManager->email,
                            ['class' => 'sd-profile-link']
                        ) ?>

                    </div>

                    <hr>

                    <?= Html::a(
                        'Report an Issue',
                        [
                            '/ticket/create',
                            'website_id' => $website->id,
                        ],
                        ['class' => 'btn sd-primary-button w-100']
                    ) ?>

                </div>

            </section>

        </div>

    </div>

</div>