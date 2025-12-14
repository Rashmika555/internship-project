<?php
// backend/login.php
require_once 'db.php';
require_once 'redis.php';
$REDIS_TTL_SECONDS = 3600; // session valid for 1 hour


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

$email = isset($input['email']) ? trim($input['email']) : '';
$password = isset($input['password']) ? $input['password'] : '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password required']);
    exit;
}

// Fetch user
$stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit;
}
$stmt->bind_result($id, $hash);
$stmt->fetch();
$stmt->close();

if (!password_verify($password, $hash)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit;
}

// Create session ID and store in Redis
$sessionId = bin2hex(random_bytes(16));
$redisKey = "session:$sessionId";
$redis->setex($redisKey, $REDIS_TTL_SECONDS, (string)$id);

// Return session id to client
echo json_encode(['success' => true, 'session' => $sessionId]);
