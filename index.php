<?php
// index.php
date_default_timezone_set('Asia/Makassar');
require_once 'config.php';
$user = current_user();
if (!$user) {
    header('Location: login.php');
    exit;
}
$isAdmin = ($user['role'] === 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>WA Group & DM - <?= htmlspecialchars($user['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --wa-teal: #008069;
            --wa-panel: #f0f2f5;
            --wa-out: #d9fdd3;
            --wa-bg: #efeae2;
        }
        html, body {
            height: 100%; margin: 0; overflow: hidden; background: #d1d7db;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .wa-shell { height: 100dvh; display: flex; background: #fff; }
        @media (min-width: 768px) {
            body {
                background: linear-gradient(180deg, #008069 0 130px, #d1d7db 130px 100%);
                padding: 18px;
            }
            .wa-shell {
                max-width: 1280px; height: calc(100dvh - 36px); margin: 0 auto;
                box-shadow: 0 16px 42px rgba(11, 20, 26, 0.22); border-radius: 6px; overflow: hidden;
            }
        }
        .wa-sidebar {
            width: 100%; max-width: 380px; flex-shrink: 0; display: flex; flex-direction: column;
            border-right: 1px solid #e9edef; background: #fff; min-height: 0;
        }
        .wa-main { flex: 1; min-width: 0; min-height: 0; display: flex; flex-direction: column; background: var(--wa-bg); }
        @media (max-width: 767.98px) {
            .wa-sidebar { max-width: 100%; border-right: none; }
            body.chat-open .wa-sidebar { display: none; }
            body:not(.chat-open) .wa-main { display: none; }
        }
        .wa-header {
            background: var(--wa-panel); padding: 10px 14px; display: flex; align-items: center;
            justify-content: space-between; border-bottom: 1px solid #e9edef; min-height: 60px;
        }
        .avatar {
            width: 40px; height: 40px; border-radius: 50%; color: #fff; font-weight: 700;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .chat-item {
            display: flex; align-items: center; gap: 12px; padding: 11px 14px;
            cursor: pointer; border-bottom: 1px solid #f0f2f5; min-width: 0;
        }
        .chat-item:hover { background: #f5f6f6; }
        .chat-item.active { background: #e9edef; }
        .chat-item-body {
            min-width: 0; flex: 1 1 auto; overflow: hidden;
        }
        .chat-preview-row {
            display: flex; align-items: center; justify-content: space-between; gap: 8px; min-width: 0;
        }
        .chat-preview-text {
            flex: 1 1 auto; min-width: 0; max-width: 205px;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #667781;
        }
        @media (min-width: 768px) {
            .chat-preview-text { max-width: 235px; }
        }
        .unread-badge {
            background: #25d366; color: #fff; font-size: 11px; font-weight: 700;
            min-width: 20px; height: 20px; border-radius: 999px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center; padding: 0 6px;
        }
        .wa-messages {
            flex: 1; min-height: 0; overflow-y: auto; -webkit-overflow-scrolling: touch; padding: 16px;
            background-color: var(--wa-bg);
            background-image: radial-gradient(rgba(17,27,33,0.08) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .bubble-row { display: flex; margin-bottom: 8px; }
        .bubble-row.out { justify-content: flex-end; }
        .bubble {
            max-width: 80%; padding: 7px 11px; border-radius: 10px;
            box-shadow: 0 1px 1px rgba(11,20,26,0.12); font-size: 0.93rem; word-break: break-word;
        }
        @media (min-width: 768px) { .bubble { max-width: 62%; } }
        .bubble.in { background: #fff; color: #111b21; border-top-left-radius: 0; }
        .bubble.out { background: var(--wa-out); color: #111b21; border-top-right-radius: 0; }
        .msg-img { max-width: 240px; width: 100%; max-height: 220px; object-fit: cover; border-radius: 8px; display: block; margin-bottom: 5px; }
        .file-chip { display: inline-flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 8px; background: rgba(0,0,0,0.06); color: inherit; text-decoration: none; font-size: 0.85rem; margin-bottom: 5px; }
        .audio-wrap { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
        .audio-wrap audio { max-width: 230px; height: 34px; }
        .meta { font-size: 11px; color: #667781; display: flex; justify-content: flex-end; align-items: center; gap: 5px; margin-top: 2px; }
        .wa-footer {
            background: var(--wa-panel); padding: 8px 12px calc(8px + env(safe-area-inset-bottom));
            display: flex; align-items: center; gap: 8px;
        }
        .rec-bar {
            background: #fff; border-top: 1px solid #e9edef; padding: 8px 14px;
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .rec-dot { width: 10px; height: 10px; border-radius: 50%; background: #dc3545; animation: blink 1s infinite; }
        @keyframes blink { 0%, 50% { opacity: 1; } 51%, 100% { opacity: 0.2; } }
        .call-video-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
        @media (min-width: 576px) { .call-video-grid { grid-template-columns: 1fr 1fr; } }
        .call-video-grid video { width: 100%; height: 220px; object-fit: cover; background: #111b21; border-radius: 12px; }
    </style>
</head>
<body>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:2000;" id="toastContainer"></div>

<div class="wa-shell">
    <!-- SIDEBAR -->
    <aside class="wa-sidebar">
        <div class="wa-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="avatar" style="background:<?= htmlspecialchars($user['avatar_color']) ?>;"><?= strtoupper(substr($user['name'],0,1)) ?></div>
                <div class="lh-sm text-truncate">
                    <div class="fw-bold text-truncate"><?= htmlspecialchars($user['name']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($user['role']) ?> • WITA</small>
                </div>
            </div>
            <div class="d-flex gap-1">
                <?php if ($isAdmin): ?>
                    <button class="btn btn-sm btn-light" onclick="openUserModal()" title="Kelola User"><i class="bi bi-person-plus-fill"></i></button>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-sm btn-light text-danger" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        </div>
        <div class="p-2 border-bottom bg-white">
            <input type="search" id="searchChat" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari grup atau kontak...">
        </div>
        <div class="flex-grow-1 overflow-auto" id="chatList"></div>
    </aside>

    <!-- MAIN CHAT -->
    <section class="wa-main">
        <div class="wa-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-sm btn-light d-md-none" onclick="closeMobileChat()"><i class="bi bi-arrow-left fs-5"></i></button>
                <div class="avatar" id="activeAvatar" style="background:#008069;"><i class="bi bi-people-fill"></i></div>
                <div class="lh-sm min-w-0">
                    <div class="fw-bold text-truncate" id="activeTitle">Group Chat</div>
                    <small class="text-muted text-truncate d-block" id="activeSub">Semua anggota</small>
                </div>
            </div>
            <div class="d-flex gap-1" id="callButtons" style="display:none!important;">
                <button class="btn btn-light rounded-circle" onclick="startCall('audio')" title="Telepon Suara"><i class="bi bi-telephone-fill text-success"></i></button>
                <button class="btn btn-light rounded-circle" onclick="startCall('video')" title="Video Call"><i class="bi bi-camera-video-fill text-success"></i></button>
            </div>
        </div>

        <div class="wa-messages" id="messagesBox"></div>

        <!-- PREVIEW LAMPIRAN FILE/GAMBAR -->
        <div id="attachPreview" class="px-3 py-1 bg-white border-top d-none d-flex justify-content-between align-items-center small">
            <span id="attachName" class="text-truncate text-success fw-semibold"></span>
            <button type="button" class="btn-close" onclick="clearAttach()"></button>
        </div>

        <!-- BAR REKAM VOICE NOTE -->
        <div id="recordingBar" class="rec-bar d-none">
            <div class="d-flex align-items-center gap-2">
                <span class="rec-dot"></span>
                <span class="fw-semibold text-danger small">Merekam suara...</span>
                <span id="recTimer" class="badge bg-dark rounded-pill">00:00</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="cancelRecording()">
                    <i class="bi bi-trash me-1"></i>Batal
                </button>
                <button type="button" class="btn btn-sm text-white rounded-pill px-3" style="background:var(--wa-teal);" onclick="finishAndSendRecording()">
                    <i class="bi bi-send-fill me-1"></i>Kirim VN
                </button>
            </div>
        </div>

        <!-- FOOTER INPUT -->
        <form id="sendForm" class="wa-footer" enctype="multipart/form-data">
            <label class="btn btn-light rounded-circle flex-shrink-0 mb-0" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;cursor:pointer;">
                <i class="bi bi-paperclip fs-5"></i>
                <input type="file" name="attachment" id="attachmentInput" class="d-none" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt,.csv">
            </label>
            <input type="text" name="message" id="msgInput" class="form-control rounded-pill px-3 border-0" placeholder="Ketik pesan" autocomplete="off">
            <button type="button" id="micBtn" class="btn btn-light rounded-circle flex-shrink-0" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;" onclick="startRecording()" title="Rekam Pesan Suara">
                <i class="bi bi-mic-fill fs-5 text-secondary"></i>
            </button>
            <button type="submit" id="sendBtn" class="btn rounded-circle text-white flex-shrink-0 d-none" style="width:40px;height:40px;background:var(--wa-teal);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </section>
</div>

<!-- MODAL PEMBACA PESAN GRUP -->
<div class="modal fade" id="readersModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2 text-white" style="background:var(--wa-teal);">
                <h6 class="modal-title mb-0">Dibaca oleh</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="readersList"></div>
        </div>
    </div>
</div>

<!-- MODAL CRUD USER (Admin) -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:var(--wa-teal);">
                <h5 class="modal-title" id="userModalTitle">Kelola User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="uId">
                    <div class="mb-2"><label class="form-label small fw-semibold">Username</label><input type="text" name="username" id="uUsername" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Nama</label><input type="text" name="name" id="uName" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">No. HP</label><input type="text" name="phone" id="uPhone" class="form-control"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Role</label>
                        <select name="role" id="uRole" class="form-select">
                            <option value="Admin">Admin</option>
                            <option value="Moderator">Moderator</option>
                            <option value="Member">Member</option>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Password (kosongkan jika tidak ubah)</label><input type="password" name="password" id="uPass" class="form-control"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Warna Avatar</label><input type="color" name="avatar_color" id="uColor" class="form-control form-control-color w-100" value="#008069"></div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-danger d-none" id="btnDelUser" onclick="delUser()">Hapus</button>
                    <div class="ms-auto">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn text-white" style="background:var(--wa-teal);">Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TELEPON WEBRTC -->
<div class="modal fade" id="callModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-0">
            <div class="modal-header border-secondary">
                <div>
                    <h5 class="modal-title mb-0" id="callTitle">Panggilan</h5>
                    <small class="text-light opacity-75" id="callStatus">Menghubungkan...</small>
                </div>
            </div>
            <div class="modal-body">
                <div class="call-video-grid">
                    <div>
                        <div class="small text-secondary mb-1">Anda</div>
                        <video id="localVideo" autoplay muted playsinline></video>
                    </div>
                    <div>
                        <div class="small text-secondary mb-1">Lawan Bicara</div>
                        <video id="remoteVideo" autoplay playsinline></video>
                    </div>
                </div>
                <div id="incomingActions" class="d-flex justify-content-center gap-3 mt-3 d-none">
                    <button class="btn btn-success rounded-pill px-4" onclick="acceptCall()"><i class="bi bi-telephone-inbound-fill me-1"></i>Terima</button>
                    <button class="btn btn-danger rounded-pill px-4" onclick="rejectCall()"><i class="bi bi-telephone-x-fill me-1"></i>Tolak</button>
                </div>
                <div id="activeCallActions" class="d-flex justify-content-center gap-2 mt-3 d-none">
                    <button class="btn btn-secondary rounded-pill px-3" onclick="toggleMute()"><i class="bi bi-mic-mute-fill"></i> Mute</button>
                    <button class="btn btn-secondary rounded-pill px-3" id="btnCam" onclick="toggleCam()"><i class="bi bi-camera-video-off-fill"></i> Cam</button>
                    <button class="btn btn-danger rounded-pill px-4" onclick="hangupCall()"><i class="bi bi-telephone-x-fill me-1"></i>Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ME = <?= (int)$user['id'] ?>;
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const BALI_TZ = 'Asia/Makassar';
let users = [], convType = 'group', peerId = null, lastMsgCount = 0;
let chatSummaries = { group: null, direct: {} };
let lastNotifId = 0, notifInitialized = false;

const userModalEl = document.getElementById('userModal');
const userModal = userModalEl ? new bootstrap.Modal(userModalEl) : null;
const callModal = new bootstrap.Modal(document.getElementById('callModal'));
const readersModal = new bootstrap.Modal(document.getElementById('readersModal'));

function esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }
function closeMobileChat() { document.body.classList.remove('chat-open'); }
function fmtDur(sec) {
    const s = Math.max(0, Number(sec) || 0);
    const m = String(Math.floor(s / 60)).padStart(2, '0');
    const r = String(s % 60).padStart(2, '0');
    return `${m}:${r}`;
}
function clipPreview(text, maxLen = 28) {
    const clean = String(text ?? '').replace(/\s+/g, ' ').trim();
    if (!clean) return '';
    return clean.length > maxLen ? `${clean.slice(0, maxLen).trimEnd()}...` : clean;
}
function formatBaliTime(input) {
    if (!input) return '';
    if (/^\d{2}:\d{2}$/.test(String(input).trim())) return String(input).trim();
    const raw = String(input).trim();
    const iso = raw.includes('T') ? raw : raw.replace(' ', 'T');
    const hasOffset = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(iso);
    const date = new Date(hasOffset ? iso : `${iso}+08:00`);
    if (Number.isNaN(date.getTime())) return raw.slice(11, 16);
    return new Intl.DateTimeFormat('id-ID', {
        timeZone: BALI_TZ,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    }).format(date).replace('.', ':');
}

// NOTIFIKASI PESAN MASUK
function playNotifSound() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        gain.gain.setValueAtTime(0.08, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(); osc.stop(ctx.currentTime + 0.2);
    } catch (_) {}
}

function showNotifToast(n) {
    const isDirect = n.conversation_type === 'direct';
    const title = isDirect ? `DM dari ${n.sender_name}` : `Group Chat • ${n.sender_name}`;
    const el = document.createElement('div');
    el.className = 'toast show shadow border-0 mb-2';
    el.style.cursor = 'pointer';
    el.innerHTML = `
        <div class="toast-header bg-success text-white">
            <i class="bi bi-chat-dots-fill me-2"></i>
            <strong class="me-auto small">${esc(title)}</strong>
            <small class="text-white-50 me-2">${esc(formatBaliTime(n.created_at || n.time_formatted))}</small>
            <button type="button" class="btn-close btn-close-white" onclick="this.closest('.toast').remove()"></button>
        </div>
        <div class="toast-body small bg-white text-dark">${esc(clipPreview(n.preview, 45))}</div>
    `;
    el.onclick = () => {
        if (isDirect) selectChat('direct', n.user_id);
        else selectChat('group', null);
        el.remove();
    };
    document.getElementById('toastContainer').appendChild(el);
    setTimeout(() => el.remove(), 5000);

    if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        new Notification(title, { body: clipPreview(n.preview, 60) });
    }
}

// NADA DERING TELEPON (Web Audio API)
let ringCtx = null, ringTimer = null;
function stopRingtone() {
    if (ringTimer) { clearInterval(ringTimer); ringTimer = null; }
    if (ringCtx) { ringCtx.close().catch(() => {}); ringCtx = null; }
}
function playTonePattern(mode = 'outgoing') {
    stopRingtone();
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    ringCtx = new AudioCtx();
    const burst = () => {
        if (!ringCtx || ringCtx.state === 'closed') return;
        const now = ringCtx.currentTime;
        const osc = ringCtx.createOscillator();
        const gain = ringCtx.createGain();
        osc.type = mode === 'incoming' ? 'triangle' : 'sine';
        if (mode === 'incoming') {
            osc.frequency.setValueAtTime(587.33, now);
            osc.frequency.setValueAtTime(783.99, now + 0.18);
        } else {
            osc.frequency.setValueAtTime(440, now);
        }
        gain.gain.setValueAtTime(0.001, now);
        gain.gain.exponentialRampToValueAtTime(0.12, now + 0.04);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
        osc.connect(gain); gain.connect(ringCtx.destination);
        osc.start(now); osc.stop(now + 0.6);
    };
    burst();
    ringTimer = setInterval(burst, mode === 'incoming' ? 1400 : 2200);
}

// INPUT & VOICE NOTE
const msgInput = document.getElementById('msgInput');
const micBtn = document.getElementById('micBtn');
const sendBtn = document.getElementById('sendBtn');
const attachInput = document.getElementById('attachmentInput');

function syncSendControls() {
    const hasText = msgInput.value.trim().length > 0;
    const hasFile = attachInput.files && attachInput.files.length > 0;
    micBtn.classList.toggle('d-none', hasText || hasFile);
    sendBtn.classList.toggle('d-none', !(hasText || hasFile));
}
msgInput.addEventListener('input', syncSendControls);
attachInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
        document.getElementById('attachName').textContent = this.files[0].name;
        document.getElementById('attachPreview').classList.remove('d-none');
    } else clearAttach();
    syncSendControls();
});
function clearAttach() {
    attachInput.value = '';
    document.getElementById('attachPreview').classList.add('d-none');
    syncSendControls();
}

let mediaRecorder = null, recStream = null, recChunks = [], recInterval = null, recSeconds = 0, recCancelFlag = false;
async function startRecording() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return alert('Browser tidak mendukung perekaman suara.');
    try {
        recStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        const mimeTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
        const mimeType = mimeTypes.find(t => MediaRecorder.isTypeSupported?.(t)) || '';
        mediaRecorder = mimeType ? new MediaRecorder(recStream, { mimeType }) : new MediaRecorder(recStream);
        recChunks = []; recSeconds = 0; recCancelFlag = false;
        document.getElementById('recTimer').textContent = '00:00';
        document.getElementById('recordingBar').classList.remove('d-none');
        document.getElementById('sendForm').classList.add('d-none');

        mediaRecorder.ondataavailable = (e) => { if (e.data && e.data.size > 0) recChunks.push(e.data); };
        mediaRecorder.onstop = async () => {
            clearInterval(recInterval);
            recStream?.getTracks().forEach(t => t.stop()); recStream = null;
            document.getElementById('recordingBar').classList.add('d-none');
            document.getElementById('sendForm').classList.remove('d-none');
            if (recCancelFlag || recChunks.length === 0) return;

            const blobType = mediaRecorder.mimeType || 'audio/webm';
            const ext = blobType.includes('mp4') ? 'm4a' : (blobType.includes('ogg') ? 'ogg' : 'webm');
            const file = new File(recChunks, `voice-note-${Date.now()}.${ext}`, { type: blobType });
            const fd = new FormData();
            fd.append('action', 'send_message');
            fd.append('conversation_type', convType);
            if (peerId) fd.append('recipient_id', peerId);
            fd.append('attachment', file);
            fd.append('attachment_duration', String(recSeconds));

            const res = await fetch('api.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') { await loadMessages(true); await pollSummaries(); }
            else alert(json.message);
        };
        mediaRecorder.start();
        recInterval = setInterval(() => {
            recSeconds++;
            document.getElementById('recTimer').textContent = fmtDur(recSeconds);
        }, 1000);
    } catch (err) { alert('Izin mikrofon ditolak: ' + err.message); }
}
function cancelRecording() { recCancelFlag = true; if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop(); }
function finishAndSendRecording() { recCancelFlag = false; if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop(); }

// USERS, PREVIEW SIDEBAR & UNREAD BADGE
async function loadUsers() {
    const res = await fetch('api.php?action=get_users');
    if (res.status === 401) return location.href = 'login.php';
    const json = await res.json();
    if (json.status === 'success') { users = json.data; renderChatList(); }
}

function renderChatList() {
    const q = document.getElementById('searchChat').value.toLowerCase();
    const box = document.getElementById('chatList');
    box.innerHTML = '';

    const gSum = chatSummaries.group || {};
    if ('group chat'.includes(q) || 'semua'.includes(q)) {
        const g = document.createElement('div');
        g.className = `chat-item ${convType === 'group' ? 'active' : ''}`;
        g.onclick = () => selectChat('group', null);
        const gBadge = (gSum.unread_count > 0 && convType !== 'group') ? `<span class="unread-badge">${gSum.unread_count}</span>` : '';
        const gRawPreview = gSum.last_message || 'Riko, Sukarma, Dona, Niko';
        const gTime = gSum.last_time ? `${formatBaliTime(gSum.last_time)} WITA` : '';
        g.innerHTML = `
            <div class="avatar" style="background:#008069;"><i class="bi bi-people-fill"></i></div>
            <div class="chat-item-body">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-bold text-truncate">Group Chat</span>
                    <small class="text-muted flex-shrink-0">${esc(gTime)}</small>
                </div>
                <div class="chat-preview-row">
                    <small class="chat-preview-text" title="${esc(gRawPreview)}">${esc(clipPreview(gRawPreview, 28))}</small>
                    ${gBadge}
                </div>
            </div>`;
        box.appendChild(g);
    }

    users.filter(u => u.id != ME && (u.name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q))).forEach(u => {
        const dSum = (chatSummaries.direct && chatSummaries.direct[u.id]) || {};
        const dBadge = (dSum.unread_count > 0 && !(convType === 'direct' && peerId == u.id)) ? `<span class="unread-badge">${dSum.unread_count}</span>` : '';
        const dRawPreview = dSum.last_message || (u.role + ' • ' + (u.phone || ''));
        const dTime = dSum.last_time ? `${formatBaliTime(dSum.last_time)} WITA` : '';
        const d = document.createElement('div');
        d.className = `chat-item ${convType === 'direct' && peerId == u.id ? 'active' : ''}`;
        d.onclick = () => selectChat('direct', u.id);
        d.innerHTML = `
            <div class="avatar" style="background:${esc(u.avatar_color)};">${esc(u.name.charAt(0).toUpperCase())}</div>
            <div class="chat-item-body">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-semibold text-truncate">${esc(u.name)}</span>
                    <small class="text-muted flex-shrink-0">${esc(dTime)}</small>
                </div>
                <div class="chat-preview-row">
                    <small class="chat-preview-text" title="${esc(dRawPreview)}">${esc(clipPreview(dRawPreview, 28))}</small>
                    ${dBadge}
                </div>
            </div>
            ${IS_ADMIN ? `<button class="btn btn-sm btn-light flex-shrink-0" onclick="event.stopPropagation();editUser(${u.id})"><i class="bi bi-pencil"></i></button>` : ''}
        `;
        box.appendChild(d);
    });
}
document.getElementById('searchChat').addEventListener('input', renderChatList);

async function pollSummaries() {
    const res = await fetch(`api.php?action=get_chat_summaries&since_id=${lastNotifId}`);
    if (!res.ok) return;
    const json = await res.json();
    if (json.status !== 'success') return;

    chatSummaries = json;
    renderChatList();

    const notices = json.notifications || [];
    if (!notifInitialized) {
        const maxId = Math.max(
            json.group?.last_id || 0,
            ...Object.values(json.direct || {}).map(x => x.last_id || 0),
            0
        );
        lastNotifId = maxId;
        notifInitialized = true;
        return;
    }

    if (notices.length > 0) {
        playNotifSound();
        notices.forEach(n => {
            lastNotifId = Math.max(lastNotifId, Number(n.id));
            const isCurrentGroup = convType === 'group' && n.conversation_type === 'group';
            const isCurrentDm = convType === 'direct' && n.conversation_type === 'direct' && peerId == n.user_id;
            if (!isCurrentGroup && !isCurrentDm) showNotifToast(n);
        });
    }
}

async function selectChat(type, id) {
    convType = type; peerId = id; lastMsgCount = 0;
    const callBtns = document.getElementById('callButtons');
    if (type === 'group') {
        document.getElementById('activeTitle').textContent = 'Group Chat';
        document.getElementById('activeSub').textContent = 'Semua anggota';
        document.getElementById('activeAvatar').style.background = '#008069';
        document.getElementById('activeAvatar').innerHTML = '<i class="bi bi-people-fill"></i>';
        callBtns.style.setProperty('display', 'none', 'important');
    } else {
        const peer = users.find(x => x.id == id);
        if (!peer) return;
        document.getElementById('activeTitle').textContent = peer.name;
        document.getElementById('activeSub').textContent = `${peer.role} • ${peer.phone || 'Chat Pribadi'}`;
        document.getElementById('activeAvatar').style.background = peer.avatar_color;
        document.getElementById('activeAvatar').textContent = peer.name.charAt(0).toUpperCase();
        callBtns.style.setProperty('display', 'flex', 'important');
    }
    renderChatList();
    document.body.classList.add('chat-open');
    await loadMessages(true);
    await pollSummaries();
}

async function openReadersModal(msgId) {
    const res = await fetch(`api.php?action=get_message_readers&message_id=${msgId}`);
    const json = await res.json();
    const box = document.getElementById('readersList');
    if (json.status !== 'success' || !json.data.length) {
        box.innerHTML = '<div class="p-3 text-muted small text-center">Belum ada anggota lain yang membaca.</div>';
    } else {
        box.innerHTML = json.data.map(r => `
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar" style="width:32px;height:32px;font-size:13px;background:${esc(r.avatar_color)};">${esc(r.name.charAt(0).toUpperCase())}</div>
                    <div class="small fw-semibold">${esc(r.name)}</div>
                </div>
                <small class="text-muted">${esc(formatBaliTime(r.read_at || r.read_time))} WITA</small>
            </div>
        `).join('');
    }
    readersModal.show();
}

async function loadMessages(autoScroll = true) {
    const url = `api.php?action=get_messages&type=${convType}&peer_id=${peerId || ''}`;
    const res = await fetch(url);
    if (res.status === 401) return location.href = 'login.php';
    const json = await res.json();
    if (json.status !== 'success') return;

    const box = document.getElementById('messagesBox');
    const msgs = json.data;
    const nearBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 90;

    box.innerHTML = '';
    msgs.forEach(m => {
        const out = m.user_id == ME;
        let media = '';
        if (m.attachment_type === 'image' && m.attachment_path) {
            media = `<a href="${esc(m.attachment_path)}" target="_blank"><img src="${esc(m.attachment_path)}" class="msg-img"></a>`;
        } else if (m.attachment_type === 'audio' && m.attachment_path) {
            const durLabel = m.attachment_duration !== null ? `<span class="small text-muted">${fmtDur(m.attachment_duration)}</span>` : '';
            media = `<div class="audio-wrap"><audio controls preload="metadata" src="${esc(m.attachment_path)}"></audio>${durLabel}</div>`;
        } else if (m.attachment_type === 'file' && m.attachment_path) {
            media = `<a href="${esc(m.attachment_path)}" download class="file-chip"><i class="bi bi-file-earmark-arrow-down-fill"></i><span>${esc(m.attachment_name)}</span></a>`;
        }

        const clickReader = (out && convType === 'group') ? `style="cursor:pointer" onclick="openReadersModal(${m.id})"` : '';
        const readIcon = out
            ? (m.is_read
                ? `<i class="bi bi-check2-all text-primary" ${clickReader} title="${esc(m.read_label || 'Dibaca')}"></i>`
                : `<i class="bi bi-check2 text-muted" ${clickReader} title="${esc(m.read_label || 'Terkirim')}"></i>`)
            : '';

        const timeText = `${formatBaliTime(m.created_at || m.time_formatted)} WITA`;
        const row = document.createElement('div');
        row.className = `bubble-row ${out ? 'out' : 'in'}`;
        row.innerHTML = `
            <div class="bubble ${out ? 'out' : 'in'}">
                ${(!out && convType === 'group') ? `<div class="fw-bold small mb-1" style="color:${esc(m.avatar_color)}">${esc(m.user_name)}</div>` : ''}
                ${media}
                ${m.message ? `<div>${esc(m.message)}</div>` : ''}
                <div class="meta">
                    <span>${esc(timeText)}</span>
                    ${readIcon}
                    ${m.can_delete ? `<i class="bi bi-trash" style="cursor:pointer" onclick="delMsg(${m.id})"></i>` : ''}
                </div>
            </div>
        `;
        box.appendChild(row);
    });
    if (autoScroll && (msgs.length > lastMsgCount || nearBottom)) box.scrollTop = box.scrollHeight;
    lastMsgCount = msgs.length;
}

document.getElementById('sendForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action', 'send_message');
    fd.append('conversation_type', convType);
    if (peerId) fd.append('recipient_id', peerId);
    const res = await fetch('api.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.status === 'success') {
        msgInput.value = '';
        clearAttach();
        await loadMessages(true);
        await pollSummaries();
    } else alert(json.message);
});

async function delMsg(id) {
    if (!confirm('Hapus pesan ini?')) return;
    const fd = new FormData(); fd.append('action', 'delete_message'); fd.append('id', id);
    await fetch('api.php', { method: 'POST', body: fd });
    await loadMessages(false);
    await pollSummaries();
}

// CRUD USER
function openUserModal() {
    document.getElementById('userModalTitle').textContent = 'Tambah User';
    document.getElementById('uId').value = '';
    document.getElementById('uUsername').value = '';
    document.getElementById('uName').value = '';
    document.getElementById('uPhone').value = '';
    document.getElementById('uRole').value = 'Member';
    document.getElementById('uPass').value = '';
    document.getElementById('uColor').value = '#008069';
    document.getElementById('btnDelUser').classList.add('d-none');
    userModal.show();
}
function editUser(id) {
    const u = users.find(x => x.id == id); if (!u) return;
    document.getElementById('userModalTitle').textContent = 'Edit User';
    document.getElementById('uId').value = u.id;
    document.getElementById('uUsername').value = u.username;
    document.getElementById('uName').value = u.name;
    document.getElementById('uPhone').value = u.phone || '';
    document.getElementById('uRole').value = u.role;
    document.getElementById('uPass').value = '';
    document.getElementById('uColor').value = u.avatar_color;
    document.getElementById('btnDelUser').classList.toggle('d-none', u.id == ME);
    userModal.show();
}
document.getElementById('userForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target); fd.append('action', 'save_user');
    const res = await fetch('api.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.status === 'success') { userModal.hide(); await loadUsers(); await pollSummaries(); } else alert(json.message);
});
async function delUser() {
    const id = document.getElementById('uId').value;
    if (!id || !confirm('Hapus user?')) return;
    const fd = new FormData(); fd.append('action', 'delete_user'); fd.append('id', id);
    await fetch('api.php', { method: 'POST', body: fd });
    userModal.hide(); await loadUsers(); await pollSummaries();
}

// WEBRTC CALLING
const RTC_CFG = { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] };
let pc = null, localStream = null, callPeerId = null, currentCallType = 'audio', pendingInvite = null;

async function sendSignal(calleeId, callType, signalType, payload = null) {
    const fd = new FormData();
    fd.append('action', 'send_signal'); fd.append('callee_id', calleeId);
    fd.append('call_type', callType); fd.append('signal_type', signalType);
    if (payload !== null) fd.append('payload', JSON.stringify(payload));
    await fetch('api.php', { method: 'POST', body: fd });
}
async function initMedia(type) {
    localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: type === 'video' });
    document.getElementById('localVideo').srcObject = localStream;
    pc = new RTCPeerConnection(RTC_CFG);
    localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
    pc.ontrack = (e) => { document.getElementById('remoteVideo').srcObject = e.streams[0]; };
    pc.onicecandidate = (e) => { if (e.candidate && callPeerId) sendSignal(callPeerId, currentCallType, 'candidate', e.candidate); };
}
async function startCall(type) {
    if (convType !== 'direct' || !peerId) return alert('Pilih chat pribadi untuk menelepon.');
    callPeerId = peerId; currentCallType = type;
    const peer = users.find(u => u.id == peerId);
    document.getElementById('callTitle').textContent = `${type === 'video' ? 'Video Call' : 'Telepon'} ke ${peer?.name || ''}`;
    document.getElementById('callStatus').textContent = 'Memanggil...';
    document.getElementById('incomingActions').classList.add('d-none');
    document.getElementById('activeCallActions').classList.remove('d-none');
    callModal.show();
    playTonePattern('outgoing');
    await initMedia(type);
    await sendSignal(callPeerId, type, 'invite');
    const offer = await pc.createOffer();
    await pc.setLocalDescription(offer);
    await sendSignal(callPeerId, type, 'offer', offer);
}
async function acceptCall() {
    if (!pendingInvite) return;
    stopRingtone();
    callPeerId = pendingInvite.caller_id; currentCallType = pendingInvite.call_type;
    document.getElementById('incomingActions').classList.add('d-none');
    document.getElementById('activeCallActions').classList.remove('d-none');
    document.getElementById('callStatus').textContent = 'Terhubung...';
    await initMedia(currentCallType);
    if (pendingInvite.offer) {
        await pc.setRemoteDescription(new RTCSessionDescription(pendingInvite.offer));
        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        await sendSignal(callPeerId, currentCallType, 'answer', answer);
    }
    pendingInvite = null;
}
async function rejectCall() { stopRingtone(); if (pendingInvite) await sendSignal(pendingInvite.caller_id, pendingInvite.call_type, 'reject'); cleanupCall(); callModal.hide(); }
async function hangupCall() { stopRingtone(); if (callPeerId) await sendSignal(callPeerId, currentCallType, 'hangup'); cleanupCall(); callModal.hide(); }
function cleanupCall() {
    stopRingtone();
    pc?.close(); pc = null;
    localStream?.getTracks().forEach(t => t.stop()); localStream = null;
    document.getElementById('localVideo').srcObject = null;
    document.getElementById('remoteVideo').srcObject = null;
    callPeerId = null; pendingInvite = null;
}
function toggleMute() { const t = localStream?.getAudioTracks()[0]; if (t) t.enabled = !t.enabled; }
function toggleCam() { const t = localStream?.getVideoTracks()[0]; if (t) t.enabled = !t.enabled; }

async function pollSignals() {
    const res = await fetch('api.php?action=poll_signals');
    if (!res.ok) return;
    const json = await res.json();
    if (json.status !== 'success') return;
    for (const s of json.data) {
        const data = s.payload ? JSON.parse(s.payload) : null;
        if (s.signal_type === 'invite') {
            pendingInvite = { caller_id: s.caller_id, call_type: s.call_type, offer: null };
            document.getElementById('callTitle').textContent = `Panggilan ${s.call_type === 'video' ? 'Video' : 'Suara'} dari ${s.caller_name}`;
            document.getElementById('callStatus').textContent = 'Panggilan masuk...';
            document.getElementById('incomingActions').classList.remove('d-none');
            document.getElementById('activeCallActions').classList.add('d-none');
            callModal.show();
            playTonePattern('incoming');
        } else if (s.signal_type === 'offer') {
            if (pendingInvite && pendingInvite.caller_id == s.caller_id) pendingInvite.offer = data;
        } else if (s.signal_type === 'answer' && pc) {
            stopRingtone();
            await pc.setRemoteDescription(new RTCSessionDescription(data));
            document.getElementById('callStatus').textContent = 'Terhubung';
        } else if (s.signal_type === 'candidate' && pc && data) {
            try { await pc.addIceCandidate(new RTCIceCandidate(data)); } catch (_) {}
        } else if (s.signal_type === 'reject' || s.signal_type === 'hangup') {
            stopRingtone();
            cleanupCall(); callModal.hide();
        }
    }
}

(async function init() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission().catch(() => {});
    }
    syncSendControls();
    await loadUsers();
    await pollSummaries();
    await loadMessages(true);
    setInterval(() => loadMessages(true), 2500);
    setInterval(pollSummaries, 2500);
    setInterval(pollSignals, 1500);
})();
</script>
</body>
</html>