<?php

use app\models\Client;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Client $model */

$this->title = $model->company_name;

$this->params['breadcrumbs'][] = [
    'label' => 'Clients',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="sd-client-profile">

    <div class="sd-page-heading">

        <div class="sd-profile-heading">

            <div class="sd-company-avatar sd-company-avatar-large
                sd-company-color-<?= (int) $model->id % 3 ?>">

                <?= Html::encode($model->initials) ?>

            </div>

            <div>
                <span class="sd-eyebrow">CLIENT PROFILE</span>

                <h1>
                    <?= Html::encode($model->company_name) ?>
                </h1>

                <p>
                    <?= Html::encode($model->industry) ?>
                    &middot;
                    <?= Html::encode($model->location) ?>
                </p>
            </div>

        </div>

        <?= Html::a(
            'Edit Client',
            ['update', 'id' => $model->id],
            ['class' => 'btn sd-primary-button']
        ) ?>

    </div>

    <div class="sd-profile-tabs">

        <span class="active">Overview</span>

        <?= Html::a(
            'Websites',
            [
                '/website/index',
                'client_id' => $model->id,
            ]
        ) ?>

        <span class="disabled">Projects</span>

        <span class="disabled">Support</span>

        <span class="disabled">Maintenance</span>

        <span class="disabled">Documents</span>

    </div>

    <div class="sd-profile-grid">

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">
                    <div>
                        <h2>Company overview</h2>
                        <p>About this client organization</p>
                    </div>
                </div>

                <div class="sd-form-body">

                    <p class="sd-company-description">
                        <?= $model->description
                            ? nl2br(Html::encode($model->description))
                            : 'No company overview provided.' ?>
                    </p>

                    <div class="sd-profile-details">

                        <div class="sd-client-info">
                            <span>Industry</span>
                            <strong>
                                <?= Html::encode($model->industry) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Location</span>
                            <strong>
                                <?= Html::encode($model->location) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Billing currency</span>
                            <strong>
                                <?= Html::encode($model->currency) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Client since</span>
                            <strong>
                                <?= Html::encode(
                                    date(
                                        'd M Y',
                                        strtotime($model->client_since)
                                    )
                                ) ?>
                            </strong>
                        </div>

                    </div>

                </div>

            </section>


            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <div>

                        <h2>Managed websites</h2>

                        <p>Digital assets associated with this account</p>

                    </div>

                    <?php if ($model->status === Client::STATUS_ACTIVE): ?>

                        <?= Html::a(
                            '+ Add Website',
                            [
                                '/website/create',
                                'client_id' => $model->id,
                            ],
                            ['class' => 'btn sd-primary-button']
                        ) ?>

                    <?php endif; ?>

                </div>

                <?php if (empty($model->websites)): ?>

                    <div class="sd-empty-state">

                        <div class="sd-empty-icon">WS</div>

                        <h3>No managed websites</h3>

                        <p>
                            There are no website records associated
                            with this client yet.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="sd-client-website-grid">

                        <?php foreach ($model->websites as $website): ?>

                            <?= $this->render('//website/_card', [
                                'website' => $website,
                            ]) ?>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>


        </div>

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <h2>Account details</h2>

                    <span class="sd-client-status
                        <?= $model->status === Client::STATUS_ACTIVE
                            ? 'is-active'
                            : 'is-archived' ?>">

                        <?= Html::encode(ucfirst($model->status)) ?>

                    </span>

                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <span>Account manager</span>

                        <strong>
                            <?= Html::encode(
                                $model->accountManager->fullName
                            ) ?>
                        </strong>

                        <small>
                            <?= Html::encode(
                                $model->accountManager->position
                            ) ?>
                        </small>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Account created</span>

                        <strong>
                            <?= Html::encode(
                                date('d M Y', $model->created_at)
                            ) ?>
                        </strong>

                    </div>

                </div>

            </section>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">
                    <h2>Primary contact</h2>
                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <strong>
                            <?= Html::encode($model->contact_name) ?>
                        </strong>

                        <small>
                            <?= Html::encode($model->contact_position) ?>
                        </small>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Email</span>

                        <?= Html::mailto(
                            Html::encode($model->contact_email),
                            $model->contact_email
                        ) ?>

                    </div>

                    <div class="sd-client-info mt-3">

                        <span>Phone</span>

                        <strong>
                            <?= Html::encode(
                                $model->contact_phone ?: 'Not provided'
                            ) ?>
                        </strong>

                    </div>

                </div>

            </section>

        </div>

    </div>

</div>