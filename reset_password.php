<?php
// reset_password.php
require_once __DIR__ . '/functions.php';

$token = $_GET['token'] ?? '';
$success = '';
$err = '';
$valid_token = false;

if (!$token) {
    $err = 'Invalid or missing reset token.';
} else {
    // Verify token
    $token_hash = hash('sha256', $token);
    $stmt = $db->prepare('SELECT id, email, reset_expires FROM users WHERE reset_token = ? LIMIT 1');
    $stmt->execute([$token_hash]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        $err = 'Invalid reset token.';
    } elseif (strtotime($user['reset_expires']) < time()) {
        $err = 'This reset link has expired. Please request a new one.';
    } else {
        $valid_token = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    if (!check_csrf($_POST['csrf'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (strlen($password) < 6) {
            $err = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm) {
            $err = 'Passwords do not match.';
        } else {
            // Update password
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $db->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
            
            if ($updateStmt->execute([$hash, $user['id']])) {
                $success = 'Your password has been reset successfully!';
                $valid_token = false; // Prevent further submissions
            } else {
                $err = 'Failed to update password. Please try again.';
            }
        }
    }
}

$csrf_token = csrf_token();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<title>Reset Password - Vichara</title>
</head>
<body class="bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-50 min-h-screen flex items-center justify-center p-4">
  
  <div class="w-full max-w-md">
    <!-- Logo/Brand -->
    <div class="text-center mb-8">
      <h1 class="text-4xl font-bold text-sky-600 mb-2">Vichara</h1>
      <p class="text-gray-600">Create a new password</p>
    </div>

    <!-- Reset Password Card -->
    <div class="bg-white p-8 rounded-2xl shadow-xl">
      <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-sky-100 rounded-full mb-4">
          <svg class="w-8 h-8 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900">Reset Password</h2>
        <p class="text-gray-600 mt-2 text-sm">Enter your new password below</p>
      </div>

      <?php if ($success): ?>
        <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 mb-6 rounded">
          <div class="flex items-start gap-2">
            <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo e($success) ?></span>
          </div>
        </div>
        <a 
          href="login.php" 
          class="block w-full py-3 text-center bg-gradient-to-r from-sky-600 to-blue-600 text-white rounded-lg font-semibold hover:from-sky-700 hover:to-blue-700 transition shadow-lg"
        >
          Sign In Now
        </a>
      <?php elseif ($err): ?>
        <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 mb-6 rounded">
          <div class="flex items-start gap-2">
            <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo e($err) ?></span>
          </div>
        </div>
        <div class="space-y-3">
          <a 
            href="forgot_password.php" 
            class="block w-full py-3 text-center bg-gradient-to-r from-sky-600 to-blue-600 text-white rounded-lg font-semibold hover:from-sky-700 hover:to-blue-700 transition shadow-lg"
          >
            Request New Reset Link
          </a>
          <a 
            href="login.php" 
            class="block w-full py-3 text-center border-2 border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition"
          >
            Back to Login
          </a>
        </div>
      <?php elseif ($valid_token): ?>
        <form method="post" novalidate class="space-y-5" id="resetForm">
          <input type="hidden" name="csrf" value="<?php echo e($csrf_token) ?>">
          
          <!-- New Password Field -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              New Password
            </label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
              </div>
              <input 
                id="password"
                name="password" 
                type="password" 
                required 
                minlength="6"
                class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-sky-500 focus:border-transparent transition"
                placeholder="••••••••"
              >
            </div>
            <p class="text-xs text-gray-500 mt-2">Must be at least 6 characters</p>
          </div>

          <!-- Confirm Password Field -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Confirm Password
            </label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
              </div>
              <input 
                id="confirm_password"
                name="confirm_password" 
                type="password" 
                required 
                minlength="6"
                class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-sky-500 focus:border-transparent transition"
                placeholder="••••••••"
              >
            </div>
            <p id="matchError" class="text-xs text-red-600 mt-2 hidden">Passwords do not match</p>
          </div>

          <!-- Password Strength Indicator -->
          <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-xs font-medium text-gray-700 mb-2">Password requirements:</p>
            <ul class="space-y-1 text-xs text-gray-600">
              <li class="flex items-center gap-2">
                <span id="length-check" class="text-gray-400">○</span>
                At least 6 characters
              </li>
              <li class="flex items-center gap-2">
                <span id="match-check" class="text-gray-400">○</span>
                Passwords match
              </li>
            </ul>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit"
            class="w-full py-3 bg-gradient-to-r from-sky-600 to-blue-600 text-white rounded-lg font-semibold hover:from-sky-700 hover:to-blue-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5"
          >
            Reset Password
          </button>
        </form>

        <script>
          const form = document.getElementById('resetForm');
          const password = document.getElementById('password');
          const confirmPassword = document.getElementById('confirm_password');
          const matchError = document.getElementById('matchError');
          const lengthCheck = document.getElementById('length-check');
          const matchCheck = document.getElementById('match-check');

          function validatePasswords() {
            const pwd = password.value;
            const confirm = confirmPassword.value;

            // Length check
            if (pwd.length >= 6) {
              lengthCheck.textContent = '✓';
              lengthCheck.className = 'text-green-600';
            } else {
              lengthCheck.textContent = '○';
              lengthCheck.className = 'text-gray-400';
            }

            // Match check
            if (confirm && pwd === confirm) {
              matchCheck.textContent = '✓';
              matchCheck.className = 'text-green-600';
              matchError.classList.add('hidden');
            } else if (confirm) {
              matchCheck.textContent = '✗';
              matchCheck.className = 'text-red-600';
              matchError.classList.remove('hidden');
            } else {
              matchCheck.textContent = '○';
              matchCheck.className = 'text-gray-400';
              matchError.classList.add('hidden');
            }
          }

          password.addEventListener('input', validatePasswords);
          confirmPassword.addEventListener('input', validatePasswords);

          form.addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
              e.preventDefault();
              matchError.classList.remove('hidden');
              confirmPassword.focus();
            }
          });
        </script>
      <?php endif; ?>

      <!-- Back to Login -->
      <?php if (!$success && !$err): ?>
        <div class="mt-6 text-center">
          <a href="login.php" class="text-sm text-gray-600 hover:text-gray-700">
            Back to Login
          </a>
        </div>
      <?php endif; ?>
    </div>

    <!-- Security Note -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
      <div class="flex gap-3">
        <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
        </svg>
        <div class="text-sm text-blue-900">
          <p class="font-medium mb-1">Security Tip</p>
          <p class="text-blue-700">Choose a strong password that you don't use elsewhere. Consider using a password manager.</p>
        </div>
      </div>
    </div>
  </div>

</body>
</html>