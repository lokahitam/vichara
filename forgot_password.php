<?php
// forgot_password.php
require_once __DIR__ . '/functions.php';

$success = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) {
        $err = 'Invalid request.';
    } else {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        
        if (!$email) {
            $err = 'Please provide a valid email address.';
        } else {
            // Check if user exists
            $stmt = $db->prepare('SELECT id, name FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $token);
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $updateStmt = $db->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?');
                $updateStmt->execute([$token_hash, $expires, $user['id']]);
                
                // In production, send email here with reset link
                // For now, we'll just show a success message
                // Reset link would be: BASE_URL . '/reset_password.php?token=' . $token
                
                $success = 'If an account exists with that email, a password reset link has been sent. Please check your inbox.';
                
                // For development/testing, you could display the token:
                // $success .= '<br><small class="text-xs">Dev mode - Reset link: <a href="reset_password.php?token=' . $token . '">Click here</a></small>';
            } else {
                // Don't reveal if email exists or not (security best practice)
                $success = 'If an account exists with that email, a password reset link has been sent. Please check your inbox.';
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
<title>Forgot Password - Vichara</title>
</head>
<body class="bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-50 min-h-screen flex items-center justify-center p-4">
  
  <!-- Back to Login -->
  <a href="login.php" class="absolute top-4 left-4 text-sky-600 hover:text-sky-700 flex items-center gap-2 font-medium">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
    </svg>
    Back to Login
  </a>

  <div class="w-full max-w-md">
    <!-- Logo/Brand -->
    <div class="text-center mb-8">
      <h1 class="text-4xl font-bold text-sky-600 mb-2">Vichara</h1>
      <p class="text-gray-600">Reset your password</p>
    </div>

    <!-- Forgot Password Card -->
    <div class="bg-white p-8 rounded-2xl shadow-xl">
      <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-sky-100 rounded-full mb-4">
          <svg class="w-8 h-8 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
          </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900">Forgot Password?</h2>
        <p class="text-gray-600 mt-2 text-sm">No worries, we'll send you reset instructions</p>
      </div>

      <?php if ($success): ?>
        <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 mb-6 rounded">
          <div class="flex items-start gap-2">
            <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <div><?php echo $success ?></div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($err): ?>
        <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 mb-6 rounded">
          <div class="flex items-center gap-2">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo e($err) ?></span>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$success): ?>
        <form method="post" novalidate class="space-y-5">
          <input type="hidden" name="csrf" value="<?php echo e($token) ?>">
          
          <!-- Email Field -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Email Address
            </label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                </svg>
              </div>
              <input 
                name="email" 
                type="email" 
                required 
                class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-sky-500 focus:border-transparent transition"
                placeholder="you@example.com"
              >
            </div>
            <p class="text-xs text-gray-500 mt-2">Enter the email address associated with your account</p>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit"
            class="w-full py-3 bg-gradient-to-r from-sky-600 to-blue-600 text-white rounded-lg font-semibold hover:from-sky-700 hover:to-blue-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-0.5"
          >
            Send Reset Link
          </button>
        </form>
      <?php else: ?>
        <div class="space-y-3">
          <a 
            href="login.php" 
            class="block w-full py-3 text-center bg-gradient-to-r from-sky-600 to-blue-600 text-white rounded-lg font-semibold hover:from-sky-700 hover:to-blue-700 transition shadow-lg"
          >
            Back to Login
          </a>
          <button 
            onclick="location.reload()"
            class="block w-full py-3 text-center border-2 border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition"
          >
            Send Another Link
          </button>
        </div>
      <?php endif; ?>

      <!-- Divider -->
      <div class="relative my-6">
        <div class="absolute inset-0 flex items-center">
          <div class="w-full border-t border-gray-300"></div>
        </div>
        <div class="relative flex justify-center text-sm">
          <span class="px-4 bg-white text-gray-500">Or</span>
        </div>
      </div>

      <!-- Additional Links -->
      <div class="text-center space-y-2">
        <a href="login.php" class="block text-sm text-sky-600 hover:text-sky-700 font-medium">
          Remember your password? Sign in
        </a>
        <a href="register.php" class="block text-sm text-gray-600 hover:text-gray-700">
          Don't have an account? Register
        </a>
      </div>
    </div>

    <!-- Help Note -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
      <div class="flex gap-3">
        <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
        </svg>
        <div class="text-sm text-blue-900">
          <p class="font-medium mb-1">Need help?</p>
          <p class="text-blue-700">If you don't receive an email within 5 minutes, check your spam folder or contact support.</p>
        </div>
      </div>
    </div>
  </div>

</body>
</html>