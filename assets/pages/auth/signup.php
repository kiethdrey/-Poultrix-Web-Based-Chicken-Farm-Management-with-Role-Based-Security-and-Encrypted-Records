<?php
require_once __DIR__ . '/../../../config.php';

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $address = $_POST['address'];
    $password = $_POST['password'];

    // Server-side validation
    if (empty($fullname) || empty($email) || empty($password) || empty($gender) || empty($address)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        // Check if email already exists
        $sql = "SELECT UserID FROM USER WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error_message = "An account with this email already exists.";
        } else {
            // Hash the password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Default RoleID for 'Worker' is 3
            $roleId = 3;

            $insert_sql = "INSERT INTO USER (Name, Email, Gender, Address, PasswordHash, RoleID) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("sssssi", $fullname, $email, $gender, $address, $passwordHash, $roleId);

            if ($insert_stmt->execute()) {
                $success_message = "Registration successful! You can now log in.";
                header("refresh:2;url=login.php");
            } else {
                $error_message = "An error occurred during registration. Please try again.";
            }
            $insert_stmt->close();
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Poultrix - Sign Up</title>
    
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
        <header class="flex items-center justify-center gap-3 mb-8">
            <div>
                <p class="text-3xl font-bold text-poultrix-green leading-tight">Poultrix</p>
                <p class="text-sm text-gray-500 leading-tight">Poultry Farm Management System</p>
            </div>
        </header>

        <div class="bg-white p-8 rounded-2xl shadow-lg">
          <nav class="flex bg-gray-100 rounded-lg p-1 mb-6">
            <a href="login.php" class="flex-1 py-2 px-4 text-center rounded-md text-gray-500 hover:text-gray-700 transition-colors">
              Login
            </a>
            <a href="signup.php" class="flex-1 py-2 px-4 text-center rounded-md bg-white shadow text-poultrix-green font-semibold">
              Sign Up
            </a>
          </nav>

          <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
              <span class="block sm:inline"><?php echo $error_message; ?></span>
            </div>
          <?php endif; ?>
          <?php if (!empty($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
              <span class="block sm:inline"><?php echo $success_message; ?></span>
            </div>
          <?php endif; ?>

          <form id="signup-form" class="space-y-4" method="POST" action="signup.php" novalidate>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="fullname">Full Name</label>
              <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter your full name" type="text" id="fullname" name="fullname" required/>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="email">Email</label>
              <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter your email" type="email" id="email" name="email" required/>
            </div>
            <div class="relative">
              <label class="block text-sm font-medium text-gray-700 mb-1" for="gender">Gender</label>
              <select class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 appearance-none focus:outline-none focus:ring-2 focus:ring-poultrix-green" id="gender" name="gender" required>
                <option value="" disabled selected>Select gender</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
                <option value="pns">Prefer not to say</option>
              </select>
              <div class="pointer-events-none absolute inset-y-0 right-0 top-6 flex items-center px-2 text-gray-700">
                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/></svg>
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="address">Address</label>
              <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Enter your address" type="text" id="address" name="address" required/>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1" for="password">Password</label>
              <div class="relative">
                <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 pr-10 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="Create a password" type="password" id="password" name="password" required/>
                
                <div id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 cursor-pointer">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </div>
              </div>
            </div>
            <button class="w-full py-3 !mt-6 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors" type="submit">
              Create Account
            </button>
          </form>
        </div>
      </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const signupForm = document.getElementById('signup-form');
            if (!signupForm) return;

            // --- NEW: Password Toggle ---
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('toggle-password');
            
            // Define the SVGs for the icons
            const eyeIconSVG = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>`;
            const eyeSlashIconSVG = `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057 5.064-7 9.542-7 .847 0 1.669.13 2.458.38M5.12 5.12A10.02 10.02 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.02 10.02 0 01-3.376 4.88M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1l22 22" /></svg>`;

            if (togglePassword && passwordInput) {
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
            }
            // --- End of Password Toggle ---


            // --- Client-side validation ---
            signupForm.addEventListener('submit', function(event) {
                const inputs = signupForm.querySelectorAll('input, select');
                let firstInvalidInput = null;

                inputs.forEach(input => {
                    input.setCustomValidity('');
                    if (!input.checkValidity()) {
                        if (!firstInvalidInput) firstInvalidInput = input;
                    }
                });

                const emailInput = document.getElementById('email');
                if (emailInput.value && !emailInput.value.includes('@')) {
                    emailInput.setCustomValidity("Please include an '@' in the email address.");
                    if (!firstInvalidInput) firstInvalidInput = emailInput;
                }

                if (firstInvalidInput) {
                    event.preventDefault(); // Prevent form submission
                    if (!firstInvalidInput.value.trim() && firstInvalidInput.hasAttribute('required')) {
                        firstInvalidInput.setCustomValidity('Please fill out this field.');
                    }
                    firstInvalidInput.reportValidity();
                }
            });
        });
    </script>
</body>
</html>