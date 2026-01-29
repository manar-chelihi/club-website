<?php
header('Content-Type: application/json; charset=utf-8');
require "db_connection.php";
try{
    $sql="SELECT department_id, name FROM department";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'departments' => $departments]);
} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log('Database error in get_departments.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}