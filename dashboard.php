<?php
// dashboard.php
require_once __DIR__ . '/functions.php';
require_login();

$stmt = $db->prepare('SELECT * FROM surveys WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([current_user_id()]);
$surveys = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<title>Dashboard</title>
</head><body class="bg-slate-50 min-h-screen">
  <div class="max-w-5xl mx-auto p-6">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-semibold">Dashboard</h1>
      <div>
        <a class="px-3 py-1 border rounded" href="create_survey.php">+ Create survey</a>
        <a class="px-3 py-1 border rounded ml-2" href="logout.php">Logout</a>
      </div>
    </div>

    <?php if (!$surveys): ?>
      <div class="p-4 bg-white rounded shadow">You have no surveys yet. <a href="create_survey.php" class="text-sky-600">Create one</a>.</div>
    <?php else: ?>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($surveys as $s): ?>
          <div class="bg-white p-4 rounded shadow">
            <h2 class="font-medium text-lg"><?php echo e($s['title']) ?></h2>
            <p class="text-sm text-gray-500"><?php echo e($s['description']) ?></p>
            <div class="mt-3 flex items-center gap-2">
              <a class="px-3 py-1 bg-sky-600 text-white rounded text-sm" href="view_results.php?id=<?php echo e($s['id']) ?>">View results</a>
              <a class="px-3 py-1 border rounded text-sm" href="survey.php?slug=<?php echo e($s['slug']) ?>" target="_blank">Public link</a>
            </div>
            <div class="mt-2 text-xs text-gray-400">Created: <?php echo e($s['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body></html>
