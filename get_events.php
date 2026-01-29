<?php
header('Content-Type: application/json; charset=utf-8');

// Return a JSON error helper
function json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

require "db_connection.php";

try{
    $sql="SELECT event_id , `description`, `date`, `event_title`, `photo`
    FROM `event` ";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'events' => $events]);
} catch (PDOException $e) {
    json_error('Database error: ' . $e->getMessage(), 500);
}