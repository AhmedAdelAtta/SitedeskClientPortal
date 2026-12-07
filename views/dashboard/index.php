<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var int $employeeCount */
/** @var int $departmentCount */
/** @var int $clientCount */
/** @var int $websiteCount */
/** @var \app\models\Client[] $clients */
/** @var array $recentActivity */
/** @var int $unreadMessages */

$this->title = 'Overview';

?>

<div class="sd-dashboard">

    <div class="sd-page-heading">
        <div>
            <span class="sd-eyebrow">AGENCY WORKSPACE</span>

            <h1>Workspace overview</h1>

            <p>
                Manage your clients, websites and digital
                operations from one place.
            </p>
        </div>

        <div class="sd-date">
            <?= Html::encode(date('l, d M Y')) ?>
        </div>
    </div>

    <div class="sd-stats-grid">

        <div class="sd-stat-card">
            <div class="sd-stat-icon sd-icon-blue">TM</div>

            <div class="sd-stat-label">
                Team members
            </div>

            <div class="sd-stat-value">
                <?= Html::encode($employeeCount) ?>
            </div>

            <div class="sd-stat-description">
                Registered agency employees
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-icon sd-icon-purple">DP</div>

            <div class="sd-stat-label">
                Departments
            </div>

            <div class="sd-stat-value">
                <?= Html::encode($departmentCount) ?>
            </div>

            <div class="sd-stat-description">
                Internal agency departments
            </div>
        </div>

        <div class="sd-stat-card">

            <div class="sd-stat-icon sd-icon-green">CL</div>

            <div class="sd-stat-label">Active clients</div>

            <div class="sd-stat-value">
                <?= Html::encode($clientCount) ?>
            </div>

            <div class="sd-stat-description">
                Active agency client accounts
            </div>

        </div>

        <div class="sd-stat-card">

            <div class="sd-stat-icon sd-icon-orange">WS</div>

            <div class="sd-stat-label">Active websites</div>

            <div class="sd-stat-value">
                <?= Html::encode($websiteCount) ?>
            </div>

            <div class="sd-stat-description">
                Managed client websites
            </div>

        </div>

    </div>

    <div class="sd-dashboard-grid">


        <section class="sd-panel">

            <div class="sd-panel-header">

                <div>
                    <h2>Client portfolio</h2>
                    <p>Your managed client accounts</p>
                </div>

                <?= Html::a(
                    'View all →',
                    ['/client/index'],
                    ['class' => 'sd-profile-link']
                ) ?>

            </div>

            <?php if (empty($clients)): ?>

                <div class="sd-empty-state">
                    <div class="sd-empty-icon">CL</div>
                    <h3>No active clients</h3>
                    <p>Create your first client account to get started.</p>
                </div>

            <?php else: ?>

                <div class="sd-form-body">

                    <?php foreach ($clients as $index => $client): ?>

                        <?php if ($index > 0): ?>
                            <hr>
                        <?php endif; ?>

                        <div class="d-flex align-items-center gap-3">

                            <div class="sd-company-avatar
                        sd-company-color-<?= (int) $client->id % 3 ?>">

                                <?= Html::encode($client->initials) ?>

                            </div>

                            <div class="sd-client-info flex-grow-1">

                                <?= Html::a(
                                    Html::encode($client->company_name),
                                    ['/client/view', 'id' => $client->id],
                                    [
                                        'class' => 'sd-profile-link',
                                    ]
                                ) ?>

                                <span>
                                    <?= Html::encode($client->industry) ?>
                                    &middot;
                                    <?= Html::encode($client->city) ?>
                                </span>

                            </div>

                            <span class="sd-client-status is-active">
                                Active
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <?= $this->render('_ticket-activity', [

            'recentActivity' => $recentActivity,

            'unreadMessages' => $unreadMessages,

        ]) ?>

    </div>

    <section class="sd-panel sd-workspace-panel">

        <div class="sd-panel-header">
            <div>
                <h2>Northline Digital</h2>
                <p>Agency workspace</p>
            </div>

            <span class="sd-status">
                Development environment
            </span>
        </div>

        <p class="sd-workspace-description">
            SiteDesk provides a central workspace for
            managing client relationships, digital projects,
            website maintenance and technical support.
        </p>

    </section>

</div>