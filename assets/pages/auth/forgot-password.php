<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../../vendor/autoload.php';

require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

$error_message = '';
$debug_info = []; // For debugging

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        $sql = "SELECT UserID FROM USER WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            $error_message = "Database error: " . $conn->error;
            error_log("DB prepare failed: " . $conn->error);
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Generate verification code
                $verification_code = rand(100000, 999999);
                $_SESSION['verification_code'] = $verification_code;
                $_SESSION['reset_email'] = $email;
                $_SESSION['code_timestamp'] = time(); // Add expiration tracking

                $mail = new PHPMailer(true);

                try {
                    // Enable verbose debug output (comment out in production)
                    // $mail->SMTPDebug = SMTP::DEBUG_SERVER;
                    // $mail->Debugoutput = function($str, $level) {
                    //     error_log("SMTP Debug level $level: $str");
                    // };

                    //Server settings - GMAIL SMTP
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'kiethdrey@gmail.com'; // YOUR Gmail address
                    $mail->Password   = 'sqya bqxc xqzk erpy';    // YOUR 16-char App Password (no spaces)
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    
                    // Add timeout settings
                    $mail->Timeout = 10;
                    $mail->SMTPKeepAlive = false;

                    //Recipients
                    $mail->setFrom('kiethdrey@gmail.com', 'Poultrix Support');
                    $mail->addAddress($email);
                    $mail->addReplyTo('poultrixsupport@poultrix.x10.mx', 'Poultrix Support');

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Poultrix - Password Reset Verification Code';
                    $mail->Body    = "
                        <h2>Password Reset Request</h2>
                        <p>Your verification code is: <strong>{$verification_code}</strong></p>
                        <p>This code will expire in 15 minutes.</p>
                        <p>If you didn't request this, please ignore this email.</p>
                    ";
                    $mail->AltBody = "Your verification code is: {$verification_code}\n\nThis code will expire in 15 minutes.";

                    $mail->send();
                    
                    // Success - redirect
                    header("Location: verify-email.php?email=" . urlencode($email));
                    exit();

                } catch (Exception $e) {
                    $error_message = "Failed to send email. Please try again later.";
                    // Log detailed error (don't show to user)
                    error_log("PHPMailer Error: {" . "$mail->ErrorInfo}");
                    error_log("Exception: " . $e->getMessage());
                    
                    // Uncomment to see detailed error (ONLY for debugging)
                    // $error_message = "Mailer Error: {" . "$mail->ErrorInfo}";
                }
            } else {
                // Security: Don't reveal if email exists or not
                // But for debugging, you can temporarily use different message
                $error_message = "If that email exists, a verification code has been sent.";
                
                // For debugging only - comment out in production:
                // $error_message = "No user found with that email address.";
            }
            $stmt->close();
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Poultrix - Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-poultrix-green" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </div>
                
                <h2 class="text-2xl font-semibold text-gray-800">Forgot Password?</h2>
                <p class="text-gray-600 mt-2">
                    Enter your email address and we'll send you a verification code to reset your password.
                </p>
            </div>

            <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative my-4" role="alert">
              <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
            </div>
            <?php endif; ?>
            
            <form class="mt-8 space-y-6" id="forgot-password-form" method="POST" action="forgot-password.php">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="email-input">Email Address</label>
                    <input class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" type="email" id="email-input" name="email" required/>
                </div>
                <button type="submit" class="w-full py-3 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors">
                    Send Verification Code
                </button>
            </form>
        </section>

        <nav class="flex gap-2 w-1/2 mx-auto mt-8">
            <div class="h-2 flex-1 bg-poultrix-green rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full"></div>
        </nav>
    </main>
</body>
</html>