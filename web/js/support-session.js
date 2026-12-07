(() => {
    'use strict';

    const $ = id => document.getElementById(id);
    const app = $('supportSessionApp');
    if (!app) return;

    const role = app.dataset.role;
    const endpoints = JSON.parse(app.dataset.endpoints);
    const ui = {
        start: $('requestSession'), accept: $('acceptSession'), end: $('endSession'),
        camera: $('toggleCamera'), stats: $('inspectConnection'),
        local: $('localVideo'), remote: $('remoteVideo'),
        invitation: $('supportInvitation'), hint: $('supportHint'), status: $('rtc-status'),
        connection: $('connectionState'), signaling: $('signalingState'),
        ice: $('iceState'), gathering: $('gatheringState'),
        history: $('supportHistory'), log: $('connectionLog'),
    };
    let pc = null, local = null, remote = null;
    let sessionId = null, active = null, eligible = false;
    let busy = false, stopped = false, timer = null, pollPromise = null;
    let lastHistory = null, answerApplied = false;

    function log(message) {
        ui.log.textContent += `[${new Date().toLocaleTimeString()}] ${message}\n`;
        // Keep the local diagnostics bounded; do not log SDP or ICE credentials.
        if (ui.log.textContent.length > 24000) ui.log.textContent = ui.log.textContent.slice(-16000);
        ui.log.scrollTop = ui.log.scrollHeight;
    }

    function render() {
        const state = active?.status ?? 'idle';
        const labels = { idle: 'No active session', invited: 'Invitation pending', accepted: 'Invitation accepted', answered: 'Negotiating media', connected_reported: 'Both peers reported connected' };
        ui.invitation.textContent = stopped ? 'Signaling unavailable' : labels[state];
        ui.invitation.dataset.state = state;
        ui.connection.textContent = pc?.connectionState ?? 'new';
        ui.signaling.textContent = pc?.signalingState ?? 'stable';
        ui.ice.textContent = pc?.iceConnectionState ?? 'new';
        ui.gathering.textContent = pc?.iceGatheringState ?? 'new';
        ui.status.textContent = pc?.connectionState ?? 'Not connected';
        ui.status.dataset.state = pc?.connectionState ?? 'new';
        if (stopped) {
            ui.hint.textContent = 'Signaling stopped. Media has been released. Reload this page to recover or end an existing session.';
        } else if (busy) {
            ui.hint.textContent = 'Processing your request…';
        } else if (!eligible) {
            ui.hint.textContent = 'Live support requires an In progress ticket and two active, authorized participant accounts.';
        } else if (active && !sessionId && active.status !== 'invited') {
            ui.hint.textContent = 'A session already exists. If its original browser has been closed, end it before starting another.';
        } else if (!active) {
            ui.hint.textContent = role === 'client' ? 'Request a session when you are ready to share your camera.' : 'Waiting for the client to request a session. Invitations appear automatically on this page.';
        } else if (active.status === 'invited') {
            ui.hint.textContent = role === 'client' ? 'Waiting for your assigned engineer to accept.' : 'The client has requested live support. Accept when you are ready.';
        } else {
            ui.hint.textContent = 'Session active. Use End Session when finished.';
        }
        if (ui.start) ui.start.disabled = stopped || busy || !eligible || Boolean(active) || Boolean(sessionId);
        if (ui.accept) ui.accept.disabled = stopped || busy || !eligible || active?.status !== 'invited' || Boolean(sessionId);
        ui.end.disabled = stopped || busy || (!active && !sessionId);
        const track = local?.getVideoTracks()[0];
        ui.camera.disabled = busy || !track || track.readyState !== 'live';
        ui.camera.textContent = track?.enabled === false ? 'Turn Camera On' : 'Turn Camera Off';
        ui.stats.disabled = pc?.connectionState !== 'connected';
    }

    async function api(action, values = {}) {
        const csrfParam = document.querySelector('meta[name="csrf-param"]')?.content;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!csrfParam || !csrfToken) throw new Error('Missing CSRF metadata.');
        const body = new URLSearchParams(values);
        body.set(csrfParam, csrfToken);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(endpoints[action], {
                method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'application/json' }, body, signal: controller.signal,
            });
            if (response.redirected) throw new Error('Your login session may have expired.');
            let result;
            try { result = await response.json(); }
            catch { throw new Error(`Server returned HTTP ${response.status} instead of JSON.`); }
            if (!response.ok) throw new Error(result.message ?? `HTTP ${response.status}`);
            return result;
        } finally { clearTimeout(timeout); }
    }

    function releaseMedia() {
        const old = pc;
        pc = null;
        sessionId = null;
        answerApplied = false;
        if (old) old.close();
        local?.getTracks().forEach(track => track.stop());
        remote?.getTracks().forEach(track => track.stop());
        local = remote = null;
        ui.local.srcObject = ui.remote.srcObject = null;
    }

    function createPeer() {
        if (pc) throw new Error('A local connection already exists.');
        const peer = new RTCPeerConnection({ iceServers: [] });
        pc = peer;
        remote = new MediaStream();
        ui.remote.srcObject = remote;
        peer.ontrack = event => {
            if (pc !== peer) return;
            if (!remote.getTracks().some(t => t.id === event.track.id)) remote.addTrack(event.track);
            log(`Remote ${event.track.kind} track received.`);
            ui.remote.play().catch(() => log('Press Play on the remote video.'));
        };
        for (const [event, property] of [
            ['connectionstatechange', 'connectionState'], ['signalingstatechange', 'signalingState'],
            ['iceconnectionstatechange', 'iceConnectionState'], ['icegatheringstatechange', 'iceGatheringState'],
        ]) {
            peer.addEventListener(event, () => {
                if (pc !== peer) return;
                log(`${property}: ${peer[property]}`);
                render();
            });
        }
        return peer;
    }

    function gather(peer) {
        if (peer.iceGatheringState === 'complete') return Promise.resolve();
        return new Promise((resolve, reject) => {
            let timeout;
            function cleanup() { clearTimeout(timeout); peer.removeEventListener('icegatheringstatechange', check); }
            function check() { if (peer.iceGatheringState === 'complete') { cleanup(); resolve(); } }
            timeout = setTimeout(() => { cleanup(); reject(new Error('ICE gathering timed out.')); }, 15000);
            peer.addEventListener('icegatheringstatechange', check);
            check();
        });
    }

    async function requestSession() {
        if (role !== 'client' || !eligible || active || sessionId) return;
        if (!navigator.mediaDevices?.getUserMedia) throw new Error('Camera access requires a secure context. Use localhost.');
        const stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
        if (stopped) { stream.getTracks().forEach(t => t.stop()); return; }
        local = stream;
        ui.local.srcObject = stream;
        const peer = createPeer();
        local.getTracks().forEach(track => peer.addTrack(track, local));
        await peer.setLocalDescription(await peer.createOffer());
        await gather(peer);
        if (stopped || pc !== peer) return;
        const result = await api('create', { sdp: peer.localDescription.sdp });
        if (stopped) { await api('end', { sessionId: result.sessionId }).catch(() => {}); return; }
        sessionId = result.sessionId;
        active = { id: sessionId, status: 'invited' };
        log('Private invitation created for the assigned engineer.');
    }

    async function acceptSession() {
        if (role !== 'developer' || active?.status !== 'invited' || sessionId) return;
        const result = await api('accept', { sessionId: active.id });
        if (stopped) { await api('end', { sessionId: result.sessionId }).catch(() => {}); return; }
        sessionId = result.sessionId;
        active = { id: sessionId, status: 'accepted' };
        const peer = createPeer();
        await peer.setRemoteDescription({ type: 'offer', sdp: result.offer });
        await peer.setLocalDescription(await peer.createAnswer());
        await gather(peer);
        if (stopped || pc !== peer) return;
        await api('answer', { sessionId, sdp: peer.localDescription.sdp });
        active.status = 'answered';
        log('Invitation accepted and answer submitted.');
    }

    function renderHistory(rows) {
        const snapshot = JSON.stringify(rows);
        if (snapshot === lastHistory) return;
        lastHistory = snapshot;
        ui.history.replaceChildren();
        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6; td.textContent = 'No previous support sessions.';
            tr.append(td); ui.history.append(tr); return;
        }
        const date = t => t == null ? '—' : new Date(Number(t) * 1000).toLocaleString();
        const reasons = { participant_ended: 'Ended by participant', expired: 'Expired', ticket_changed: 'Ticket or eligibility changed' };
        for (const row of rows) {
            let duration = 'Not established';
            if (row.connected_at != null) {
                const seconds = Math.max(0, Number(row.ended_at) - Number(row.connected_at));
                duration = `${Math.floor(seconds / 60)}m ${seconds % 60}s`;
            }
            const values = [`#${row.id}`, `${row.requester} / ${row.developer}`, date(row.created_at), date(row.ended_at), duration, reasons[row.ended_reason] ?? row.ended_reason];
            const tr = document.createElement('tr');
            for (const value of values) { const td = document.createElement('td'); td.textContent = value ?? '—'; tr.append(td); }
            ui.history.append(tr);
        }
    }

    async function refreshState() {
        const values = {};
        if (sessionId) {
            values.sessionId = sessionId;
            values.connected = pc?.connectionState === 'connected' ? '1' : '0';
            values.wantAnswer = role === 'client' && !answerApplied ? '1' : '0';
        }
        const result = await api('state', values);
        if (stopped) return;
        const oldStatus = active?.status;
        active = result.active;
        eligible = result.eligible;
        renderHistory(result.history);
        if (sessionId && active?.id !== sessionId) {
            releaseMedia();
            log('The session ended or is no longer authorized. Media released.');
        }
        if (active?.status !== oldStatus && active) log('Server session state: ' + active.status);
        if (role === 'client' && sessionId && active?.answer && pc && !answerApplied) {
            await pc.setRemoteDescription({ type: 'answer', sdp: active.answer });
            answerApplied = true;
            log('Remote answer applied automatically.');
        }
        render();
    }

    async function endSession() {
        const id = sessionId ?? active?.id;
        releaseMedia();
        if (id) await api('end', { sessionId: id });
        active = null;
        log('Session ended and local media released.');
    }

    // Do not overlap polling requests or apply stale poll results during a button action.
    function schedule() {
        clearTimeout(timer);
        if (!stopped) timer = setTimeout(poll, 1000);
    }
    function poll() {
        if (stopped) return;
        if (busy || pollPromise) { schedule(); return; }
        pollPromise = refreshState().catch(async error => {
            if (stopped) return;
            const id = sessionId;
            stopped = true;
            releaseMedia();
            log('Signaling unavailable: ' + error.message);
            render();
            if (id) await api('end', { sessionId: id }).catch(() => log('Server closure could not be confirmed.'));
        }).finally(() => { pollPromise = null; schedule(); });
    }

    async function run(task) {
        if (busy || stopped) return;
        busy = true;
        render();
        try {
            if (pollPromise) await pollPromise;
            if (stopped) return;
            await task();
            if (!stopped) await refreshState();
        } catch (error) {
            const id = sessionId;
            releaseMedia();
            log('ERROR: ' + error.message);
            if (id) await api('end', { sessionId: id }).catch(() => log('Server closure could not be confirmed.'));
        } finally { busy = false; render(); schedule(); }
    }

    if (ui.start) ui.start.onclick = () => run(requestSession);
    if (ui.accept) ui.accept.onclick = () => run(acceptSession);
    ui.end.onclick = () => run(endSession);
    ui.camera.onclick = () => {
        const track = local?.getVideoTracks()[0];
        if (track) { track.enabled = !track.enabled; render(); }
    };
    ui.stats.onclick = async () => {
        try {
            if (!pc) return;
            const reports = await pc.getStats();
            for (const report of reports.values()) {
                if (report.type === 'inbound-rtp') log(`Inbound ${report.kind ?? 'media'}: ${report.bytesReceived ?? 0} bytes`);
                if (report.type === 'outbound-rtp') log(`Outbound ${report.kind ?? 'media'}: ${report.bytesSent ?? 0} bytes`);
            }
        } catch (error) { log('Statistics unavailable: ' + error.message); }
    };
    window.addEventListener('pagehide', () => {
        stopped = true;
        clearTimeout(timer);
        releaseMedia();
    });
    render();
    log('Ticket-based support session initialized.');
    poll();
})();
