<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/config.php';
requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch($action) {

    case 'send':
        $subject = trim($_POST['subject'] ?? '');
        $body    = trim($_POST['body'] ?? '');
        $to_id   = (int)($_POST['to_id'] ?? 0);
        if (!$subject || !$body) jsonResponse(['success'=>false,'message'=>'Subject and message required.']);
        $db = getDB();
        // If user sends, to_id = 0 means send to all admins (first admin)
        if ($_SESSION['role'] !== 'admin' && !$to_id) {
            $admin = $db->query("SELECT id FROM users WHERE role='admin' ORDER BY id ASC LIMIT 1")->fetch();
            $to_id = $admin ? $admin['id'] : 0;
        }
        if (!$to_id) jsonResponse(['success'=>false,'message'=>'No recipient found.']);
        $db->prepare("INSERT INTO messages (from_id,to_id,subject,body) VALUES (?,?,?,?)")
           ->execute([$_SESSION['user_id'], $to_id, $subject, $body]);
        $msgId = $db->lastInsertId();
        // Notify recipient
        $fromName = $_SESSION['user_name'];
        addNotification($to_id, 'info', "New Message from {$fromName}", $subject);
        logActivity($_SESSION['user_id'], $_SESSION['user_name'], "Sent message: {$subject}", 'messages');
        jsonResponse(['success'=>true,'message'=>'Message sent!','id'=>$msgId]);
        break;

    case 'reply':
        $thread_id = (int)($_POST['thread_id'] ?? 0);
        $body      = trim($_POST['body'] ?? '');
        if (!$thread_id || !$body) jsonResponse(['success'=>false,'message'=>'Missing fields.']);
        $db = getDB();
        // Get original message to find the other party
        $orig = $db->prepare("SELECT * FROM messages WHERE id=?");
        $orig->execute([$thread_id]); $orig = $orig->fetch();
        if (!$orig) jsonResponse(['success'=>false,'message'=>'Thread not found.']);
        // Reply goes to the other person
        $to_id = ($orig['from_id'] == $_SESSION['user_id']) ? $orig['to_id'] : $orig['from_id'];
        $db->prepare("INSERT INTO messages (from_id,to_id,subject,body,thread_id) VALUES (?,?,?,?,?)")
           ->execute([$_SESSION['user_id'], $to_id, 'RE: '.$orig['subject'], $body, $thread_id]);
        addNotification($to_id, 'info', "Reply from {$_SESSION['user_name']}", 'RE: '.$orig['subject']);
        logActivity($_SESSION['user_id'], $_SESSION['user_name'], "Replied to message thread #{$thread_id}", 'messages');
        jsonResponse(['success'=>true,'message'=>'Reply sent!']);
        break;

    case 'list':
        $db = getDB();
        $uid = $_SESSION['user_id'];
        // Get thread starters (messages not replies) where user is involved
        $stmt = $db->prepare("
            SELECT m.*, 
                   fu.name as from_name, fu.avatar_path as from_avatar,
                   tu.name as to_name,
                   (SELECT COUNT(*) FROM messages r WHERE r.thread_id=m.id) as reply_count,
                   (SELECT COUNT(*) FROM messages r WHERE r.thread_id=m.id AND r.to_id=? AND r.is_read=0) as unread_replies
            FROM messages m
            JOIN users fu ON m.from_id=fu.id
            JOIN users tu ON m.to_id=tu.id
            WHERE m.thread_id IS NULL AND (m.from_id=? OR m.to_id=?)
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([$uid, $uid, $uid]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    case 'get_thread':
        $thread_id = (int)($_GET['thread_id'] ?? 0);
        if (!$thread_id) jsonResponse(['success'=>false,'message'=>'Invalid thread.']);
        $db = getDB();
        $uid = $_SESSION['user_id'];
        // Get original + all replies
        $stmt = $db->prepare("
            SELECT m.*, u.name as from_name, u.avatar_path as from_avatar
            FROM messages m JOIN users u ON m.from_id=u.id
            WHERE m.id=? OR m.thread_id=?
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$thread_id, $thread_id]);
        $msgs = $stmt->fetchAll();
        // Mark as read
        $db->prepare("UPDATE messages SET is_read=1 WHERE (thread_id=? OR id=?) AND to_id=?")
           ->execute([$thread_id, $thread_id, $uid]);
        jsonResponse(['success'=>true,'data'=>$msgs]);
        break;

    case 'unread_count':
        $db = getDB();
        $cnt = $db->prepare("SELECT COUNT(*) FROM messages WHERE to_id=? AND is_read=0");
        $cnt->execute([$_SESSION['user_id']]);
        jsonResponse(['success'=>true,'count'=>(int)$cnt->fetchColumn()]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $db = getDB();
        // Only admin or owner can delete
        $m = $db->prepare("SELECT * FROM messages WHERE id=?");
        $m->execute([$id]); $msg = $m->fetch();
        if (!$msg) jsonResponse(['success'=>false,'message'=>'Not found.']);
        if ($msg['from_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin')
            jsonResponse(['success'=>false,'message'=>'Unauthorized.']);
        $db->prepare("DELETE FROM messages WHERE id=? OR thread_id=?")->execute([$id,$id]);
        jsonResponse(['success'=>true,'message'=>'Deleted.']);
        break;

    // Public contact form (before login) — saves as guest message
    case 'contact_guest':
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body    = trim($_POST['body'] ?? '');
        if (!$name || !$email || !$subject || !$body)
            jsonResponse(['success'=>false,'message'=>'All fields required.']);
        $db = getDB();
        // Store as guest message (from_id=0)
        // Get first admin ID (fallback to 1)
        $admin = $db->query("SELECT id FROM users WHERE role='admin' ORDER BY id ASC LIMIT 1")->fetch();
        $admin_id = $admin ? $admin['id'] : 1;
        try {
            $db->prepare("INSERT INTO messages (from_id,to_id,subject,body,guest_name,guest_email) VALUES (0,?,?,?,?,?)")
               ->execute([$admin_id, $subject, $body, $name, $email]);
        } catch(Exception $e) {
            // Try without guest columns (older DB)
            $db->prepare("INSERT INTO messages (from_id,to_id,subject,body) VALUES (0,?,?,?)")
               ->execute([$admin_id, $subject.' [From: '.$name.' <'.$email.'>]', $body]);
        }
        // Notify all admins
        $admins = $db->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
        foreach($admins as $a)
            addNotification($a['id'], 'info', "Guest Message from {$name}", $subject);
        jsonResponse(['success'=>true,'message'=>'Message sent! We will get back to you soon.']);
        break;

    default:
        jsonResponse(['success'=>false,'message'=>'Invalid action.'], 400);
}
?>
