<?php
// submit_response.php
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit;
}

$slug = $_POST['slug'] ?? '';
$full_name = trim($_POST['full_name'] ?? '');

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400); echo 'Invalid email'; exit;
}

if (!$email || $full_name === '') {
    // error handling - update message to mention both fields
    $err = 'Email and Full Name are required.';
}

// find survey
$stmt = $db->prepare('SELECT id FROM surveys WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$survey = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$survey) { http_response_code(404); echo 'Survey not found'; exit; }
$survey_id = (int)$survey['id'];

// compute response hash
$response_hash = hmac_email($email, $survey_id);

// check uniqueness (atomic check with insert attempted)
$check = $db->prepare('SELECT id FROM responses WHERE survey_id = ? AND response_hash = ? LIMIT 1');
$check->execute([$survey_id, $response_hash]);
if ($check->fetch()) {
    http_response_code(409); echo 'You have already submitted this survey.'; exit;
}

// gather answers from POST: fields are q_{question_id}
$qstmt = $db->prepare('SELECT id, `type` FROM questions WHERE survey_id = ?');
$qstmt->execute([$survey_id]);
$questions = $qstmt->fetchAll(PDO::FETCH_ASSOC);

// Build answers array
$answers_to_store = [];
foreach ($questions as $q) {
    $qid = (int)$q['id'];
    $key = 'q_' . $qid;
    if (!isset($_POST[$key])) {
        $ans = null;
    } else {
        $val = $_POST[$key];
        if (is_array($val)) {
            // multi select -> store JSON array comma separated
            $ans = json_encode(array_values($val), JSON_UNESCAPED_UNICODE);
        } else {
            $ans = (string)$val;
        }
    }
    $answers_to_store[] = ['question_id' => $qid, 'answer' => $ans];
}

try {
    $db->beginTransaction();
    $ins = $db->prepare('INSERT INTO responses (survey_id, full_name, response_hash) VALUES (?, ?)');
    $ins->execute([$survey_id, $response_hash]);
    $response_id = (int)$db->lastInsertId();
    $ainsert = $db->prepare('INSERT INTO answers (response_id, full_name, question_id, answer_text) VALUES (?, ?, ?)');
    foreach ($answers_to_store as $a) {
        $ainsert->execute([$response_id, $a['question_id'], $a['answer']]);
    }
    $db->commit();
    echo 'OK';
} catch (Exception $e) {
    $db->rollBack();
    // possible race condition if same email submitted concurrently: unique constraint will fail
    if ($e instanceof PDOException) {
        http_response_code(409);
        echo 'Already submitted';
    } else {
        http_response_code(500);
        echo 'Error saving response';
    }
}
