<?php

use app\assets\SiteDeskAsset;
use app\models\User;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $content */

SiteDeskAsset::register($this);

/** @var User $user */
$user = Yii::$app->user->identity;

?>

<?php $this->beginPage() ?>

<?php
$this->registerLinkTag([
    'rel' => 'icon',
    'type' => 'image/svg+xml',
    'href' => Yii::getAlias('@web/favicon.svg'),
]);
?>

<!DOCTYPE html>

<html lang="<?= Html::encode(Yii::$app->language) ?>">

<head>

    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <?= Html::csrfMetaTags() ?>

    <title><?= \yii\helpers\Html::encode(
                $this->title
                    ? $this->title . ' | SiteDesk'
                    : 'SiteDesk'
            ) ?></title>

    <?php $this->head() ?>

</head>

<body class="sd-portal-body">

    <?php $this->beginBody() ?>

    <a class="sd-skip-link" href="#portal-content">
        Skip to content
    </a>

    <div class="sd-portal-shell">

        <header class="sd-portal-header">

            <div class="sd-portal-container sd-portal-topbar">

                <?= Html::a(
                    '<span class="sd-brand-mark">S</span>'
                        . '<span>SiteDesk</span>',
                    ['/portal/index'],
                    ['class' => 'sd-portal-brand']
                ) ?>

                <div class="sd-user">

                    <div class="sd-user-details">

                        <strong>
                            <?= Html::encode($user->username) ?>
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
                                substr($user->username, 0, 1)
                            )
                        ) ?>

                    </div>

                </div>

            </div>

        </header>

        <div class="sd-portal-nav-wrapper">

            <nav class="sd-portal-container sd-portal-nav"
                aria-label="Client navigation">

                <?= Html::a(
                    'Overview',
                    ['/portal/index'],
                    [
                        'class' =>
                        Yii::$app->controller->id === 'portal'
                            && Yii::$app->controller->action->id === 'index'
                            ? 'active'
                            : '',
                    ]
                ) ?>

                <?= Html::a(
                    'Websites',
                    [
                        '/portal/index',
                        '#' => 'websites',
                    ]
                ) ?>

                <span aria-disabled="true">Projects</span>

                <?= Html::a(
                    'Support requests',
                    ['/ticket/index'],
                    [
                        'class' =>
                        Yii::$app->controller->id === 'ticket'
                            ? 'active'
                            : '',
                    ]
                ) ?>

                <span aria-disabled="true">Maintenance</span>

                <span aria-disabled="true">Documents</span>

            </nav>

        </div>

        <main id="portal-content"
            class="sd-portal-container sd-portal-content">

            <?= \app\widgets\Alert::widget() ?>

            <?= $content ?>

        </main>

        <footer class="sd-portal-footer">

            <div class="sd-portal-container">

                <span>
                    &copy; <?= date('Y') ?> Northline Digital
                </span>

                <span>Powered by SiteDesk</span>

            </div>

        </footer>

    </div>

    <?php $this->endBody() ?>

</body>

</html>

<?php $this->endPage() ?>