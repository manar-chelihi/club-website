<?php
header('Content-Type: application/json; charset=utf-8');

function json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Invalid request method. Use POST.', 405);
}

require 'db_connection.php';

$fname = trim($_POST['student_fname'] ?? '');
$lname = trim($_POST['student_lname'] ?? '');
$email = trim($_POST['studentEmail'] ?? '');
$studentClub = trim($_POST['studentClub'] ?? '');

$errors = [];

if ($fname === '' || strlen($fname) < 2) $errors[] = 'Prénom invalide';
if ($lname === '' || strlen($lname) < 2) $errors[] = 'Nom invalide';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide';
if ($studentClub === '') $errors[] = 'Club requis';

if ($errors) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    $conn->beginTransaction();

    //  Student
    $stmt = $conn->prepare("SELECT stud_id FROM student WHERE email = ?");
    $stmt->execute([$email]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student) {
        $student_id = (int)$student['stud_id'];
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO student (fname, lname, email) VALUES (?, ?, ?)"
        );
       if( $stmt->execute([$fname, $lname, $email])){ $student_id = (int)$conn->lastInsertId();}
       else throw new Exception("insert into student failed");
       
    }

    //  Club
    $stmt = $conn->prepare("SELECT club_id FROM club WHERE name = ?");
   if( !$stmt->execute([$studentClub])){
    throw new Exception("select club_id failed");
   };
    $club = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$club) {
        $conn->rollBack();
        json_error("Club not found: $studentClub", 404);
    }

    $club_id = (int)$club['club_id'];

    //  Departments
    $stmt = $conn->prepare(
        "SELECT dept_id FROM club_department WHERE club_id = ?"
    );
    if(!$stmt->execute([$club_id])) throw new Exception("fail to select from club_department");
    $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!$departments) {
        $conn->rollBack();
        json_error("No departments for this club", 404);
    }

    $added = [];
    $existing = [];

    //  Memberships
    $check = $conn->prepare(
        "SELECT 1 FROM member
         WHERE student_id = ? AND department_id = ? AND club_id = ?"
    );

    $insert = $conn->prepare(
        "INSERT IGNORE INTO member (student_id, department_id, club_id)
         VALUES (?, ?, ?)"
    );

    

    foreach ($departments as $dept_id) {
       if( $check->execute([$student_id, $dept_id, $club_id])){;

        if ($check->fetch()) {
            $existing[] = $dept_id;
        } else {
            $insert->execute([$student_id, $dept_id, $club_id]);
            $added[] = $dept_id;
        }
    }
    
    else {throw new Exception("Failed to check membership");exit;}
    }
    $conn->commit();

    //  UNE SEULE RÉPONSE
    echo json_encode([
        'success' => true,
        'student_id' => $student_id,
        'club_id' => $club_id,
        'memberships_added' => $added,
        'memberships_existing' => $existing
    ]);
    exit;

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error'
    ]);
    echo $e->getMessage();
    exit;
}
