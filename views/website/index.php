<?php

use app\models\Website;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var ActiveDataProvider $dataProvider */
/** @var string $search */
/** @var int|string $clientId */
/** @var string $technology */
/** @var string $status */
/** @var array $clients */
/** @var int $totalWebsites */
/** @var int $activeWebsites */
/** @var int $archivedWebsites */

$this->title = 'Websites';

/** @var Website[] $websites */
$websites = $dataProvider->getModels();

?>

<div class="sd-websites">

    <div class="sd-page-heading">

        <div>
            <span class="sd-eyebrow">DIGITAL ASSETS</span>

            <h1>Websites</h1>

            <p>Manage your clients' digital assets.</p>
        </div>

        <?= Html::a(
            '+ Add Website',
            ['create', 'client_id' => $clientId ?: null],
            ['class' => 'btn sd-primary-button']
        ) ?>

    </div>

    <div class="sd-client-stats">

        <div class="sd-stat-card">
            <div class="sd-stat-label">Managed websites</div>
            <div class="sd-stat-value">
                <?= $totalWebsites ?>
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Active websites</div>
            <div class="sd-stat-value">
                <?= $activeWebsites ?>
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Archived websites</div>
            <div class="sd-stat-value">
                <?= $archivedWebsites ?>
            </div>
        </div>

    </div>

    <?= Html::beginForm(
        ['/website/index'],
        'get',
        ['class' => 'sd-filter-bar sd-website-filters']
    ) ?>

    <?= Html::textInput('q', $search, [
        'class' => 'form-control sd-search-input',
        'placeholder' => 'Search websites, clients, technologies...',
        'aria-label' => 'Search websites',
    ]) ?>

    <?= Html::dropDownList(
        'client_id',
        $clientId,
        $clients,
        [
            'class' => 'form-select',
            'prompt' => 'All clients',
            'aria-label' => 'Filter by client',
        ]
    ) ?>

    <?= Html::dropDownList(
        'technology',
        $technology,
        Website::technologyOptions(),
        [
            'class' => 'form-select',
            'prompt' => 'All technologies',
            'aria-label' => 'Filter by technology',
        ]
    ) ?>

    <?= Html::dropDownList(
        'status',
        $status,
        Website::statusOptions(),
        [
            'class' => 'form-select',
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
        <?= $dataProvider->getTotalCount() ?> websites found
    </div>

    <?php if (empty($websites)): ?>

        <section class="sd-panel">

            <div class="sd-empty-state">

                <div class="sd-empty-icon">WS</div>

                <h3>No websites found</h3>

                <p>
                    Change your search filters or add a new website.
                </p>

            </div>

        </section>

    <?php else: ?>

        <div class="sd-website-grid">

            <?php foreach ($websites as $website): ?>

                <?= $this->render('_card', [
                    'website' => $website,
                ]) ?>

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