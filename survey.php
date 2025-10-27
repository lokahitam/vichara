<?php
// survey.php
require_once __DIR__ . '/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { http_response_code(404); echo 'Survey not found'; exit; }

$stmt = $db->prepare('SELECT id, title, description FROM surveys WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$survey = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$survey) { http_response_code(404); echo 'Survey not found or inactive'; exit; }

// get questions
$qstmt = $db->prepare('SELECT * FROM questions WHERE survey_id = ? ORDER BY sort_order ASC');
$qstmt->execute([$survey['id']]);
$questions = $qstmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<title><?php echo e($survey['title']) ?></title>
</head><body class="bg-slate-50 min-h-screen flex items-center justify-center">
<div class="w-full max-w-3xl bg-white p-6 rounded-xl shadow">
  <h1 class="text-2xl font-semibold"><?php echo e($survey['title']) ?></h1>
  <p class="text-gray-600"><?php echo e($survey['description']) ?></p>

  <form id="respondForm" method="post" action="submit_response.php" class="mt-4">
    <input type="hidden" name="slug" value="<?php echo e($slug) ?>">
       <label class="block mb-3">
     Full Name *
     <input name="full_name" type="text" required class="mt-1 w-full rounded border p-2" placeholder="Enter your full name">
   </label>
    <label class="block mb-3">
     Your email (one submission per email) *
     <input name="email" type="email" required class="mt-1 w-full rounded border p-2">
   </label>


    <?php foreach ($questions as $q): 
      $meta = $q['meta'] ? json_decode($q['meta'], true) : null;
    ?>
      <div class="mb-4">
        <div class="font-medium mb-1"><?php echo e($q['question_text']) ?></div>
        <?php if ($q['type'] === 'short'): ?>
          <input name="q_<?php echo e($q['id']) ?>" class="w-full rounded border p-2">
        <?php elseif ($q['type'] === 'long'): ?>
          <textarea name="q_<?php echo e($q['id']) ?>" class="w-full rounded border p-2"></textarea>
        <?php elseif ($q['type'] === 'single'): ?>
          <?php foreach (($meta['options'] ?? []) as $opt): ?>
            <label class="block"><input type="radio" name="q_<?php echo e($q['id']) ?>" value="<?php echo e($opt) ?>"> <?php echo e($opt) ?></label>
          <?php endforeach; ?>
        <?php elseif ($q['type'] === 'multi'): ?>
          <?php foreach (($meta['options'] ?? []) as $opt): ?>
            <label class="block"><input type="checkbox" name="q_<?php echo e($q['id']) ?>[]" value="<?php echo e($opt) ?>"> <?php echo e($opt) ?></label>
          <?php endforeach; ?>
        <?php elseif ($q['type'] === 'rating'): ?>
          <select name="q_<?php echo e($q['id']) ?>">
            <option value="">Select</option>
            <?php for ($i=1;$i<=5;$i++): ?><option value="<?php echo $i ?>"><?php echo $i ?></option><?php endfor; ?>
          </select>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div class="flex items-center gap-3">
      <button class="px-4 py-2 bg-sky-600 text-white rounded">Submit</button>
      <div id="status" class="text-sm text-gray-600"></div>
    </div>
  </form>
</div>

</body></html>
