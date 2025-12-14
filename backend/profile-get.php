<?php
require_once 'db.php';
require_once 'redis.php';
require_once 'mongo.php';

$sessionId = $_GET['session'] ?? '';

if (!$sessionId) {
    echo json_encode(["success" => false, "message" => "Session missing"]);
    exit;
}

$userId = $redis->get("session:$sessionId");
if (!$userId) {
    echo json_encode(["success" => false, "message" => "Invalid session"]);
    exit;
}

// MongoDB query
$query = new MongoDB\Driver\Query([
    'user_id' => (int)$userId
]);

$cursor = $manager->executeQuery($mongoNamespace, $query);
$profile = current($cursor->toArray());

if (!$profile) {
    echo json_encode(["success" => false, "message" => "Profile not found"]);
    exit;
}

echo json_encode([
    "success" => true,
    "data" => [
        "name" => $profile->name ?? '',
        "age" => $profile->age ?? '',
        "dob" => $profile->dob ?? '',
        "contact" => $profile->contact ?? ''
    ]
]);
