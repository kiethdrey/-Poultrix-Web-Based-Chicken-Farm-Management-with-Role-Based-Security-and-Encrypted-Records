<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

$error_message = '';

// If the user isn't verified to reset password, redirect them
if (!isset($_SESSION['password_reset_verified']) || $_SESSION['password_reset_verified'] !== true) {
    header("Location: forgot-password.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new-password'];
    $confirm_password = $_POST['confirm-password'];

    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "Please fill in both password fields.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        // Hash the new password
        $passwordHash = password_hash($new_password, PASSWORD_DEFAULT);
        $email = $_SESSION['reset_email'];

        // Update the password in the database
        $sql = "UPDATE USER SET PasswordHash = ? WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $passwordHash, $email);

        if ($stmt->execute()) {
            // Clean up session variables
            unset($_SESSION['reset_email']);
            unset($_SESSION['verification_code']);
            unset($_SESSION['password_reset_verified']);

            // Redirect to login page with a success message
            $_SESSION['success_message'] = "Password has been reset successfully! You can now log in.";
            header("Location: login.php");
            exit();
        } else {
            $error_message = "An error occurred. Please try again.";
        }
        $stmt->close();
    }
    $conn->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta charset="utf-8"/>
    <title>Poultrix - Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              'poultrix-green': '#059669',
              'poultrix-light-green': '#F0FDF4', 
            }
          }
        }
      }
    </script>
</head>
<body class="bg-poultrix-light-green flex items-center justify-center min-h-screen p-4 font-sans">
    <main class="w-full max-w-md">
        <header class="text-center mb-8">
            <h1 class="text-4xl font-bold text-poultrix-green mb-2">Poultrix</h1>
            <p class="text-gray-600">Poultry Farm Management System</p>
        </header>

        <section class="relative bg-white p-8 pt-16 rounded-2xl shadow-lg">
            <a href="login.php" class="absolute top-6 left-6 flex items-center gap-2 text-gray-600 hover:text-poultrix-green font-semibold transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                <span>Back to Login</span>
            </a>
            
            <div class="text-center">
                <div class="inline-block p-4 bg-green-100 rounded-full mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-poultrix-green" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H5v-2H3v-2H1v-4a6 6 0 017.743-5.743z" /></svg>
                </div>
                <h2 class="text-2xl font-semibold text-gray-800">Reset Password</h2>
                <p class="text-gray-600 mt-2">Create a new password for your Poultrix account.</p>
            </div>

            <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative my-4" role="alert">
              <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
            </div>
            <?php endif; ?>
            
            <form class="mt-8 space-y-4" id="reset-form" method="POST" action="reset-password.php" novalidate>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="new-password">New Password</label>
                    <div class="relative">
                        <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 pr-10 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter new password" type="password" id="new-password" name="new-password" required />
                        <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700" id="toggle-new-password">
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" id="eye-icon-new" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" id="eye-slash-icon-new" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                        </button>
                    </div>
                    <p id="new-password-error" class="text-xs text-red-600 mt-1 hidden">Password must be at least 6 characters</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="confirm-password">Confirm New Password</label>
                    <div class="relative">
                        <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 pr-10 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Confirm new password" type="password" id="confirm-password" name="confirm-password" required />
                        <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700" id="toggle-confirm-password">
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" id="eye-icon-confirm" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" id="eye-slash-icon-confirm" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                        </button>
                    </div>
                    <p id="confirm-password-error" class="text-xs text-red-600 mt-1 hidden">Passwords do not match</p>
                </div>
                
                <button type="submit" class="w-full py-3 !mt-6 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors">
                    Reset Password
                </button>
            </form>
        </section>

        <nav class="flex gap-2 w-1/2 mx-auto mt-8">
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
        </nav>
    </main>

    <script>
        // Password visibility toggle for new password
        const toggleNewPassword = document.getElementById('toggle-new-password');
        const newPasswordInput = document.getElementById('new-password');
        const eyeIconNew = document.getElementById('eye-icon-new');
        const eyeSlashIconNew = document.getElementById('eye-slash-icon-new');

        toggleNewPassword.addEventListener('click', function() {
            const type = newPasswordInput.type === 'password' ? 'text' : 'password';
            newPasswordInput.type = type;
            eyeIconNew.classList.toggle('hidden');
            eyeSlashIconNew.classList.toggle('hidden');
        });

        // Password visibility toggle for confirm password
        const toggleConfirmPassword = document.getElementById('toggle-confirm-password');
        const confirmPasswordInput = document.getElementById('confirm-password');
        const eyeIconConfirm = document.getElementById('eye-icon-confirm');
        const eyeSlashIconConfirm = document.getElementById('eye-slash-icon-confirm');

        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordInput.type === 'password' ? 'text' : 'password';
            confirmPasswordInput.type = type;
            eyeIconConfirm.classList.toggle('hidden');
            eyeSlashIconConfirm.classList.toggle('hidden');
        });

        // Form validation
        const resetForm = document.getElementById('reset-form');
        const newPasswordError = document.getElementById('new-password-error');
        const confirmPasswordError = document.getElementById('confirm-password-error');

        resetForm.addEventListener('submit', function(event) {
            newPasswordError.classList.add('hidden');
            confirmPasswordError.classList.add('hidden');
            newPasswordInput.classList.remove('border-red-500', 'focus:ring-red-500');
            confirmPasswordInput.classList.remove('border-red-500', 'focus:ring-red-500');

            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            let isValid = true;

            if (newPassword.length < 6) {
                newPasswordError.classList.remove('hidden');
                newPasswordInput.classList.add('border-red-500', 'focus:ring-red-500');
                isValid = false;
            }

            if (newPassword !== confirmPassword) {
                confirmPasswordError.classList.remove('hidden');
                confirmPasswordInput.classList.add('border-red-500', 'focus:ring-red-500');
                isValid = false;
            }

            if (!isValid) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>