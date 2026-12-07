<?php

use app\models\Employee;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Employee|null $employee */
/** @var array $recentActivity */
/** @var int $unreadMessages */

$this->title = 'My Workspace';

?>

<div class="sd-dashboard">

    <div class="sd-page-heading">

        <div>
            <span class="sd-eyebrow">DEVELOPER WORKSPACE</span>

            <h1>
                Welcome back,
                <?= Html::encode(
                    $employee?->first_name ?? 'Developer'
                ) ?>
            </h1>

            <p>
                Manage your assigned technical work.
            </p>
        </div>

    </div>


    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">

            <div>

                <h2>My assignments</h2>

                <p>Manage your technical support workload</p>

            </div>

            <?= Html::a(
                'View Tickets',
                ['/ticket/index'],
                ['class' => 'btn sd-primary-button']
            ) ?>

        </div>

        <div class="sd-empty-state">

            <div class="sd-empty-icon">ST</div>

            <h3>Support workspace</h3>

            <p>
                Review your assigned support tickets,
                investigate client issues and update
                your work progress.
            </p>

            <?= Html::a(
                'Open assigned tickets →',
                ['/ticket/index'],
                ['class' => 'sd-profile-link mt-3']
            ) ?>

        </div>

    </section>
    <?= $this->render('_ticket-activity', [

        'recentActivity' => $recentActivity,

        'unreadMessages' => $unreadMessages,

    ]) ?>
    <section class="sd-panel">

        <div class="sd-panel-header">
            <h2>My profile</h2>
        </div>

        <div class="sd-form-body sd-profile-details">

            <div class="sd-client-info">
                <span>Name</span>
                <strong>
                    <?= Html::encode($employee?->fullName) ?>
                </strong>
            </div>

            <div class="sd-client-info">
                <span>Position</span>
                <strong>
                    <?= Html::encode($employee?->position) ?>
                </strong>
            </div>

            <div class="sd-client-info">
                <span>Department</span>
                <strong>
                    <?= Html::encode(
                        $employee?->department?->name
                    ) ?>
                </strong>
            </div>

            <div class="sd-client-info">
                <span>Email</span>
                <strong>
                    <?= Html::encode($employee?->email) ?>
                </strong>
            </div>

        </div>

    </section>

</div>