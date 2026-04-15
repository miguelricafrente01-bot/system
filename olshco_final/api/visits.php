<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/config.php';
requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch($action) {

    case 'list':
        $db = getDB();
        $month = $_GET['month'] ?? date('Y-m');
        $stmt = $db->prepare("
            SELECT v.*, s.school_name,
                   u.name as created_by_name
            FROM school_visits v
            LEFT JOIN schools s ON v.school_id=s.id
            LEFT JOIN users u ON v.user_id=u.id
            WHERE DATE_FORMAT(v.visit_date,'%Y-%m')=?
            ORDER BY v.visit_date ASC
        ");
        $stmt->execute([$month]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    case 'all_schools':
        // Schools from DB + custom school_name field
        $db = getDB();
        $rows = $db->query("SELECT id, school_name FROM schools WHERE status='active' ORDER BY school_name ASC")->fetchAll();
        jsonResponse(['success'=>true,'data'=>$rows]);
        break;

    case 'create':
        // Admin only
        requireAdmin();
        $db = getDB();
        $school_id   = (int)($_POST['school_id'] ?? 0);
        $custom_school = trim($_POST['custom_school'] ?? '');
        $date        = $_POST['visit_date'] ?? '';
        $purpose     = trim($_POST['purpose'] ?? '');
        $notes       = trim($_POST['notes'] ?? '');
        $status      = $_POST['status'] ?? 'planned';
        if (!$date || !$purpose) jsonResponse(['success'=>false,'message'=>'Date and purpose required.']);
        // Handle custom school name (not in DB)
        $school_name_override = null;
        if (!$school_id && $custom_school) {
            $school_name_override = $custom_school;
        } elseif (!$school_id) {
            jsonResponse(['success'=>false,'message'=>'Please select or enter a school.']);
        }
        $db->prepare("INSERT INTO school_visits (school_id,user_id,visit_date,purpose,notes,status,custom_school) VALUES (?,?,?,?,?,?,?)")
           ->execute([$school_id, $_SESSION['user_id'], $date, $purpose, $notes, $status, $school_name_override]);
        logActivity($_SESSION['user_id'], $_SESSION['user_name'], "Scheduled visit on {$date}: {$purpose}", 'visits');
        jsonResponse(['success'=>true,'message'=>'Visit scheduled!','id'=>$db->lastInsertId()]);
        break;

    case 'update':
        requireAdmin();
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'planned';
        $notes  = trim($_POST['notes'] ?? '');
        $db = getDB();
        $v = $db->prepare("SELECT id FROM school_visits WHERE id=?");
        $v->execute([$id]); 
        if (!$v->fetch()) jsonResponse(['success'=>false,'message'=>'Visit not found.']);
        $db->prepare("UPDATE school_visits SET status=?,notes=? WHERE id=?")->execute([$status,$notes,$id]);
        logActivity($_SESSION['user_id'], $_SESSION['user_name'], "Updated visit #{$id} to {$status}", 'visits');
        jsonResponse(['success'=>true,'message'=>'Visit updated!']);
        break;

    case 'delete':
        requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        getDB()->prepare("DELETE FROM school_visits WHERE id=?")->execute([$id]);
        logActivity($_SESSION['user_id'], $_SESSION['user_name'], "Deleted visit #{$id}", 'visits');
        jsonResponse(['success'=>true,'message'=>'Visit deleted.']);
        break;

    default:
        jsonResponse(['success'=>false,'message'=>'Invalid action.'], 400);
}
?>
