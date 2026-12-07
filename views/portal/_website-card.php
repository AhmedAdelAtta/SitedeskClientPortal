<?php

use app\models\Website;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Website $website */

?>

<article class="sd-website-card">

    <div class="sd-website-preview
        sd-preview-color-<?= (int) $website->client_id % 3 ?>">

        <div class="sd-preview-browser">

            <div class="sd-preview-toolbar">

                <span></span>
                <span></span>
                <span></span>

                <div class="sd-preview-address">
                    <?= Html::encode($website->domain) ?>
                </div>

            </div>

            <div class="sd-preview-content">

                <div class="sd-preview-brand">
                    <?= Html::encode($website->initials) ?>
                </div>

                <strong>
                    <?= Html::encode($website->name) ?>
                </strong>

                <small>Website preview placeholder</small>

            </div>

        </div>

    </div>

    <div class="sd-website-card-body">

        <div class="sd-website-title">

            <div>

                <h2>
                    <?= Html::encode($website->name) ?>
                </h2>

                <p>
                    <?= Html::encode($website->domain) ?>
                </p>

            </div>

            <span class="sd-client-status is-active">
                Active
            </span>

        </div>

        <div class="sd-website-tags">

            <span>
                <?= Html::encode($website->technology) ?>
            </span>

        </div>

        <div class="sd-website-health">

            <span class="sd-health-dot"></span>

            Monitoring not configured

        </div>

    </div>

    <div class="sd-client-card-footer">

        <span class="sd-website-renewal">
            Managed by Northline Digital
        </span>

        <?= Html::a(
            'View website →',
            [
                '/portal/website',
                'id' => $website->id,
            ],
            ['class' => 'sd-profile-link']
        ) ?>

    </div>

</article>