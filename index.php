<?php
// index.php
require_once __DIR__ . '/functions.php';

// Get latest surveys (most recent 6)
$latestStmt = $db->prepare('SELECT id, title, description, slug, created_at FROM surveys WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6');
$latestStmt->execute();
$latestSurveys = $latestStmt->fetchAll(PDO::FETCH_ASSOC);

// Get popular surveys (by response count, top 6)
$popularStmt = $db->prepare('
    SELECT s.id, s.title, s.description, s.slug, s.created_at, COUNT(r.id) as response_count
    FROM surveys s
    LEFT JOIN responses r ON s.id = r.survey_id
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY response_count DESC, s.created_at DESC
    LIMIT 6
');
$popularStmt->execute();
$popularSurveys = $popularStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="styles.css">

  <title>Vichara - The Survey App</title>
</head>
<body class="bg-slate-50 min-h-screen">
  
  <!-- Header -->
  <header class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-sky-600">Vichara</h1>
          <p class="text-sm text-gray-500">The Survey App</p>
        </div>
        <a href="login.php" class="px-6 py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700 transition">
          Host a Survey
        </a>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="bg-gradient-to-br from-sky-50 to-blue-50 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
      <h2 class="text-4xl font-bold text-gray-900 mb-4">Vichara - The Survey App</h2>
      <p class="text-xl text-gray-600 max-w-2xl mx-auto">
        Create and share surveys effortlessly. Respondents don't need to log in. Emails are kept private and secure.
      </p>
      <div class="mt-8 flex gap-4 justify-center">
        <a href="register.php" class="px-6 py-3 bg-sky-600 text-white rounded-lg hover:bg-sky-700 transition text-lg font-medium">
          Get Started
        </a>
        <a href="login.php" class="px-6 py-3 border-2 border-sky-600 text-sky-600 rounded-lg hover:bg-sky-50 transition text-lg font-medium">
          Login
        </a>
      </div>
    </div>
  </section>

  <!-- Latest Surveys Section -->
  <section class="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-8">
      <h2 class="text-3xl font-bold text-gray-900">Latest Surveys</h2>
      <p class="text-gray-600 mt-2">Participate in the most recently created surveys</p>
    </div>

    <?php if (!$latestSurveys): ?>
      <div class="bg-white p-8 rounded-lg shadow text-center text-gray-500">
        No surveys available yet. Be the first to <a href="register.php" class="text-sky-600 hover:underline">create one</a>!
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($latestSurveys as $survey): ?>
          <div class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition">
            <div class="flex items-start justify-between mb-3">
              <h3 class="font-semibold text-lg text-gray-900 line-clamp-2"><?php echo e($survey['title']) ?></h3>
              <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">New</span>
            </div>
            <p class="text-gray-600 text-sm mb-4 line-clamp-3"><?php echo e($survey['description'] ?: 'No description provided') ?></p>
            <div class="flex items-center justify-between">
              <span class="text-xs text-gray-400">
                <?php echo date('M d, Y', strtotime($survey['created_at'])) ?>
              </span>
              <a href="survey.php?slug=<?php echo e($survey['slug']) ?>" 
                 class="px-4 py-2 bg-sky-600 text-white rounded hover:bg-sky-700 transition text-sm">
                Take Survey
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Popular Surveys Section -->
  <section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="mb-8">
        <h2 class="text-3xl font-bold text-gray-900">Popular Surveys</h2>
        <p class="text-gray-600 mt-2">Most participated surveys from our community</p>
      </div>

      <?php if (!$popularSurveys): ?>
        <div class="bg-slate-50 p-8 rounded-lg text-center text-gray-500">
          No surveys available yet. Be the first to <a href="register.php" class="text-sky-600 hover:underline">create one</a>!
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php foreach ($popularSurveys as $survey): ?>
            <div class="bg-slate-50 p-6 rounded-lg hover:shadow-lg transition">
              <div class="flex items-start justify-between mb-3">
                <h3 class="font-semibold text-lg text-gray-900 line-clamp-2"><?php echo e($survey['title']) ?></h3>
                <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded whitespace-nowrap">
                  🔥 <?php echo e($survey['response_count']) ?> responses
                </span>
              </div>
              <p class="text-gray-600 text-sm mb-4 line-clamp-3"><?php echo e($survey['description'] ?: 'No description provided') ?></p>
              <div class="flex items-center justify-between">
                <span class="text-xs text-gray-400">
                  <?php echo date('M d, Y', strtotime($survey['created_at'])) ?>
                </span>
                <a href="survey.php?slug=<?php echo e($survey['slug']) ?>" 
                   class="px-4 py-2 bg-sky-600 text-white rounded hover:bg-sky-700 transition text-sm">
                  Take Survey
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Footer -->
  <footer class="bg-gray-900 text-white py-8 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
      <p class="text-gray-400">© <?php echo date('Y') ?> Vichara - The Survey App. All rights reserved.</p>
      <p class="text-gray-500 text-sm mt-2">Create surveys, gather insights, make decisions.</p>
    </div>
  </footer>

</body>
</html>