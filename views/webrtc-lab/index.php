<?php

use yii\web\View;

/** @var View $this */

$this->title = 'WebRTC Connection Lab';

$this->registerCssFile(
    '@web/css/webrtc-lab.css'
);

$this->registerJsFile(
    '@web/js/webrtc-lab.js',
    ['position' => View::POS_END]
);

?>

<div class="rtc-lab">

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">
                DEVELOPMENT LABORATORY
            </span>

            <h1>WebRTC Connection Lab</h1>

            <p>
                Establish a real peer connection
                using manual signaling.
            </p>

        </div>

    </div>

    <section class="rtc-stage">

        <div class="rtc-stage-header">

            <h2>Media streams</h2>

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
                id="startCamera"
                type="button"
                class="btn btn-primary">
                Start Camera
            </button>

            <button
                id="receiveOnly"
                type="button"
                class="btn btn-outline-light">
                Receive Only
            </button>

            <button
                id="toggleMic"
                type="button"
                class="btn btn-outline-light"
                disabled>
                Mute Microphone
            </button>

            <button
                id="toggleCamera"
                type="button"
                class="btn btn-outline-light"
                disabled>
                Turn Camera Off
            </button>

            <button
                id="endCall"
                type="button"
                class="btn btn-danger"
                disabled>
                End Call / Reset
            </button>

        </div>

        <label class="rtc-audio-option">

            <input
                id="includeAudio"
                type="checkbox">

            Include microphone when starting camera

        </label>

        <p class="rtc-stage-hint">
            Remote audio starts muted to prevent
            feedback during same-device testing.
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

    <div class="rtc-signaling-grid">

        <section class="sd-panel">

            <div class="sd-panel-header">
                <h2>Local description</h2>
            </div>

            <div class="sd-form-body">

                <p>
                    Copy this generated description
                    into the other browser window.
                </p>

                <textarea
                    id="localDescription"
                    class="form-control rtc-sdp"
                    readonly
                    spellcheck="false"
                    placeholder="Generated offer or answer..."></textarea>

                <div class="rtc-action-row">

                    <button
                        id="createOffer"
                        type="button"
                        class="btn sd-primary-button"
                        disabled>
                        Create Offer
                    </button>

                    <button
                        id="createAnswer"
                        type="button"
                        class="btn sd-primary-button"
                        disabled>
                        Apply Offer &amp; Create Answer
                    </button>

                    <button
                        id="copyDescription"
                        type="button"
                        class="btn sd-secondary-button"
                        disabled>
                        Copy
                    </button>

                </div>

            </div>

        </section>

        <section class="sd-panel">

            <div class="sd-panel-header">
                <h2>Remote description</h2>
            </div>

            <div class="sd-form-body">

                <p>
                    Paste the offer or answer received
                    from the other browser.
                </p>

                <textarea
                    id="remoteDescription"
                    class="form-control rtc-sdp"
                    spellcheck="false"
                    placeholder="Paste remote JSON here..."></textarea>

                <div class="rtc-action-row">

                    <button
                        id="applyAnswer"
                        type="button"
                        class="btn sd-primary-button"
                        disabled>
                        Apply Answer
                    </button>

                </div>

            </div>

        </section>

    </div>

    <section class="sd-panel rtc-log-panel">

        <div class="sd-panel-header">

            <div>

                <h2>Connection log</h2>

                <p>Live WebRTC browser events</p>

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