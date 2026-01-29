<?php
header('Content-Type: application/json; charset=utf-8');

// Return a JSON error helper
function json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Invalid request method', 405);
}
$id = isset($_POST['id']) ? trim($_POST['id']) : '';
if ($id === '' || !is_numeric($id)) {
    json_error('ID manquant ou invalide');
}
require "db_connection.php";
try{
    $sql="SELECT  s.stud_id, CONCAT(s.fname,' ',s.lname ) AS student_name,
    c.name AS club_name, c.photo as club_photo, c.logo as club_logo FROM member m
    JOIN  student s  ON s.stud_id = m.student_id
    JOIN club c ON c.club_id = m.club_id WHERE c.club_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'members' => $members]);
} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log('Database error in get_members.php: ' . $e->getMessage());
    json_error('Database error: ' . $e->getMessage(), 500);
}

?>