(() => {
  "use strict";

  const $ = (id) => document.getElementById(id);

  const app = $("rtcSignalApp");

  if (!app) {
    return;
  }

  const endpoints = JSON.parse(app.dataset.endpoints);

  const ui = {
    create: $("createRoom"),
    join: $("joinRoom"),
    copy: $("copyRoom"),
    code: $("roomCode"),
    joinCode: $("joinCode"),

    localVideo: $("localVideo"),
    remoteVideo: $("remoteVideo"),

    camera: $("toggleCamera"),
    end: $("endRoom"),
    stats: $("inspectStats"),

    status: $("rtc-status"),
    roomState: $("roomState"),

    connection: $("connectionState"),
    signaling: $("signalingState"),
    ice: $("iceState"),
    gathering: $("gatheringState"),

    log: $("connectionLog"),
  };

  const POLL_INTERVAL = 1000;

  const configuration = {
    // Local network laboratory.
    iceServers: [],
  };

  let peerConnection = null;
  let localStream = null;
  let remoteStream = null;

  let room = null;
  let roomStatus = null;

  let pollTimer = null;
  let answerApplied = false;
  let busy = false;

  function log(message) {
    const time = new Date().toLocaleTimeString();

    ui.log.textContent += `[${time}] ${message}\n`;

    ui.log.scrollTop = ui.log.scrollHeight;
  }

  function updateInterface() {
    const pc = peerConnection;

    ui.connection.textContent = pc?.connectionState ?? "new";

    ui.signaling.textContent = pc?.signalingState ?? "stable";

    ui.ice.textContent = pc?.iceConnectionState ?? "new";

    ui.gathering.textContent = pc?.iceGatheringState ?? "new";

    ui.status.textContent = pc?.connectionState ?? "Not connected";

    ui.status.dataset.state = pc?.connectionState ?? "new";

    const roomLabels = {
      waiting: "Waiting for receiver",
      joined: "Receiver joined - negotiating",
      answered: "Offer and answer exchanged",
    };

    ui.roomState.textContent = room
      ? `${room.role}: ` + (roomLabels[roomStatus] ?? roomStatus)
      : "No active room";

    ui.create.disabled = busy || room !== null;

    ui.join.disabled = busy || room !== null;

    ui.joinCode.disabled = busy || room !== null;

    ui.copy.disabled = busy || room === null || room.role !== "caller";

    ui.end.disabled = busy || room === null;

    ui.stats.disabled = busy || pc?.connectionState !== "connected";

    const videoTrack = localStream?.getVideoTracks()[0];

    ui.camera.disabled =
      busy || !videoTrack || videoTrack.readyState !== "live";

    ui.camera.textContent =
      videoTrack?.enabled === false ? "Turn Camera On" : "Turn Camera Off";
  }

  /*
   * Authenticated HTTP signaling client.
   */
  async function api(action, data = {}) {
    const csrfParam = document.querySelector(
      'meta[name="csrf-param"]',
    )?.content;

    const csrfToken = document.querySelector(
      'meta[name="csrf-token"]',
    )?.content;

    if (!csrfParam || !csrfToken) {
      throw new Error("CSRF metadata is missing.");
    }

    const body = new URLSearchParams(data);

    body.set(csrfParam, csrfToken);

    const controller = new AbortController();

    const timeout = setTimeout(() => controller.abort(), 10000);

    try {
      const response = await fetch(endpoints[action], {
        method: "POST",

        credentials: "same-origin",

        cache: "no-store",

        headers: {
          Accept: "application/json",
        },

        body,

        signal: controller.signal,
      });

      if (response.redirected) {
        throw new Error("Your session may have expired. " + "Sign in again.");
      }

      let result;

      try {
        result = await response.json();
      } catch {
        throw new Error(
          `Server returned HTTP ` + `${response.status} ` + "instead of JSON.",
        );
      }

      if (!response.ok) {
        throw new Error(result.message ?? `HTTP ${response.status}`);
      }

      return result;
    } finally {
      clearTimeout(timeout);
    }
  }

  function credentials(currentRoom) {
    return {
      roomCode: currentRoom.roomCode,

      token: currentRoom.token,
    };
  }

  /*
   * Native WebRTC peer connection.
   */
  function createPeerConnection() {
    if (peerConnection) {
      throw new Error("An existing connection must be closed first.");
    }

    const pc = new RTCPeerConnection(configuration);

    peerConnection = pc;

    const stream = new MediaStream();

    remoteStream = stream;

    ui.remoteVideo.srcObject = stream;

    pc.ontrack = (event) => {
      if (peerConnection !== pc) {
        return;
      }

      if (!stream.getTracks().some((track) => track.id === event.track.id)) {
        stream.addTrack(event.track);
      }

      log(`Remote ${event.track.kind} ` + "track received.");

      ui.remoteVideo.play().catch(() => {
        log("Press Play on the remote video.");
      });
    };

    pc.onconnectionstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("Connection: " + pc.connectionState);

      updateInterface();
    };

    pc.onsignalingstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("Signaling: " + pc.signalingState);

      updateInterface();
    };

    pc.oniceconnectionstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("ICE connection: " + pc.iceConnectionState);

      updateInterface();
    };

    pc.onicegatheringstatechange = () => {
      if (peerConnection !== pc) {
        return;
      }

      log("ICE gathering: " + pc.iceGatheringState);

      updateInterface();
    };

    pc.onicecandidate = (event) => {
      if (peerConnection === pc && event.candidate) {
        log("ICE candidate discovered: " + (event.candidate.type ?? "unknown"));
      }
    };

    log("Peer connection initialized.");

    return pc;
  }

  function waitForIceGathering(pc) {
    if (pc.iceGatheringState === "complete") {
      return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
      let timeout;

      function cleanup() {
        clearTimeout(timeout);

        pc.removeEventListener("icegatheringstatechange", check);
      }

      function check() {
        if (pc.iceGatheringState === "complete") {
          cleanup();
          resolve();
        }
      }

      timeout = setTimeout(() => {
        cleanup();

        reject(new Error("ICE gathering timed out."));
      }, 15000);

      pc.addEventListener("icegatheringstatechange", check);

      check();
    });
  }

  /*
   * Caller workflow.
   */
  async function createRoom() {
    if (room) {
      return;
    }

    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error(
        "Media capture requires a supported " + "browser and secure context.",
      );
    }

    localStream = await navigator.mediaDevices.getUserMedia({
      video: {
        width: { ideal: 640 },
        height: { ideal: 480 },
      },

      audio: false,
    });

    ui.localVideo.srcObject = localStream;

    log("Local camera started.");

    const pc = createPeerConnection();

    for (const track of localStream.getTracks()) {
      pc.addTrack(track, localStream);
    }

    const offer = await pc.createOffer();

    await pc.setLocalDescription(offer);

    log("SDP offer generated.");

    await waitForIceGathering(pc);

    // Publish the offer and all gathered candidates.
    const result = await api("create", {
      sdp: pc.localDescription.sdp,
    });

    room = {
      roomCode: result.roomCode,

      token: result.token,

      role: "caller",
    };

    roomStatus = result.status;

    ui.code.value = room.roomCode;

    log("Private room created through Yii2.");

    log("Waiting for the receiving browser.");

    schedulePoll();
  }

  /*
   * Receiver workflow.
   */
  async function joinRoom() {
    if (room) {
      return;
    }

    const roomCode = ui.joinCode.value.trim().toLowerCase();

    if (!/^[a-f0-9]{32}$/.test(roomCode)) {
      throw new Error("Enter a valid room code.");
    }

    const result = await api("join", {
      roomCode,
    });

    room = {
      roomCode: result.roomCode,

      token: result.token,

      role: "receiver",
    };

    roomStatus = result.status;

    log("Joined room through Yii2.");

    // This browser does not request camera access.
    localStream = new MediaStream();

    const pc = createPeerConnection();

    await pc.setRemoteDescription({
      type: "offer",

      sdp: result.offer,
    });

    log("Received and applied remote offer.");

    const answer = await pc.createAnswer();

    await pc.setLocalDescription(answer);

    await waitForIceGathering(pc);

    await api("answer", {
      ...credentials(room),

      sdp: pc.localDescription.sdp,
    });

    roomStatus = "answered";

    log("SDP answer submitted to Yii2.");

    log("Waiting for media connectivity.");

    schedulePoll();
  }

  /*
   * Polling-based signaling.
   */
  function schedulePoll() {
    clearTimeout(pollTimer);

    if (room) {
      pollTimer = setTimeout(pollRoom, POLL_INTERVAL);
    }
  }

  async function pollRoom() {
    const currentRoom = room;

    const pc = peerConnection;

    if (!currentRoom || !pc) {
      return;
    }

    try {
      const result = await api("poll", credentials(currentRoom));

      // Ignore responses from an old room.
      if (room !== currentRoom || peerConnection !== pc) {
        return;
      }

      if (result.status === "ended") {
        log("The room was ended or expired.");

        resetLocal();

        return;
      }

      if (roomStatus !== result.status) {
        roomStatus = result.status;

        log("Room status: " + roomStatus);
      }

      if (currentRoom.role === "caller" && result.answer && !answerApplied) {
        if (pc.signalingState !== "have-local-offer") {
          throw new Error("Unexpected signaling state.");
        }

        await pc.setRemoteDescription({
          type: "answer",

          sdp: result.answer,
        });

        if (room !== currentRoom) {
          return;
        }

        answerApplied = true;

        log("Received and applied remote answer.");
      }

      updateInterface();
    } catch (error) {
      if (room !== currentRoom) {
        return;
      }

      log("Signaling interrupted: " + error.message);

      // Fail closed instead of continuing
      // indefinitely without signaling access.
      resetLocal();
    } finally {
      if (room === currentRoom) {
        schedulePoll();
      }
    }
  }

  /*
   * Local media controls.
   */
  function toggleCamera() {
    const track = localStream?.getVideoTracks()[0];

    if (!track) {
      return;
    }

    track.enabled = !track.enabled;

    log(track.enabled ? "Camera track enabled." : "Camera track disabled.");

    updateInterface();
  }

  async function copyRoomCode() {
    if (!room || room.role !== "caller") {
      return;
    }

    try {
      await navigator.clipboard.writeText(room.roomCode);

      log("Room code copied.");
    } catch {
      ui.code.focus();

      ui.code.select();

      log("Press Cmd+C to copy the room code.");
    }
  }

  /*
   * Connection diagnostics.
   */
  async function inspectStats() {
    const pc = peerConnection;

    if (!pc) {
      return;
    }

    const reports = await pc.getStats();

    for (const report of reports.values()) {
      if (report.type === "transport" && report.selectedCandidatePairId) {
        const pair = reports.get(report.selectedCandidatePairId);

        if (pair) {
          const local = reports.get(pair.localCandidateId);

          const remote = reports.get(pair.remoteCandidateId);

          log(
            "Selected candidate pair: " +
              (local?.candidateType ?? "?") +
              " → " +
              (remote?.candidateType ?? "?"),
          );
        }
      }

      if (report.type === "inbound-rtp") {
        log(
          "Inbound " +
            (report.kind ?? "media") +
            ": " +
            (report.bytesReceived ?? 0) +
            " bytes",
        );
      }

      if (report.type === "outbound-rtp") {
        log(
          "Outbound " +
            (report.kind ?? "media") +
            ": " +
            (report.bytesSent ?? 0) +
            " bytes",
        );
      }
    }
  }

  /*
   * Cleanup and coordinated hang-up.
   */
  function resetLocal() {
    clearTimeout(pollTimer);

    pollTimer = null;

    const pc = peerConnection;

    peerConnection = null;

    room = null;

    roomStatus = null;

    answerApplied = false;

    if (pc) {
      pc.close();
    }

    localStream?.getTracks().forEach((track) => track.stop());

    remoteStream?.getTracks().forEach((track) => track.stop());

    localStream = null;

    remoteStream = null;

    ui.localVideo.srcObject = null;

    ui.remoteVideo.srcObject = null;

    ui.code.value = "";

    updateInterface();
  }

  async function endRoom() {
    const currentRoom = room;

    // Stop sending and receiving media immediately.
    resetLocal();

    log("Local media released.");

    if (currentRoom) {
      await api("end", credentials(currentRoom));

      log("Room ended on the server.");
    }
  }

  async function run(task) {
    if (busy) {
      return;
    }

    busy = true;

    updateInterface();

    try {
      await task();
    } catch (error) {
      log("ERROR: " + error.message);

      const currentRoom = room;

      resetLocal();

      if (currentRoom) {
        try {
          await api("end", credentials(currentRoom));
        } catch {
          log("Server-side room closure " + "could not be confirmed.");
        }
      }
    } finally {
      busy = false;

      updateInterface();
    }
  }

  ui.create.onclick = () => run(createRoom);

  ui.join.onclick = () => run(joinRoom);

  ui.copy.onclick = () => copyRoomCode();

  ui.camera.onclick = () => toggleCamera();

  ui.stats.onclick = () => inspectStats().catch((error) => log(error.message));

  ui.end.onclick = () => run(endRoom);

  window.addEventListener("pagehide", resetLocal);

  updateInterface();

  log("Automatic signaling laboratory initialized.");
})();
