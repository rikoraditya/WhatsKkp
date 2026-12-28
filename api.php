<?php
// api.php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$authUser = require_login_json();
$action = $_REQUEST['action'] ?? '';

$baliTz = new DateTimeZone('Asia/Makassar');
try {
    $pdo->exec("SET time_zone = '+08:00'");
} catch (Throwable $e) {
    // Abaikan jika server memblokir SET time_zone pada sesi tertentu
}

function to_bali_iso(?string $dt, DateTimeZone $tz): ?string {
    if (!$dt) {
        return null;
    }
    try {
        $obj = new DateTimeImmutable($dt, $tz);
        return $obj->setTimezone($tz)->format(DateTimeInterface::ATOM);
    } catch (Throwable $e) {
        return null;
    }
}

function format_bali_hm(?string $dt, DateTimeZone $tz): string {
    if (!$dt) {
        return '';
    }
    try {
        $obj = new DateTimeImmutable($dt, $tz);
        return $obj->setTimezone($tz)->format('H:i');
    } catch (Throwable $e) {
        return substr($dt, 11, 5);
    }
}

function format_preview_text(array $m, bool $includeSender, int $me): string {
    $prefix = '';
    if ($includeSender) {
        $prefix = ((int)$m['user_id'] === $me) ? 'Anda: ' : (($m['sender_name'] ?? 'User') . ': ');
    }
    if (!empty($m['message'])) {
        return $prefix . $m['message'];
    }
    return match ($m['attachment_type'] ?? 'none') {
        'audio' => $prefix . 'Pesan suara',
        'image' => $prefix . 'Foto',
        'file'  => $prefix . ($m['attachment_name'] ?? 'Berkas'),
        default => $prefix . 'Pesan',
    };
}

