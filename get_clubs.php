<?php
header('Content-Type: application/json;  charset=utf-8');

require "db_connection.php";
try{
$sql = "SELECT club_id, `name`, `description`, `slogan` FROM club";
$stmt = $conn->prepare($sql);
if(!$stmt->execute()){
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database query failed']);
    exit;
}

$clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// renvoie du JSON

 echo json_encode(['success' => true, 'clubs' => $clubs]);} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}
?>