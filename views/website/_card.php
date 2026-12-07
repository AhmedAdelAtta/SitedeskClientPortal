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
                    <?= Html::a(
                        Html::encode($website->name),
                        ['/website/view', 'id' => $website->id]
                    ) ?>
                </h2>

                <p>
                    <?= Html::encode($website->domain) ?>
                </p>

            </div>

            <span class="sd-client-status
                <?= $website->status === Website::STATUS_ACTIVE
                    ? 'is-active'
                    : 'is-archived' ?>">

                <?= Html::encode(ucfirst($website->status)) ?>

            </span>

        </div>

        <div class="sd-website-tags">

            <span>
                <?= Html::encode($website->technology) ?>
            </span>

            <span>
                <?= Html::encode($website->hosting_provider) ?>
            </span>

        </div>

        <div class="sd-client-info">

            <span>Client account</span>

            <?= Html::a(
                Html::encode($website->client->company_name),
                ['/client/view', 'id' => $website->client_id],
                ['class' => 'sd-profile-link']
            ) ?>

        </div>

        <div class="sd-website-health">

            <span class="sd-health-dot"></span>

            Monitoring not configured

        </div>

    </div>

    <div class="sd-client-card-footer">

        <span class="sd-website-renewal">

            <?= $website->domain_expiry
                ? 'Domain: ' . Html::encode(
                    date(
                        'd M Y',
                        strtotime($website->domain_expiry)
                    )
                )
                : 'Renewal not tracked separately' ?>

        </span>

        <?= Html::a(
            'View details →',
            ['/website/view', 'id' => $website->id],
            ['class' => 'sd-profile-link']
        ) ?>

    </div>

</article>