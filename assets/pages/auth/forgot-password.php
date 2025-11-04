<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Adjust the path to the Composer autoload file
require_once __DIR__ . '/../../../vendor/autoload.php';

session_start();
require_once __DIR__ . '/../../../config.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        $sql = "SELECT UserID FROM USER WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Generate a verification code and store it in the session
            $verification_code = rand(100000, 999999);
            $_SESSION['verification_code'] = $verification_code;
            $_SESSION['reset_email'] = $email;

            // Create an instance; passing `true` enables exceptions
            $mail = new PHPMailer(true);

            try {
                //Server settings
                $mail->isSMTP();
                $mail->Host       = 'mail.poultrix.x10.mx';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'poultrixsupport@poultrix.x10.mx'; // Assuming this is the username
                $mail->Password   = '#Poultrix2025';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                //Recipients
                $mail->setFrom('poultrixsupport@poultrix.x10.mx', 'Poultrix Support');
                $mail->addAddress($email);

                // **EDITED: Content is now HTML**
                $mail->isHTML(true); // Sending an HTML email
                $mail->Subject = 'Poultrix - Password Reset Verification Code';
                
                // HTML Email Body with inline CSS for compatibility
                $html_body = '
                    <!DOCTYPE html>
                    <html lang="en">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0">
                        <title>Password Reset</title>
                        <style>
                            /* Basic Reset */
                            body { margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f0fdf4; }
                            .container { max-width: 600px; margin: 30px auto; padding: 20px; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border-top: 5px solid #059669; }
                            .header { text-align: center; padding-bottom: 20px; }
                            .logo { font-size: 28px; font-weight: bold; color: #059669; margin: 0; }
                            .content { padding: 20px; text-align: center; }
                            .code-box { display: inline-block; padding: 15px 30px; margin: 20px 0; font-size: 32px; font-weight: bold; color: #ffffff; background-color: #059669; border-radius: 4px; letter-spacing: 5px; }
                            .footer { text-align: center; padding-top: 20px; font-size: 12px; color: #6b7280; }
                            p { line-height: 1.5; color: #374151; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h1 class="logo">Poultrix</h1>
                            </div>
                            <div class="content">
                                <h2 style="color: #1f2937; font-size: 24px;">Password Reset Request</h2>
                                <p>You recently requested a password reset for your Poultrix account. Use the verification code below to proceed.</p>
                                <div class="code-box">
                                    ' . $verification_code . '
                                </div>
                                <p>If you did not request a password reset, please ignore this email. Your password will remain unchanged.</p>
                                <p style="font-size: 14px; margin-top: 30px;">This code is valid for a single use and will expire shortly.</p>
                            </div>
                            <div class="footer">
                                &copy; ' . date("Y") . ' Poultrix. All rights reserved.
                            </div>
                        </div>
                    </body>
                    </html>
                ';

                $mail->Body = $html_body;
                // Add a plain-text version for email clients that don't support HTML
                $mail->AltBody = 'Your password reset verification code is: ' . $verification_code . '. If you did not request this, please ignore this email.';


                $mail->send();

                // Redirect to the verification page
                header("Location: verify-email.php?email=" . urlencode($email));
                exit();

            } catch (Exception $e) {
                $error_message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            $error_message = "No user found with that email address.";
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
    <title>Poultrix - Forgot Password</title>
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
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-poultrix-green" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </div>
                
                <h2 class="text-2xl font-semibold text-gray-800">Forgot Password?</h2>
                <p class="text-gray-600 mt-2">
                    Enter your email address and we'll send you a verification code to reset your password.
                </p>
            </div>

            <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative my-4" role="alert">
              <span class="block sm:inline"><?php echo $error_message; ?></span>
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