<?php
require_once 'redis.php';
require_once 'mongo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents("php://input");
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $input = $decoded;
}

$sessionId = $input['session'] ?? '';

if (!$sessionId) {
    echo json_encode(['success' => false, 'message' => 'Session missing']);
    exit;
}

$userId = $redis->get("session:$sessionId");
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Invalid session']);
    exit;
}

$name = trim($input['name'] ?? '');
$age = isset($input['age']) ? (int)$input['age'] : null;
$dob = $input['dob'] ?? null;
$contact = trim($input['contact'] ?? '');

// MongoDB UPDATE using BulkWrite
$bulk = new MongoDB\Driver\BulkWrite();

$bulk->update(
    ['user_id' => (int)$userId],          // filter
    ['$set' => [
        'name' => $name,
        'age' => $age,
        'dob' => $dob,
        'contact' => $contact
    ]],
    ['upsert' => false]
);

$result = $manager->executeBulkWrite("internship.profiles", $bulk);

echo json_encode([
    'success' => true,
    'message' => 'Profile updated'
]);
