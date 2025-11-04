<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT UserID, Name, PasswordHash, RoleID, IsDeleted FROM USER WHERE Email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if ($user['IsDeleted'] == 1) {
            $error_message = "This account has been deactivated.";
        } else if (password_verify($password, $user['PasswordHash'])) {
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['user_name'] = $user['Name'];
            $_SESSION['role_id'] = $user['RoleID'];

            // Redirect to the dashboard
            header("Location: " . BASE_URL . "/assets/pages/dashboard/ownerDashboard.php");
            exit();
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "No user found with that email address.";
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Poultrix - Login</title>
    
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
    <main class="login-page w-full max-w-sm">
      <section class="auth-screen">
        <header class="text-center mb-8">
          <h1 class="text-4xl font-bold text-poultrix-green mb-2">Poultrix</h1>
          <p class="text-gray-600">Poultry Farm Management System</p>
        </header>

        <div class="bg-white p-8 rounded-2xl shadow-lg">
          <nav class="flex bg-gray-100 rounded-lg p-1 mb-6">
            <a href="login.php" class="flex-1 py-2 px-4 text-center rounded-md bg-white shadow text-poultrix-green font-semibold">
              Login
            </a>
            <a href="signup.php" class="flex-1 py-2 px-4 text-center rounded-md text-gray-500 hover:text-gray-700 transition-colors">
              Sign Up
            </a>
          </nav>

          <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
              <span class="block sm:inline"><?php echo $error_message; ?></span>
            </div>
          <?php endif; ?>

          <form id="login-form" class="space-y-5" method="POST" action="login.php" novalidate>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="login-email">Email</label>
              <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter your email" type="email" id="login-email" name="email" required/>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="login-password">Password</label>
              <div class="relative">
                <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 pr-10 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter your password" type="password" id="login-password" name="password" required/>
                
                <div id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 cursor-pointer">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </div>

              </div>
            </div>
            <div class="text-right">
              <a href="forgot-password.php" class="text-sm text-poultrix-green hover:underline">Forgot your password?</a>
            </div>
            <button class="w-full py-3 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors" type="submit">
              Login
            </button>
          </form>
        </div>
      </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('login-form');
            const emailInput = document.getElementById('login-email');
            const passwordInput = document.getElementById('login-password');
            
            // --- NEW: Password Toggle ---
            const togglePassword = document.getElementById('toggle-password');
            
            // Define the SVGs for the icons
            const eyeIconSVG = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>`;
            const eyeSlashIconSVG = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057 5.064-7 9.542-7 .847 0 1.669.13 2.458.38M5.12 5.12A10.02 10.02 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.02 10.02 0 01-3.376 4.88M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1l22 22" /></svg>`;

            togglePassword.addEventListener('click', function() {
                // Toggle the input type
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle the icon
                if (type === 'password') {
                    // Show the 'eye' icon
                    this.innerHTML = eyeIconSVG;
                } else {
                    // Show the 'eye-slash' icon
                    this.innerHTML = eyeSlashIconSVG;
                }
            });
            // --- End of Password Toggle ---


            // Clear custom validation message when the user starts typing
            emailInput.addEventListener('input', () => {
                emailInput.setCustomValidity('');
            });
            passwordInput.addEventListener('input', () => {
                passwordInput.setCustomValidity('');
            });

            loginForm.addEventListener('submit', function(event) {
                // We still prevent default to run custom validation
                // If validation fails, we stop the form from submitting
                let isFormValid = true;

                const email = emailInput.value;
                const password = passwordInput.value;
                
                // --- Custom Validation ---

                // 1. Check if fields are empty
                if (email.trim() === '') {
                    emailInput.setCustomValidity('Please fill out this field.');
                    emailInput.reportValidity();
                    isFormValid = false;
                }
                if (password.trim() === '') {
                    passwordInput.setCustomValidity('Please fill out this field.');
                    passwordInput.reportValidity();
                    isFormValid = false;
                }

                // 2. Check for valid email format (@ symbol)
                if (isFormValid && !email.includes('@')) {
                    emailInput.setCustomValidity("Please include an '@' in the email address.");
                    emailInput.reportValidity();
                    isFormValid = false;
                }

                if (!isFormValid) {
                    event.preventDefault(); // Stop submission if custom validation fails
                }
                // If validation passes, the form will submit naturally to the PHP backend
            });
        });
    </script>
</body>
</html>