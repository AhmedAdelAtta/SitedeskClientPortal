<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/** @var View $this */

$this->title = 'WebRTC Signaling Lab';

$this->registerCssFile(
    '@web/css/webrtc-lab.css'
);

$this->registerJsFile(
    '@web/js/webrtc-signal.js',
    ['position' => View::POS_END]
);

$endpoints = [];

foreach (
    [
        'create',
        'join',
        'answer',
        'poll',
        'end'
    ] as $action
) {

    $endpoints[$action] = Url::to([
        '/webrtc-signal/' . $action,
    ]);
}

?>

<div id="rtcSignalApp"
    class="rtc-lab"
    data-endpoints="<?= Html::encode(
                        json_encode($endpoints)
                    ) ?>">

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">
                DEVELOPMENT LABORATORY
            </span>

            <h1>WebRTC Signaling Lab</h1>

            <p>
                Automatic WebRTC negotiation through
                the SiteDesk signaling API.
            </p>

        </div>

        <?= Html::a(
            'Manual Signaling Lab',
            ['/webrtc-lab/index'],
            ['class' => 'btn sd-secondary-button']
        ) ?>

    </div>

    <div class="rtc-signaling-grid">

        <section class="sd-panel">

            <div class="sd-panel-header">

                <h2>Create a room</h2>

            </div>

            <div class="sd-form-body">

                <p>
                    Start your camera and generate
                    a private room for the receiving browser.
                </p>

                <button
                    id="createRoom"
                    type="button"
                    class="btn sd-primary-button">
                    Create Room &amp; Start Camera
                </button>

                <div class="mt-3">

                    <label
                        for="roomCode"
                        class="form-label">
                        Your room code
                    </label>

                    <div class="input-group">

                        <input
                            id="roomCode"
                            class="form-control"
                            type="text"
                            readonly
                            placeholder="Room not created">

                        <button
                            id="copyRoom"
                            type="button"
                            class="btn sd-secondary-button"
                            disabled>
                            Copy
                        </button>

                    </div>

                </div>

            </div>

        </section>

        <section class="sd-panel">

            <div class="sd-panel-header">

                <h2>Join a room</h2>

            </div>

            <div class="sd-form-body">

                <p>
                    Enter the caller's room code.
                    Your browser will join in receive-only mode.
                </p>

                <label
                    for="joinCode"
                    class="form-label">
                    Room code
                </label>

                <input
                    id="joinCode"
                    class="form-control"
                    type="text"
                    maxlength="32"
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="Paste the room code">

                <button
                    id="joinRoom"
                    type="button"
                    class="btn sd-primary-button mt-3">
                    Join Room
                </button>

            </div>

        </section>

    </div>

    <section class="rtc-stage">

        <div class="rtc-stage-header">

            <div>

                <h2>Live media connection</h2>

                <small id="roomState">
                    No active room
                </small>

            </div>

            <span id="rtc-status">
                Not connected
            </span>

        </div>

        <div class="rtc-video-grid">

            <div class="rtc-video-panel">

                <video
                    id="localVideo"
                    autoplay
                    playsinline
                    muted></video>

                <span class="rtc-video-label">
                    Local video
                </span>

            </div>

            <div class="rtc-video-panel">

                <video
                    id="remoteVideo"
                    autoplay
                    playsinline
                    muted
                    controls></video>

                <span class="rtc-video-label">
                    Remote video
                </span>

            </div>

        </div>

        <div class="rtc-controls">

            <button
                id="toggleCamera"
                type="button"
                class="btn btn-outline-light"
                disabled>
                Turn Camera Off
            </button>

            <button
                id="endRoom"
                type="button"
                class="btn btn-danger"
                disabled>
                End Call
            </button>

        </div>

        <p class="rtc-stage-hint">

            Local video-only test.
            Signaling is handled automatically by Yii2.

        </p>

    </section>

    <div class="rtc-state-grid">

        <div class="rtc-state-card">
            <span>Connection state</span>
            <strong id="connectionState">new</strong>
        </div>

        <div class="rtc-state-card">
            <span>Signaling state</span>
            <strong id="signalingState">stable</strong>
        </div>

        <div class="rtc-state-card">
            <span>ICE connection</span>
            <strong id="iceState">new</strong>
        </div>

        <div class="rtc-state-card">
            <span>ICE gathering</span>
            <strong id="gatheringState">new</strong>
        </div>

    </div>

    <section class="sd-panel rtc-log-panel">

        <div class="sd-panel-header">

            <div>

                <h2>Connection log</h2>

                <p>
                    Signaling requests and WebRTC events
                </p>

            </div>

            <button
                id="inspectStats"
                type="button"
                class="btn sd-secondary-button"
                disabled>
                Inspect Connection
            </button>

        </div>

        <div class="sd-form-body">

            <pre
                id="connectionLog"
                class="rtc-log"
                aria-live="polite"></pre>

        </div>

    </section>

</div>