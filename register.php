<?php

// register.php
require_once __DIR__ . '/functions.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? '');
        if (!$email || strlen($password) < 6) {
            $err = 'Provide a valid email and password (min 6 chars).';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)');
            try {
                $stmt->execute([$email, $hash, $name]);
                // auto-login
                $_SESSION['user_id'] = (int)$db->lastInsertId();
                session_regenerate_id(true);
                header('Location: dashboard.php');
                exit;
            } catch (PDOException $e) {
                $err = 'Could not register (email may already exist).';
            }
        }
    }
}
$token = csrf_token();
?>
<!doctype html>
   <html>
   <head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width,initial-scale=1">
   <script src="https://cdn.tailwindcss.com"></script>
   <link rel="stylesheet" href="styles.css">
   <title>Register - Vichara</title>
   </head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
  <div class="w-full max-w-md bg-white p-6 rounded-xl shadow">
    <h1 class="text-xl font-semibold mb-2">Host Registration</h1>
    <?php if ($err): ?><div class="p-2 bg-red-100 text-red-700 mb-3 rounded"><?php echo e($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?php echo e($token) ?>">
      <label class="block mb-2">Name <input name="name" class="w-full mt-1 rounded border p-2"></label>
      <label class="block mb-2">Email <input name="email" type="email" required class="w-full mt-1 rounded border p-2"></label>
      <label class="block mb-4">Password <input name="password" type="password" required class="w-full mt-1 rounded border p-2"></label>
      <div class="flex gap-2">
        <button class="px-4 py-2 bg-sky-600 text-white rounded">Register</button>
        <a class="px-4 py-2 border rounded" href="login.php">Login</a>
      </div>
    </form>
  </div>
</body></html>
