<?php

use app\assets\SiteDeskAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $content */

SiteDeskAsset::register($this);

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

<body class="sd-auth-body">

    <?php $this->beginBody() ?>

    <div class="sd-auth-layout">

        <section class="sd-auth-brand-panel">

            <div class="sd-brand">

                <span class="sd-brand-mark">S</span>

                <span>SiteDesk</span>

            </div>

            <div class="sd-auth-intro">

                <span class="sd-auth-eyebrow">
                    YOUR DIGITAL WORKSPACE
                </span>

                <h1>
                    Your digital operations. Connected.
                </h1>

                <p>
                    A shared workspace for your agency,
                    clients, websites and projects.
                </p>

                <div class="sd-auth-tagline">
                    One workspace. Better collaboration.
                </div>

            </div>

            <div class="sd-auth-footer">
                Northline Digital &middot;
                SiteDesk &copy; <?= date('Y') ?>
            </div>

        </section>

        <main class="sd-auth-form-panel">

            <div class="sd-auth-form-container">

                <?= \app\widgets\Alert::widget() ?>

                <?= $content ?>

            </div>

        </main>

    </div>

    <?php $this->endBody() ?>

</body>

</html>

<?php $this->endPage() ?>