try {
    switch ($action) {
        case 'get_users':
            $stmt = $pdo->query("SELECT id, username, name, phone, role, avatar_color, created_at FROM users ORDER BY id ASC");
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'save_user':
            if ($authUser['role'] !== 'Admin') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Hanya Admin yang boleh menambah/mengedit user.']);
                exit;
            }
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            $username = strtolower(trim($_POST['username'] ?? ''));
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $role = $_POST['role'] ?? 'Member';
            $color = trim($_POST['avatar_color'] ?? '#008069');
            $password = $_POST['password'] ?? '';

            if (!in_array($role, ['Admin', 'Moderator', 'Member'], true)) {
                $role = 'Member';
            }
            if ($username === '' || $name === '') {
                echo json_encode(['status' => 'error', 'message' => 'Username dan nama wajib diisi.']);
                exit;
            }

            if ($id) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET username=?, password_hash=?, name=?, phone=?, role=?, avatar_color=? WHERE id=?");
                    $stmt->execute([$username, $hash, $name, $phone, $role, $color, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username=?, name=?, phone=?, role=?, avatar_color=? WHERE id=?");
                    $stmt->execute([$username, $name, $phone, $role, $color, $id]);
                }
                if ((int)$authUser['id'] === $id) {
                    $_SESSION['user'] = array_merge($_SESSION['user'], compact('username', 'name', 'phone', 'role') + ['avatar_color' => $color]);
                }
                echo json_encode(['status' => 'success', 'message' => 'User diperbarui.']);
            } else {
                if (strlen($password) < 6) {
                    echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter.']);
                    exit;
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, name, phone, role, avatar_color) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$username, $hash, $name, $phone, $role, $color]);
                echo json_encode(['status' => 'success', 'message' => 'User ditambahkan.']);
            }
            break;

        case 'delete_user':
            if ($authUser['role'] !== 'Admin') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Hanya Admin yang boleh menghapus user.']);
                exit;
            }
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0 || $id === (int)$authUser['id']) {
                echo json_encode(['status' => 'error', 'message' => 'Tidak bisa menghapus akun sendiri.']);
                exit;
            }
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'User dihapus.']);
            break;

        case 'get_chat_summaries':
            $me = (int)$authUser['id'];

            $gStmt = $pdo->query("
                SELECT m.id, m.user_id, m.message, m.attachment_type, m.attachment_name, m.created_at, u.name AS sender_name
                FROM messages m
                JOIN users u ON m.user_id = u.id
                WHERE m.conversation_type = 'group'
                ORDER BY m.id DESC
                LIMIT 1
            ");
            $groupLast = $gStmt->fetch();

            $gUnreadStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM messages m
                WHERE m.conversation_type = 'group'
                  AND m.user_id <> ?
                  AND NOT EXISTS (
                      SELECT 1 FROM message_reads mr WHERE mr.message_id = m.id AND mr.user_id = ?
                  )
            ");
            $gUnreadStmt->execute([$me, $me]);
            $groupUnread = (int)$gUnreadStmt->fetchColumn();

            $uStmt = $pdo->prepare("SELECT id FROM users WHERE id <> ?");
            $uStmt->execute([$me]);
            $peers = $uStmt->fetchAll(PDO::FETCH_COLUMN);

            $dmSummaries = [];
            foreach ($peers as $peerId) {
                $peerId = (int)$peerId;
                $dStmt = $pdo->prepare("
                    SELECT m.id, m.user_id, m.message, m.attachment_type, m.attachment_name, m.created_at
                    FROM messages m
                    WHERE m.conversation_type = 'direct'
                      AND ((m.user_id = ? AND m.recipient_id = ?) OR (m.user_id = ? AND m.recipient_id = ?))
                    ORDER BY m.id DESC
                    LIMIT 1
                ");
                $dStmt->execute([$me, $peerId, $peerId, $me]);
                $last = $dStmt->fetch();

                $uReadStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM messages m
                    WHERE m.conversation_type = 'direct'
                      AND m.user_id = ?
                      AND m.recipient_id = ?
                      AND NOT EXISTS (
                          SELECT 1 FROM message_reads mr WHERE mr.message_id = m.id AND mr.user_id = ?
                      )
                ");
                $uReadStmt->execute([$peerId, $me, $me]);
                $unread = (int)$uReadStmt->fetchColumn();

                $dmSummaries[$peerId] = [
                    'last_message'     => $last ? format_preview_text($last, false, $me) : 'Belum ada pesan',
                    'last_time'        => $last ? format_bali_hm($last['created_at'], $baliTz) : '',
                    'last_created_iso' => $last ? to_bali_iso($last['created_at'], $baliTz) : null,
                    'last_id'          => $last ? (int)$last['id'] : 0,
                    'unread_count'     => $unread,
                ];
            }

            $sinceId = (int)($_GET['since_id'] ?? 0);
            $notifStmt = $pdo->prepare("
                SELECT m.id, m.user_id, m.conversation_type, m.recipient_id, m.message, m.attachment_type, m.attachment_name, m.created_at, u.name AS sender_name
                FROM messages m
                JOIN users u ON m.user_id = u.id
                WHERE m.id > ?
                  AND m.user_id <> ?
                  AND (
                      m.conversation_type = 'group'
                      OR (m.conversation_type = 'direct' AND m.recipient_id = ?)
                  )
                ORDER BY m.id ASC
                LIMIT 10
            ");
            $notifStmt->execute([$sinceId, $me, $me]);
            $newNotices = $notifStmt->fetchAll();
            foreach ($newNotices as &$n) {
                $n['preview'] = format_preview_text($n, true, $me);
                $n['created_at_iso'] = to_bali_iso($n['created_at'], $baliTz);
                $n['time_formatted'] = format_bali_hm($n['created_at'], $baliTz);
            }

            echo json_encode([
                'status' => 'success',
                'timezone' => 'Asia/Makassar',
                'group' => [
                    'last_message'     => $groupLast ? format_preview_text($groupLast, true, $me) : 'Belum ada pesan grup',
                    'last_time'        => $groupLast ? format_bali_hm($groupLast['created_at'], $baliTz) : '',
                    'last_created_iso' => $groupLast ? to_bali_iso($groupLast['created_at'], $baliTz) : null,
                    'last_id'          => $groupLast ? (int)$groupLast['id'] : 0,
                    'unread_count'     => $groupUnread,
                ],
                'direct' => $dmSummaries,
                'notifications' => $newNotices,
            ]);
            break;

        case 'get_message_readers':
            $msgId = (int)($_GET['message_id'] ?? 0);
            if ($msgId <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID pesan tidak valid.']);
                exit;
            }
            $mStmt = $pdo->prepare("SELECT id, user_id, conversation_type FROM messages WHERE id = ?");
            $mStmt->execute([$msgId]);
            $msg = $mStmt->fetch();
            if (!$msg) {
                echo json_encode(['status' => 'error', 'message' => 'Pesan tidak ditemukan.']);
                exit;
            }

            $rStmt = $pdo->prepare("
                SELECT u.id, u.name, u.role, u.avatar_color, mr.read_at
                FROM message_reads mr
                JOIN users u ON mr.user_id = u.id
                WHERE mr.message_id = ? AND mr.user_id <> ?
                ORDER BY mr.read_at ASC
            ");
            $rStmt->execute([$msgId, (int)$msg['user_id']]);
            $readers = $rStmt->fetchAll();
            foreach ($readers as &$r) {
                $r['read_at_iso'] = to_bali_iso($r['read_at'], $baliTz);
                $r['read_time'] = format_bali_hm($r['read_at'], $baliTz);
            }
            echo json_encode(['status' => 'success', 'data' => $readers]);
            break;

        case 'get_messages':
            $type = ($_GET['type'] ?? 'group') === 'direct' ? 'direct' : 'group';
            $peerId = (int)($_GET['peer_id'] ?? 0);

            if ($type === 'direct') {
                if ($peerId <= 0) {
                    echo json_encode(['status' => 'success', 'data' => []]);
                    exit;
                }
                $stmt = $pdo->prepare("
                    SELECT m.*, u.name AS user_name, u.role AS user_role, u.avatar_color
                    FROM messages m
                    JOIN users u ON m.user_id = u.id
                    WHERE m.conversation_type = 'direct'
                      AND ((m.user_id = ? AND m.recipient_id = ?) OR (m.user_id = ? AND m.recipient_id = ?))
                    ORDER BY m.created_at ASC, m.id ASC
                ");
                $stmt->execute([$authUser['id'], $peerId, $peerId, $authUser['id']]);
            } else {
                $stmt = $pdo->query("
                    SELECT m.*, u.name AS user_name, u.role AS user_role, u.avatar_color
                    FROM messages m
                    JOIN users u ON m.user_id = u.id
                    WHERE m.conversation_type = 'group'
                    ORDER BY m.created_at ASC, m.id ASC
                ");
            }

            $messages = $stmt->fetchAll();

            $markIds = [];
            foreach ($messages as $m) {
                if ((int)$m['user_id'] !== (int)$authUser['id']) {
                    $markIds[] = (int)$m['id'];
                }
            }
            if ($markIds) {
                $userIdInt = (int)$authUser['id'];
                $vals = implode(',', array_fill(0, count($markIds), "(?, {$userIdInt})"));
                $pdo->prepare("INSERT IGNORE INTO message_reads (message_id, user_id) VALUES {$vals}")->execute($markIds);
            }

            $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $ownIds = array_values(array_map(
                fn($m) => (int)$m['id'],
                array_filter($messages, fn($m) => (int)$m['user_id'] === (int)$authUser['id'])
            ));
            $readMap = [];

            if ($ownIds) {
                $in = implode(',', array_fill(0, count($ownIds), '?'));
                $rStmt = $pdo->prepare("
                    SELECT message_id, GROUP_CONCAT(user_id) AS readers
                    FROM message_reads
                    WHERE message_id IN ($in)
                    GROUP BY message_id
                ");
                $rStmt->execute($ownIds);
                foreach ($rStmt->fetchAll() as $row) {
                    $readMap[(int)$row['message_id']] = array_map('intval', explode(',', $row['readers']));
                }
            }

            foreach ($messages as &$m) {
                $m['created_at_iso'] = to_bali_iso($m['created_at'], $baliTz);
                $m['time_formatted'] = format_bali_hm($m['created_at'], $baliTz);
                $m['can_delete'] = (
                    (int)$m['user_id'] === (int)$authUser['id'] ||
                    ($type === 'group' && in_array($authUser['role'], ['Admin', 'Moderator'], true))
                );

                $readers = $readMap[(int)$m['id']] ?? [];
                if ($type === 'direct') {
                    $m['is_read'] = in_array((int)$m['recipient_id'], $readers, true);
                    $m['read_label'] = $m['is_read'] ? 'Dibaca' : 'Terkirim';
                } else {
                    $otherReaders = array_values(array_filter($readers, fn($uid) => $uid !== (int)$m['user_id']));
                    $needed = max(0, $totalUsers - 1);
                    $m['is_read'] = ($needed > 0 && count($otherReaders) >= $needed);
                    $m['read_count'] = count($otherReaders);
                    $m['read_label'] = $m['is_read'] ? 'Semua baca' : (count($otherReaders) . "/{$needed} baca");
                }
            }

            echo json_encode(['status' => 'success', 'data' => $messages]);
            break;

        case 'send_message':
            $type = ($_POST['conversation_type'] ?? 'group') === 'direct' ? 'direct' : 'group';
            $recipientId = $type === 'direct' ? (int)($_POST['recipient_id'] ?? 0) : null;
            $message = trim($_POST['message'] ?? '');
            $attachmentPath = null;
            $attachmentName = null;
            $attachmentType = 'none';
            $attachmentDuration = null;

            if ($type === 'direct' && $recipientId <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Pilih penerima chat pribadi.']);
                exit;
            }

            if (!empty($_FILES['attachment']['name'])) {
                $file = $_FILES['attachment'];
                if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_FILE_SIZE) {
                    echo json_encode(['status' => 'error', 'message' => 'File tidak valid atau melebihi 10 MB.']);
                    exit;
                }
                $originalName = basename($file['name']);
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                $allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $allowedAudio  = ['webm', 'ogg', 'mp4', 'm4a', 'wav'];
                $allowedDocs   = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'txt', 'csv'];

                if (in_array($ext, $allowedImages, true)) {
                    $attachmentType = 'image';
                } elseif (in_array($ext, $allowedAudio, true)) {
                    $attachmentType = 'audio';
                    if (isset($_POST['attachment_duration']) && $_POST['attachment_duration'] !== '') {
                        $attachmentDuration = max(0, (int)$_POST['attachment_duration']);
                    }
                } elseif (in_array($ext, $allowedDocs, true)) {
                    $attachmentType = 'file';
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Ekstensi file tidak diizinkan.']);
                    exit;
                }

                $safeName = bin2hex(random_bytes(12)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $safeName)) {
                    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file.']);
                    exit;
                }
                $attachmentPath = UPLOAD_URL . $safeName;
                $attachmentName = $originalName;
            }

            if ($message === '' && $attachmentType === 'none') {
                echo json_encode(['status' => 'error', 'message' => 'Pesan atau lampiran kosong.']);
                exit;
            }

            $nowBali = (new DateTimeImmutable('now', $baliTz))->format('Y-m-d H:i:s');
            $stmt = $pdo->prepare("
                INSERT INTO messages (user_id, conversation_type, recipient_id, message, attachment_path, attachment_name, attachment_type, attachment_duration, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $authUser['id'], $type, $recipientId,
                $message !== '' ? $message : null,
                $attachmentPath, $attachmentName, $attachmentType, $attachmentDuration,
                $nowBali
            ]);

            $msgId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT IGNORE INTO message_reads (message_id, user_id, read_at) VALUES (?, ?, ?)")
                ->execute([$msgId, $authUser['id'], $nowBali]);

            echo json_encode(['status' => 'success']);
            break;

        case 'delete_message':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
            $stmt->execute([$id]);
            $msg = $stmt->fetch();
            if (!$msg) {
                echo json_encode(['status' => 'error', 'message' => 'Pesan tidak ditemukan.']);
                exit;
            }
            $canDelete = (
                (int)$msg['user_id'] === (int)$authUser['id'] ||
                ($msg['conversation_type'] === 'group' && in_array($authUser['role'], ['Admin', 'Moderator'], true))
            );
            if (!$canDelete) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Tidak ada akses hapus.']);
                exit;
            }
            if (!empty($msg['attachment_path'])) {
                $fp = __DIR__ . '/' . $msg['attachment_path'];
                if (is_file($fp)) {
                    @unlink($fp);
                }
            }
            $pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$id]);
            echo json_encode(['status' => 'success']);
            break;

        case 'send_signal':
            $calleeId = (int)($_POST['callee_id'] ?? 0);
            $callType = ($_POST['call_type'] ?? 'audio') === 'video' ? 'video' : 'audio';
            $signalType = $_POST['signal_type'] ?? '';
            $payload = $_POST['payload'] ?? null;

            $allowed = ['invite', 'offer', 'answer', 'candidate', 'reject', 'hangup'];
            if ($calleeId <= 0 || !in_array($signalType, $allowed, true)) {
                echo json_encode(['status' => 'error', 'message' => 'Signal tidak valid.']);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO call_signals (caller_id, callee_id, call_type, signal_type, payload)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$authUser['id'], $calleeId, $callType, $signalType, $payload]);
            echo json_encode(['status' => 'success']);
            break;

        case 'poll_signals':
            $stmt = $pdo->prepare("
                SELECT s.*, u.name AS caller_name, u.avatar_color AS caller_color
                FROM call_signals s
                JOIN users u ON s.caller_id = u.id
                WHERE s.callee_id = ? AND s.is_read = 0
                ORDER BY s.id ASC
            ");
            $stmt->execute([$authUser['id']]);
            $rows = $stmt->fetchAll();
            if ($rows) {
                $ids = array_column($rows, 'id');
                $in = implode(',', array_fill(0, count($ids), '?'));
                $pdo->prepare("UPDATE call_signals SET is_read = 1 WHERE id IN ($in)")->execute($ids);
            }
            echo json_encode(['status' => 'success', 'data' => $rows]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Aksi tidak dikenal.']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . $e->getMessage()]);
}