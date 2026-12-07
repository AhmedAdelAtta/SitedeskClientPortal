(() => {
  "use strict";

  const $ = (id) => document.getElementById(id);

  const ui = {
    localVideo: $("localVideo"),
    remoteVideo: $("remoteVideo"),
    localDescription: $("localDescription"),
    remoteDescription: $("remoteDescription"),
    log: $("connectionLog"),
    status: $("rtc-status"),
    connection: $("connectionState"),
    signaling: $("signalingState"),
    ice: $("iceState"),
    gathering: $("gatheringState"),

    start: $("startCamera"),
    receive: $("receiveOnly"),
    audio: $("includeAudio"),
    mic: $("toggleMic"),
    camera: $("toggleCamera"),
    offer: $("createOffer"),
    answer: $("createAnswer"),
    apply: $("applyAnswer"),
    copy: $("copyDescription"),
    end: $("endCall"),
    stats: $("inspectStats"),
  };

  if (!ui.localVideo) {
    return;
  }

  let peerConnection = null;
  let localStream = null;
  let remoteStream = null;

  let phase = "idle";
  let busy = false;

  const configuration = {
    // Local testing only.
    // STUN and TURN will be configured later.
    iceServers: [],
  };

  function log(message) {
    const time = new Date().toLocaleTimeString();

    ui.log.textContent += `[${time}] ${message}\n`;

    ui.log.scrollTop = ui.log.scrollHeight;

    console.log(`[WebRTC] ${message}`);
  }

  function updateButtons() {
    const idle = phase === "idle";
    const ready = phase === "ready";
    const offered = phase === "offered";

    ui.start.disabled = busy || !idle;
    ui.receive.disabled = busy || !idle;
    ui.audio.disabled = busy || !idle;

    ui.offer.disabled = busy || !ready;
    ui.answer.disabled = busy || !ready;
    ui.apply.disabled = busy || !offered;

    ui.copy.disabled = busy || !ui.localDescription.value;

    ui.end.disabled = busy || idle;

    ui.stats.disabled =
      busy || !peerConnection || peerConnection.connectionState !== "connected";

    const audioTrack = localStream?.getAudioTracks()[0];

    const videoTrack = localStream?.getVideoTracks()[0];

    ui.mic.disabled = busy || !audioTrack || audioTrack.readyState !== "live";

    ui.camera.disabled =
      busy || !videoTrack || videoTrack.readyState !== "live";

    ui.mic.textContent =
      audioTrack?.enabled === false ? "Unmute Microphone" : "Mute Microphone";

    ui.camera.textContent =
      videoTrack?.enabled === false ? "Turn Camera On" : "Turn Camera Off";
  }

  function updateStates() {
    ui.connection.textContent = peerConnection?.connectionState ?? "new";

    ui.signaling.textContent = peerConnection?.signalingState ?? "stable";

    ui.ice.textContent = peerConnection?.iceConnectionState ?? "new";

    ui.gathering.textContent = peerConnection?.iceGatheringState ?? "new";

    ui.status.textContent = peerConnection
      ? peerConnection.connectionState
      : phase === "ready"
        ? "Ready to negotiate"
        : "Not connected";

    ui.status.dataset.state = peerConnection?.connectionState ?? "new";

    updateButtons();
  }

  async function run(task) {
    if (busy) {
      return;
    }

    busy = true;
    updateButtons();

    try {
      await task();
    } catch (error) {
      log(`ERROR: ${error.name}: ${error.message}`);

      console.error(error);
    } finally {
      busy = false;
      updateStates();
    }
  }

  async function startCamera() {
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error(
        "Camera access requires a supported " + "browser and a secure context.",
      );
    }

    localStream = await navigator.mediaDevices.getUserMedia({
      video: {
        width: { ideal: 640 },
        height: { ideal: 480 },
      },
      audio: ui.audio.checked,
    });

    ui.localVideo.srcObject = localStream;

    phase = "ready";

    log(
      "Local camera started. " +
        `${localStream.getTracks().length} ` +
        "media track(s) captured.",
    );
  }

  function startReceiveOnly() {
    localStream = new MediaStream();

    phase = "ready";

    log("Receive-only mode enabled. " + "No camera or microphone requested.");
  }

  function createPeerConnection() {
    if (peerConnection) {
      throw new Error(
        "A peer connection already exists. " + "Reset before starting another.",
      );
    }

    const pc = new RTCPeerConnection(configuration);

    peerConnection = pc;

    remoteStream = new MediaStream();

    ui.remoteVideo.srcObject = remoteStream;

    pc.ontrack = (event) => {
      if (peerConnection !== pc) {
        return;
      }

      const track = event.track;

      if (
        !remoteStream.getTracks().some((existing) => existing.id === track.id)
      ) {
        remoteStream.addTrack(track);
      }

      log(`Remote ${track.kind} track received.`);

      ui.remoteVideo.play().catch(() => {
        log("Press Play on remote video " + "to start playback.");
      });
    };

    pc.onicecandidate = (event) => {
      if (peerConnection !== pc) {
        return;
      }

      if (event.candidate) {
        log("ICE candidate discovered: " + (event.candidate.type ?? "unknown"));
      } else {
        log("ICE candidate gathering finished.");
      }
    };

    pc.onconnectionstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("Connection state: " + pc.connectionState);

      updateStates();
    };

    pc.onsignalingstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("Signaling state: " + pc.signalingState);

      updateStates();
    };

    pc.oniceconnectionstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("ICE connection: " + pc.iceConnectionState);

      updateStates();
    };

    pc.onicegatheringstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("ICE gathering: " + pc.iceGatheringState);

      updateStates();
    };

    log("RTCPeerConnection created.");

    return pc;
  }

  function addLocalTracks(pc) {
    for (const track of localStream.getTracks()) {
      pc.addTrack(track, localStream);

      log(`Local ${track.kind} track attached.`);
    }
  }

  function waitForIceGathering(pc) {
    if (pc.iceGatheringState === "complete") {
      return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
      let timer;

      function cleanup() {
        clearTimeout(timer);

        pc.removeEventListener("icegatheringstatechange", checkState);
      }

      function checkState() {
        if (pc.iceGatheringState === "complete") {
          cleanup();
          resolve();
        }
      }

      timer = setTimeout(() => {
        cleanup();

        reject(new Error("ICE gathering timed out. " + "Reset and try again."));
      }, 15000);

      pc.addEventListener("icegatheringstatechange", checkState);

      checkState();
    });
  }

  function exportLocalDescription(pc) {
    const description = pc.localDescription;

    if (!description) {
      throw new Error("No local description exists.");
    }

    ui.localDescription.value = JSON.stringify(
      {
        type: description.type,
        sdp: description.sdp,
      },
      null,
      2,
    );
  }

  function parseRemoteDescription(expectedType) {
    const value = ui.remoteDescription.value.trim();

    if (!value) {
      throw new Error("Paste the remote description first.");
    }

    if (value.length > 200000) {
      throw new Error("Remote description is too large.");
    }

    let description;

    try {
      description = JSON.parse(value);
    } catch {
      throw new Error("Remote description is not valid JSON.");
    }

    if (
      !description ||
      description.type !== expectedType ||
      typeof description.sdp !== "string" ||
      !description.sdp.startsWith("v=0")
    ) {
      throw new Error(`Expected a valid SDP ${expectedType}.`);
    }

    return {
      type: description.type,
      sdp: description.sdp,
    };
  }

  async function createOffer() {
    const pc = createPeerConnection();

    try {
      addLocalTracks(pc);

      // Negotiate receiving media even if
      // this browser does not send that media.
      if (!localStream.getVideoTracks().length) {
        pc.addTransceiver("video", {
          direction: "recvonly",
        });
      }

      if (!localStream.getAudioTracks().length) {
        pc.addTransceiver("audio", {
          direction: "recvonly",
        });
      }

      const offer = await pc.createOffer();

      await pc.setLocalDescription(offer);

      log("SDP offer created.");

      await waitForIceGathering(pc);

      exportLocalDescription(pc);

      phase = "offered";

      log("Offer ready. Copy it to Browser B.");
    } catch (error) {
      reset();
      throw error;
    }
  }

  async function createAnswer() {
    const offer = parseRemoteDescription("offer");

    const pc = createPeerConnection();

    try {
      await pc.setRemoteDescription(offer);

      log("Remote offer applied.");

      addLocalTracks(pc);

      const answer = await pc.createAnswer();

      await pc.setLocalDescription(answer);

      log("SDP answer created.");

      await waitForIceGathering(pc);

      exportLocalDescription(pc);

      phase = "negotiated";

      log("Answer ready. Copy it to Browser A.");
    } catch (error) {
      reset();
      throw error;
    }
  }

  async function applyAnswer() {
    const answer = parseRemoteDescription("answer");

    if (
      !peerConnection ||
      peerConnection.signalingState !== "have-local-offer"
    ) {
      throw new Error("Create a local offer first.");
    }

    await peerConnection.setRemoteDescription(answer);

    phase = "negotiated";

    log("Remote answer applied. " + "Waiting for ICE connectivity.");
  }

  async function copyDescription() {
    if (navigator.clipboard?.writeText) {
      try {
        await navigator.clipboard.writeText(ui.localDescription.value);

        log("Local description copied.");

        return;
      } catch {
        // Fall back to manual copying.
      }
    }

    ui.localDescription.focus();

    ui.localDescription.select();

    log("Press Cmd+C to copy the description.");
  }

  function toggleTrack(kind) {
    const track = localStream?.getTracks().find((item) => item.kind === kind);

    if (!track) {
      return;
    }

    track.enabled = !track.enabled;

    log(`${kind} track ` + (track.enabled ? "enabled" : "disabled"));

    updateButtons();
  }

  async function inspectConnection() {
    if (!peerConnection) {
      return;
    }

    const reports = await peerConnection.getStats();

    let pair = null;

    // Find the selected ICE candidate pair.
    for (const report of reports.values()) {
      if (report.type === "transport" && report.selectedCandidatePairId) {
        pair = reports.get(report.selectedCandidatePairId);

        if (pair) {
          break;
        }
      }
    }

    if (!pair) {
      pair = [...reports.values()].find(
        (report) =>
          report.type === "candidate-pair" &&
          report.nominated &&
          report.state === "succeeded",
      );
    }

    if (pair) {
      const local = reports.get(pair.localCandidateId);

      const remote = reports.get(pair.remoteCandidateId);

      log(
        "Selected candidate pair: " +
          `${local?.candidateType ?? "?"}` +
          " → " +
          `${remote?.candidateType ?? "?"}`,
      );

      if (typeof pair.currentRoundTripTime === "number") {
        log(
          "Round-trip time: " +
            Math.round(pair.currentRoundTripTime * 1000) +
            " ms",
        );
      }
    }

    for (const report of reports.values()) {
      if (report.type === "inbound-rtp") {
        log(
          `Inbound ${report.kind ?? "media"}: ` +
            `${report.bytesReceived ?? 0} bytes`,
        );
      }

      if (report.type === "outbound-rtp") {
        log(
          `Outbound ${report.kind ?? "media"}: ` +
            `${report.bytesSent ?? 0} bytes`,
        );
      }
    }
  }

  function reset(writeLog = true) {
    if (peerConnection) {
      peerConnection.ontrack = null;
      peerConnection.onicecandidate = null;
      peerConnection.onconnectionstatechange = null;
      peerConnection.onsignalingstatechange = null;
      peerConnection.oniceconnectionstatechange = null;
      peerConnection.onicegatheringstatechange = null;

      peerConnection.close();

      peerConnection = null;
    }

    if (localStream) {
      localStream.getTracks().forEach((track) => track.stop());

      localStream = null;
    }

    if (remoteStream) {
      remoteStream.getTracks().forEach((track) => track.stop());

      remoteStream = null;
    }

    ui.localVideo.srcObject = null;
    ui.remoteVideo.srcObject = null;

    ui.localDescription.value = "";
    ui.remoteDescription.value = "";

    phase = "idle";

    if (writeLog) {
      log("Connection closed. Media released.");
    }

    updateStates();
  }

  ui.start.onclick = () => run(startCamera);

  ui.receive.onclick = () => run(startReceiveOnly);

  ui.offer.onclick = () => run(createOffer);

  ui.answer.onclick = () => run(createAnswer);

  ui.apply.onclick = () => run(applyAnswer);

  ui.copy.onclick = () => run(copyDescription);

  ui.stats.onclick = () => run(inspectConnection);

  ui.mic.onclick = () => toggleTrack("audio");

  ui.camera.onclick = () => toggleTrack("video");

  ui.end.onclick = () => reset();

  window.addEventListener("pagehide", () => {
    reset(false);
  });

  updateStates();

  log("WebRTC laboratory initialized.");
})();
