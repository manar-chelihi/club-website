<?php
header('Content-Type: application/json; charset=utf-8');

require "db_connection.php";

try {
    $sql = "
        SELECT 
            s.stud_id,
            s.email,
            CONCAT(s.fname,' ',s.lname) AS student_name,
            c.name AS club_name
        FROM student s
        LEFT JOIN member m ON s.stud_id = m.student_id
        LEFT JOIN club c ON c.club_id = m.club_id
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    echo json_encode(['students' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
