<?php
// backend/register.php

require_once 'db.php';    // MySQL connection ($conn)
require_once 'mongo.php'; // MongoDB Manager ($manager)

header('Content-Type: application/json');

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Accept JSON or form-data
$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents("php://input");
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

// Get inputs
$name     = isset($input['name']) ? trim($input['name']) : '';
$email    = isset($input['email']) ? trim($input['email']) : '';
$password = isset($input['password']) ? $input['password'] : '';
$age      = isset($input['age']) ? (int)$input['age'] : null;
$dob      = isset($input['dob']) ? $input['dob'] : null; // YYYY-MM-DD
$contact  = isset($input['contact']) ? trim($input['contact']) : null;

// Validate
if ($name === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Name, email and password are required']);
    exit;
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// =======================
// INSERT INTO MYSQL
// =======================
$stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'MySQL prepare failed']);
    exit;
}

$stmt->bind_param("ss", $email, $hashedPassword);

if (!$stmt->execute()) {
    http_response_code(400);
    echo json_encode([
        'error' => 'User already exists or insert failed',
        'mysql_error' => $stmt->error
    ]);
    exit;
}

$user_id = $stmt->insert_id;
$stmt->close();

// =======================
// INSERT INTO MONGODB
// =======================
try {
    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->insert([
        "user_id"    => (int)$user_id,
        "name"       => $name,
        "age"        => $age,
        "dob"        => $dob,
        "contact"    => $contact,
        "created_at" => new MongoDB\BSON\UTCDateTime()
    ]);

    $manager->executeBulkWrite("internship.profiles", $bulk);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'MongoDB insert failed',
        'message' => $e->getMessage()
    ]);
    exit;
}

// =======================
// SUCCESS RESPONSE
// =======================
echo json_encode([
    'success' => true,
    'user_id' => $user_id
]);
