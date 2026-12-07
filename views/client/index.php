<?php

use app\models\Client;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var ActiveDataProvider $dataProvider */
/** @var string $search */
/** @var string $status */
/** @var int $totalClients */
/** @var int $activeClients */
/** @var int $archivedClients */

$this->title = 'Clients';

/** @var Client[] $clients */
$clients = $dataProvider->getModels();

?>

<div class="sd-clients">

    <div class="sd-page-heading">
        <div>
            <span class="sd-eyebrow">CLIENT MANAGEMENT</span>

            <h1>Clients</h1>

            <p>
                Manage your agency's client relationships.
            </p>
        </div>

        <?= Html::a(
            '+ Add Client',
            ['create'],
            ['class' => 'btn sd-primary-button']
        ) ?>
    </div>

    <div class="sd-client-stats">

        <div class="sd-stat-card">
            <div class="sd-stat-label">Total clients</div>
            <div class="sd-stat-value">
                <?= $totalClients ?>
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Active clients</div>
            <div class="sd-stat-value">
                <?= $activeClients ?>
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Archived clients</div>
            <div class="sd-stat-value">
                <?= $archivedClients ?>
            </div>
        </div>

    </div>

    <?= Html::beginForm(
        ['/client/index'],
        'get',
        ['class' => 'sd-filter-bar']
    ) ?>

    <?= Html::textInput('q', $search, [
        'class' => 'form-control sd-search-input',
        'placeholder' => 'Search company, industry or contact...',
        'aria-label' => 'Search clients',
    ]) ?>

    <?= Html::dropDownList(
        'status',
        $status,
        Client::statusOptions(),
        [
            'class' => 'form-select sd-status-filter',
            'prompt' => 'All statuses',
            'aria-label' => 'Filter by status',
        ]
    ) ?>

    <?= Html::submitButton('Search', [
        'class' => 'btn sd-primary-button',
    ]) ?>

    <?= Html::a('Reset', ['index'], [
        'class' => 'btn sd-secondary-button',
    ]) ?>

    <?= Html::endForm() ?>

    <div class="sd-results-label">
        <?= $dataProvider->getTotalCount() ?> clients found
    </div>

    <?php if (empty($clients)): ?>

        <section class="sd-panel">
            <div class="sd-empty-state">
                <div class="sd-empty-icon">CL</div>

                <h3>No clients found</h3>

                <p>
                    Try changing your search filters or
                    create a new client account.
                </p>
            </div>
        </section>

    <?php else: ?>

        <div class="sd-client-grid">

            <?php foreach ($clients as $client): ?>

                <article class="sd-client-card">

                    <div class="sd-client-card-header">

                        <div class="sd-company-avatar
                            sd-company-color-<?= (int) $client->id % 3 ?>">

                            <?= Html::encode($client->initials) ?>

                        </div>

                        <div class="sd-client-card-heading">

                            <h2>
                                <?= Html::a(
                                    Html::encode($client->company_name),
                                    ['view', 'id' => $client->id]
                                ) ?>
                            </h2>

                            <p>
                                <?= Html::encode($client->industry) ?>
                            </p>

                        </div>

                        <span class="sd-client-status
                            <?= $client->status === Client::STATUS_ACTIVE
                                ? 'is-active'
                                : 'is-archived' ?>">

                            <?= Html::encode(ucfirst($client->status)) ?>

                        </span>

                    </div>

                    <div class="sd-client-card-body">

                        <div class="sd-client-info">
                            <span>Location</span>
                            <strong>
                                <?= Html::encode($client->location) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Primary contact</span>
                            <strong>
                                <?= Html::encode($client->contact_name) ?>
                            </strong>
                        </div>

                        <div class="sd-client-info">
                            <span>Account manager</span>
                            <strong>
                                <?= Html::encode(
                                    $client->accountManager->fullName
                                ) ?>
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

                    </div>

                    <div class="sd-client-card-footer">

                        <span class="sd-currency-label">
                            <?= Html::encode($client->currency) ?>
                        </span>

                        <?= Html::a(
                            'View profile →',
                            ['view', 'id' => $client->id],
                            ['class' => 'sd-profile-link']
                        ) ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <?= LinkPager::widget([
        'pagination' => $dataProvider->getPagination(),
        'options' => ['class' => 'pagination sd-pagination'],
        'linkOptions' => ['class' => 'page-link'],
        'pageCssClass' => 'page-item',
    ]) ?>

</div>