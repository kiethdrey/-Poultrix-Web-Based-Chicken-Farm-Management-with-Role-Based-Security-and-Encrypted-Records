<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

$error_message = '';

// If the user hasn't started the process, redirect them
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $submitted_code = $_POST['verification-code'];

    if (isset($_SESSION['verification_code']) && $submitted_code == $_SESSION['verification_code']) {
        // Code is correct, mark as verified and redirect to reset password page
        $_SESSION['password_reset_verified'] = true;
        header("Location: reset-password.php");
        exit();
    } else {
        $error_message = "Invalid verification code. Please try again.";
    }
}

$email = $_GET['email'] ?? $_SESSION['reset_email'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Poultrix - Email Verification</title>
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
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-poultrix-green" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                </div>
                
                <h2 class="text-2xl font-semibold text-gray-800">Check Your Email</h2>
                <p class="text-gray-600 mt-2">
                    We've sent a 6-digit verification code to
                </p>
                <p class="font-semibold text-gray-800 mt-1" id="user-email-display"><?php echo htmlspecialchars($email); ?></p>
            </div>

            <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative my-4" role="alert">
              <span class="block sm:inline"><?php echo $error_message; ?></span>
            </div>
            <?php endif; ?>
            
            <form class="mt-8 space-y-4" method="POST" action="verify-email.php?email=<?php echo urlencode($email); ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="verification-code">Verification Code</label>
                    <input class="w-full px-4 py-2 text-center text-lg tracking-widest border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" placeholder="------" type="text" id="verification-code" name="verification-code" maxlength="6" required/>
                </div>
                <button type="submit" class="w-full py-3 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors">
                    Verify Code
                </button>
            </form>

            <div class="text-center text-sm mt-6">
                <span class="text-gray-600">Didn't receive the code?</span>
                <a href="forgot-password.php" class="font-semibold text-poultrix-green hover:underline ml-1">Send again</a>
            </div>
        </section>

        <nav class="flex gap-2 w-1/2 mx-auto mt-8">
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
        </nav>
    </main>
</body>
</html>