<?php

use app\assets\SiteDeskAsset;
use yii\helpers\Html;
use yii\bootstrap5\Breadcrumbs;

/** @var yii\web\View $this */
/** @var string $content */

SiteDeskAsset::register($this);

$currentController = Yii::$app->controller->id;


$navigation = [
    'Workspace' => [
        [
            'label' => 'Overview',
            'icon' => 'OV',
            'controller' => 'dashboard',
            'route' => ['/dashboard/index'],
            'permission' => 'accessAgency',
        ],
        [
            'label' => 'Clients',
            'icon' => 'CL',
            'controller' => 'client',
            'route' => ['/client/index'],
            'permission' => 'manageClients',
        ],
        [
            'label' => 'Websites',
            'icon' => 'WS',
            'controller' => 'website',
            'route' => ['/website/index'],
            'permission' => 'manageWebsites',
        ],
        [
            'label' => 'Projects',
            'icon' => 'PR',
            'route' => null,
            'permission' => 'manageClients',
        ],
        [
            'label' => 'Support tickets',
            'icon' => 'ST',
            'controller' => 'ticket',
            'route' => ['/ticket/index'],
            'permission' => 'accessAgency',
        ],
        [
            'label' => 'Maintenance',
            'icon' => 'MT',
            'route' => null,
            'permission' => 'manageClients',
        ],
        [
            'label' => 'Documents',
            'icon' => 'DC',
            'route' => null,
            'permission' => 'manageClients',
        ],
        [
            'label' => 'Support sessions',
            'icon' => 'VC',
            'route' => null,
            'permission' => 'accessAgency',
        ],
    ],

    'Administration' => [
        [
            'label' => 'Employees',
            'icon' => 'EM',
            'controller' => 'employee',
            'route' => ['/employee/index'],
            'permission' => 'manageTeam',
        ],
        [
            'label' => 'Departments',
            'icon' => 'DP',
            'controller' => 'department',
            'route' => ['/department/index'],
            'permission' => 'manageTeam',
        ],
    ],
];

foreach ($navigation as $group => $items) {

    $navigation[$group] = array_filter(
        $items,
        static fn($item) =>
        Yii::$app->user->can($item['permission'])
    );

    if (empty($navigation[$group])) {
        unset($navigation[$group]);
    }
}


?>

<?php $this->beginPage() ?>

<!DOCTYPE html>

<html lang="<?= Html::encode(Yii::$app->language) ?>">

<head>

    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <?= Html::csrfMetaTags() ?>

    <title>
        <?= Html::encode($this->title . ' | SiteDesk') ?>
    </title>

    <?php $this->head() ?>

</head>

<body>

    <?php $this->beginBody() ?>

    <a class="sd-skip-link" href="#workspace-content">
        Skip to content
    </a>

    <div class="sd-app">

        <aside class="sd-sidebar">

            <a class="sd-brand"
                href="<?= \yii\helpers\Url::to(['/dashboard/index']) ?>">

                <span class="sd-brand-mark">S</span>

                <span>SiteDesk</span>

            </a>

            <div class="sd-agency">

                <div class="sd-agency-avatar">ND</div>

                <div>
                    <strong>Northline Digital</strong>
                    <small>Agency workspace</small>
                </div>

            </div>

            <nav class="sd-navigation" aria-label="Main navigation">

                <?php foreach ($navigation as $group => $items): ?>

                    <div class="sd-nav-group">

                        <div class="sd-nav-heading">
                            <?= Html::encode($group) ?>
                        </div>

                        <?php foreach ($items as $item): ?>

                            <?php
                            $active = isset($item['controller'])
                                && $currentController === $item['controller'];

                            $class = 'sd-nav-link'
                                . ($active ? ' active' : '');

                            $label = Html::tag(
                                'span',
                                Html::encode($item['icon']),
                                ['class' => 'sd-nav-icon', 'aria-hidden' => 'true']
                            );

                            $label .= Html::tag(
                                'span',
                                Html::encode($item['label'])
                            );
                            ?>

                            <?php if ($item['route'] !== null): ?>

                                <?= Html::a(
                                    $label,
                                    $item['route'],
                                    [
                                        'class' => $class,
                                        'aria-current' => $active ? 'page' : null,
                                    ]
                                ) ?>

                            <?php else: ?>

                                <?= Html::tag(
                                    'span',
                                    $label,
                                    [
                                        'class' => 'sd-nav-link sd-nav-disabled',
                                        'aria-disabled' => 'true',
                                        'title' => 'Not implemented yet',
                                    ]
                                ) ?>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                <?php endforeach; ?>

            </nav>

            <div class="sd-sidebar-footer">
                SiteDesk &copy; <?= date('Y') ?>
            </div>

        </aside>

        <div class="sd-main">

            <header class="sd-topbar">

                <div class="sd-topbar-title">
                    Workspace
                    <span>/</span>
                    <?= Html::encode($this->title ?: 'Overview') ?>
                </div>

                <div class="sd-user">

                    <?php if (Yii::$app->user->isGuest): ?>

                        <?= Html::a(
                            'Sign in',
                            ['/site/login'],
                            ['class' => 'sd-login-link']
                        ) ?>

                        <div class="sd-user-avatar">G</div>

                    <?php else: ?>

                        <div class="sd-user-details">

                            <strong>
                                <?= Html::encode(
                                    Yii::$app->user->identity->username
                                ) ?>
                            </strong>

                            <?= Html::beginForm(
                                ['/site/logout'],
                                'post'
                            ) ?>

                            <?= Html::submitButton(
                                'Sign out',
                                ['class' => 'sd-logout-button']
                            ) ?>

                            <?= Html::endForm() ?>

                        </div>

                        <div class="sd-user-avatar">

                            <?= Html::encode(
                                strtoupper(
                                    substr(
                                        Yii::$app->user->identity->username,
                                        0,
                                        1
                                    )
                                )
                            ) ?>

                        </div>

                    <?php endif; ?>

                </div>

            </header>

            <main id="workspace-content" class="sd-content">

                <?php if (!empty($this->params['breadcrumbs'])): ?>

                    <?= Breadcrumbs::widget([
                        'links' => $this->params['breadcrumbs'],
                    ]) ?>

                <?php endif; ?>

                <?= \app\widgets\Alert::widget() ?>

                <?= $content ?>

            </main>

            <footer class="sd-footer">

                <span>
                    &copy; <?= date('Y') ?> SiteDesk
                </span>

                <span>
                    Northline Digital
                </span>

            </footer>

        </div>

    </div>

    <?php $this->endBody() ?>

</body>

</html>

<?php $this->endPage() ?>