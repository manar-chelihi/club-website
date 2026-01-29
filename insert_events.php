<?php
// insert_events.php
header('Content-Type: application/json; charset=utf-8');
function json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
    json_error('Invalid request method. Use POST.', 405);
}
$eventTitle = isset($_POST['eventTitle']) ? trim($_POST['eventTitle']) : '';
$eventDescription = isset($_POST['eventDescription']) ? trim($_POST['eventDescription']) : '';
$eventDate = isset($_POST['eventDate']) ? trim($_POST['eventDate']) : '';
$eventImage = isset($_FILES['eventImage']) ? $_FILES['eventImage'] : null;
$errors = [];

// Basic validation
if ($eventTitle === '') $errors[] = 'Event title is required.';
if ($eventDescription === '') $errors[] = 'Event description is required.';
if ($eventDate === '') $errors[] = 'Event date is required.';
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}


$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

function validateImageFile($file, $name, &$errors, $allowedTypes) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "the file $name is required.";
        return false;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = " $name (code: {$file['error']}).";
        return false;
    }
    if (!in_array($file['type'], $allowedTypes)) {
        $errors[] = "Type de fichier invalide pour $name ({$file['type']}).";
        return false;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = "$name doit être inférieur à 2MB.";
        return false;
    }
    return true;
}

validateImageFile($eventImage, 'eventImage', $errors, $allowedTypes);

function uploadImageFile($file, $folder) {
    @mkdir($folder, 0777, true);
    if (!is_dir($folder)) {
        return [false, "Impossible de créer le dossier $folder"];
    }
    $safeName = uniqid('img_') . '_' . basename($file['name']);
    $target = rtrim($folder, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return [false, "Impossible d'enregistrer le fichier {$file['name']}"];
    }
    return [true, $target];
}

list($uploadSuccess, $ImagePath) = uploadImageFile($eventImage, 'uploads/events/');
if (!$uploadSuccess) {
    json_error($ImagePath, 500);
}

require 'db_connection.php';
try {

    $sql = 'INSERT INTO `event` (`photo`,`description`, `date`, `event_title`) VALUES (:photo, :description, :event_date, :event_title)';
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':photo', $ImagePath);
    $stmt->bindValue(':description', $eventDescription);
    $stmt->bindValue(':event_date', $eventDate);
    $stmt->bindValue(':event_title', $eventTitle);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Event inserted successfully']);
    } else {
        json_error('Failed to insert event.');
    }
} catch (PDOException $e) {
    json_error('Database error: ' . $e->getMessage(), 500);
}