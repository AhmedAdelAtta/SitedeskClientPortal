<?php

use app\models\Client;
use app\models\Website;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Client $client */
/** @var Website[] $websites */
/** @var int $ticketCount */
/** @var int $unreadMessages */

$this->title = 'Client Overview';

$firstName = explode(' ', $client->contact_name)[0];

?>

<div class="sd-portal-dashboard">

    <div class="sd-portal-welcome">

        <div>

            <span class="sd-eyebrow">
                <?= Html::encode(
                    strtoupper($client->company_name)
                ) ?>
                &middot; CLIENT WORKSPACE
            </span>

            <h1>
                Welcome back,
                <?= Html::encode($firstName) ?>
            </h1>

            <p>
                Manage your websites and stay connected
                with your digital agency.
            </p>

        </div>

        <div class="sd-company-avatar
            sd-company-avatar-large
            sd-company-color-<?= (int) $client->id % 3 ?>">

            <?= Html::encode($client->initials) ?>

        </div>

    </div>

    <div class="sd-portal-stats">


        <div class="sd-stat-card">

            <div class="sd-stat-icon sd-icon-orange">ST</div>

            <div class="sd-stat-label">
                Open support requests
            </div>

            <div class="sd-stat-value">
                <?= Html::encode($ticketCount) ?>
            </div>

            <div class="sd-stat-description">

                <?= Html::a(
                    'View requests →',
                    ['/ticket/index'],
                    ['class' => 'sd-profile-link']
                ) ?>
                <?php if ($unreadMessages > 0): ?>

                    <div class="mt-2">

                        <span class="sd-unread-indicator">

                            <?= Html::encode($unreadMessages) ?>

                            unread messages

                        </span>

                    </div>

                <?php endif; ?>

            </div>

        </div>


    </div>

    <section id="websites" class="sd-portal-section">

        <div class="sd-page-heading">

            <div>

                <h1 class="sd-portal-section-title">
                    Your websites
                </h1>

                <p>
                    Websites managed by Northline Digital
                    for your organization.
                </p>

            </div>

        </div>

        <?php if (empty($websites)): ?>

            <div class="sd-panel">

                <div class="sd-empty-state">

                    <div class="sd-empty-icon">WS</div>

                    <h3>No active websites</h3>

                    <p>
                        Your managed websites will appear here.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="sd-portal-website-grid">

                <?php foreach ($websites as $website): ?>

                    <?= $this->render('_website-card', [
                        'website' => $website,
                    ]) ?>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <div class="sd-portal-bottom-grid">

        <section class="sd-panel">

            <div class="sd-panel-header">
                <h2>Your account manager</h2>
            </div>

            <div class="sd-form-body">

                <div class="sd-account-manager">

                    <div class="sd-user-avatar">
                        <?= Html::encode(
                            strtoupper(
                                substr(
                                    $client->accountManager->first_name,
                                    0,
                                    1
                                )
                                    . substr(
                                        $client->accountManager->last_name,
                                        0,
                                        1
                                    )
                            )
                        ) ?>
                    </div>

                    <div class="sd-client-info">

                        <strong>
                            <?= Html::encode(
                                $client->accountManager->fullName
                            ) ?>
                        </strong>

                        <small>
                            <?= Html::encode(
                                $client->accountManager->position
                            ) ?>
                        </small>

                        <?= Html::mailto(
                            Html::encode(
                                $client->accountManager->email
                            ),
                            $client->accountManager->email,
                            ['class' => 'sd-profile-link']
                        ) ?>

                    </div>

                </div>

            </div>

        </section>

        <section class="sd-panel">

            <div class="sd-panel-header">
                <h2>Company account</h2>
            </div>

            <div class="sd-form-body sd-profile-details">

                <div class="sd-client-info">

                    <span>Company</span>

                    <strong>
                        <?= Html::encode($client->company_name) ?>
                    </strong>

                </div>

                <div class="sd-client-info">

                    <span>Location</span>

                    <strong>
                        <?= Html::encode($client->location) ?>
                    </strong>

                </div>

                <div class="sd-client-info">

                    <span>Client since</span>

                    <strong>
                        <?= Html::encode(
                            date(
                                'M Y',
                                strtotime($client->client_since)
                            )
                        ) ?>
                    </strong>

                </div>

                <div class="sd-client-info">

                    <span>Account status</span>

                    <strong>Active</strong>

                </div>

            </div>

        </section>

    </div>

</div>