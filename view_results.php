<?php
// view_results.php
require_once __DIR__ . '/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); echo 'Not found'; exit; }

// ensure the current user owns this survey
$stmt = $db->prepare('SELECT * FROM surveys WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$id, current_user_id()]);
$survey = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$survey) { http_response_code(403); echo 'Permission denied'; exit; }

// get questions
$qstmt = $db->prepare('SELECT * FROM questions WHERE survey_id = ? ORDER BY sort_order ASC');
$qstmt->execute([$id]);
$questions = $qstmt->fetchAll(PDO::FETCH_ASSOC);

// get responses count
$countStmt = $db->prepare('SELECT COUNT(*) as c FROM responses WHERE survey_id = ?');
$countStmt->execute([$id]);
$totalResponses = (int)$countStmt->fetchColumn();

?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<title>Results - <?php echo e($survey['title']) ?></title>
</head><body class="bg-slate-50 min-h-screen">
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center">
      <h1 class="text-2xl font-semibold">Results: <?php echo e($survey['title']) ?></h1>
      <div><a class="px-3 py-1 border rounded" href="dashboard.php">Back</a></div>
    </div>

    <div class="mt-4 bg-white p-4 rounded shadow">
      <div class="text-sm text-gray-600">Total responses: <?php echo e((string)$totalResponses) ?></div>
      <?php foreach ($questions as $q): 
          $meta = $q['meta'] ? json_decode($q['meta'], true) : null;
      ?>
        <div class="mt-4">
          <h3 class="font-medium"><?php echo e($q['question_text']) ?></h3>
          <?php
            // For choice questions, show counts.
            if ($q['type'] === 'single' || $q['type'] === 'multi') {
                $opts = $meta['options'] ?? [];
                // count each option
                foreach ($opts as $opt) {
                    $cstmt = $db->prepare("SELECT COUNT(*) FROM answers a JOIN responses r ON a.response_id = r.id WHERE r.survey_id = ? AND a.question_id = ? AND a.answer_text LIKE ?");
                    $cstmt->execute([$id, $q['id'], '%' . $opt . '%']);
                    $count = (int)$cstmt->fetchColumn();
                    echo '<div class="text-sm">' . e($opt) . ': ' . e((string)$count) . '</div>';
                }
            } elseif ($q['type'] === 'rating') {
                // show average and breakdown
                $avgstmt = $db->prepare("SELECT AVG(CAST(answer_text AS DECIMAL(5,2))) FROM answers a JOIN responses r ON a.response_id = r.id WHERE r.survey_id = ? AND a.question_id = ?");
                $avgstmt->execute([$id, $q['id']]);
                $avg = $avgstmt->fetchColumn();
                echo '<div class="text-sm">Average: ' . ($avg ? round((float)$avg,2) : 'N/A') . '</div>';
            } else {
                // textual answers: show list
                $alist = $db->prepare("SELECT a.answer_text, r.created_at FROM answers a JOIN responses r ON a.response_id = r.id WHERE r.survey_id = ? AND a.question_id = ? ORDER BY r.created_at DESC LIMIT 200");
                $alist->execute([$id, $q['id']]);
                $rows = $alist->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    echo '<div class="mt-2 space-y-1">';
                    foreach ($rows as $row) {
                        $ans = $row['answer_text'];
                        // trim and decode json array if multi
                        $maybe = $ans;
                        if ($q['type'] === 'multi') {
                            // stored as JSON array
                            $arr = json_decode($ans, true);
                            if (is_array($arr)) $maybe = implode(', ', $arr);
                        }
                        echo '<div class="p-2 bg-gray-50 rounded text-sm">' . e($maybe) . '<div class="text-xs text-gray-400 mt-1">' . e($row['created_at']) . '</div></div>';
                    }
                    echo '</div>';
                } else {
                    echo '<div class="text-sm text-gray-500">No answers yet.</div>';
                }
            }
          ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</body></html>
