<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $recentActivity */
/** @var int $unreadMessages */

?>

<section class="sd-panel sd-form-section">

    <div class="sd-panel-header">

        <div>

            <h2>Recent activity</h2>

            <p>Latest support ticket updates</p>

        </div>

        <?= Html::a(
            'View tickets',
            ['/ticket/index'],
            ['class' => 'sd-profile-link']
        ) ?>

    </div>

    <?php if ($unreadMessages > 0): ?>

        <div class="sd-dashboard-unread">

            <span class="sd-unread-indicator">

                <?= Html::encode($unreadMessages) ?>

                unread messages

            </span>

        </div>

    <?php endif; ?>

    <?php if (empty($recentActivity)): ?>

        <div class="sd-empty-state">

            <div class="sd-empty-icon">AC</div>

            <h3>No activity recorded</h3>

            <p>
                Your authorized support ticket
                updates will appear here.
            </p>

        </div>

    <?php else: ?>

        <div class="sd-form-body">

            <?php foreach ($recentActivity as $event): ?>

                <div class="sd-activity-item">

                    <div class="sd-activity-marker"></div>

                    <div>

                        <strong>

                            <?= Html::encode(
                                $event['description']
                            ) ?>

                        </strong>

                        <?= Html::a(
                            Html::encode($event['subject']),

                            [
                                '/ticket/view',
                                'id' => $event['ticket_id'],
                            ],

                            [
                                'class' => 'sd-profile-link',
                            ]
                        ) ?>

                        <small>

                            <?= Html::encode(
                                $event['username']
                            ) ?>

                            &middot;

                            <?= Html::encode(
                                date(
                                    'd M Y, H:i',
                                    $event['created_at']
                                )
                            ) ?>

                        </small>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>