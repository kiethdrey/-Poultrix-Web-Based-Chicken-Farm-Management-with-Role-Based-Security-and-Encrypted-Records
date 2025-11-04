<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/assets/pages/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error_message = null;
$success_message = isset($_GET['message']) ? $_GET['message'] : null; // Get success message if redirected

// Fetch user data
$sql = "SELECT u.Name, u.Email, u.Gender, u.Address, r.RoleName, u.CreatedAt FROM USER u JOIN ROLE r ON u.RoleID = r.RoleID WHERE u.UserID = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close(); // Close the statement after fetching
} else {
    die("Error preparing user fetch statement: " . $conn->error); // Handle prepare error
}


// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $gender = trim($_POST['gender']);

    // Basic Validation (Add more if needed)
    if (empty($name)) {
        $error_message = "Full Name cannot be empty.";
    } else {
        $update_sql = "UPDATE USER SET Name = ?, Address = ?, Gender = ? WHERE UserID = ?";
        $update_stmt = $conn->prepare($update_sql);
        if ($update_stmt) {
            $update_stmt->bind_param("sssi", $name, $address, $gender, $user_id);
            
            if ($update_stmt->execute()) {
                // Update session variable
                $_SESSION['user_name'] = $name; 
                // Redirect with success message
                header("Location: myProfile.php?message=Profile+updated+successfully");
                exit();
            } else {
                $error_message = "Error updating profile: " . $update_stmt->error;
            }
             $update_stmt->close(); // Close the update statement
        } else {
             $error_message = "Error preparing update statement: " . $conn->error;
        }
    }
}

// $conn->close(); // <<< REMOVE THIS LINE FROM HERE
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - My Profile</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: { 'sans': ['Inter', 'sans-serif'] },
            colors: {
              'poultrix-green': '#10B981',
              'poultrix-sidebar': '#F0FDF4',
              'poultrix-content-bg': '#F9FAFB',
            }
          }
        }
      }
    </script>
</head>

<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">
    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>
    
    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">
            <h1 class="text-3xl font-bold text-gray-900 mb-1 dark:text-white">My Profile</h1>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Manage your personal information and settings</p>

             <?php if ($success_message): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                 <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="bg-white border border-gray-200 rounded-xl p-6 text-center lg:sticky lg:top-6 dark:bg-gray-900 dark:border-gray-700">
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-full bg-gray-100 flex items-center justify-center mb-4 dark:bg-gray-700">
                            <span class="text-3xl text-gray-500 dark:text-gray-400">👤</span>
                        </div>
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($user['Name']); ?></h2>
                        <p class="text-sm text-gray-500 mb-2 dark:text-gray-400">Member since <?php echo date('M d, Y', strtotime($user['CreatedAt'])); ?></p>
                        <p class="text-sm text-gray-600 mb-1 dark:text-gray-300">Email: <span class="font-medium dark:text-gray-100"><?php echo htmlspecialchars($user['Email']); ?></span></p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">Role: <span class="text-poultrix-green font-medium"><?php echo htmlspecialchars($user['RoleName']); ?></span></p>
                    </div>
                </div>

                <div class="lg:col-span-2 flex flex-col gap-6">
                    
                    <div class="bg-gray-100 p-1 rounded-lg w-full max-w-md dark:bg-gray-700">
                        <nav class="flex gap-1">
                            <a href="myProfile.php" class="w-full text-center py-2 px-4 bg-white shadow rounded-md text-sm font-semibold text-gray-800 dark:bg-gray-600 dark:text-gray-100">Personal Info</a> 
                            <a href="securitySettings.php" class="w-full text-center py-2 px-4 rounded-md text-sm text-gray-500 hover:text-gray-700 transition-colors dark:text-gray-400 dark:hover:text-gray-200">Security</a>
                            <a href="notifSettings.php" class="w-full text-center py-2 px-4 rounded-md text-sm text-gray-500 hover:text-gray-700 transition-colors dark:text-gray-400 dark:hover:text-gray-200">Notifications</a>
                        </nav>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl p-6 dark:bg-gray-900 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 dark:text-gray-100">Personal Information</h3>

                        <form method="POST" action="myProfile.php" class="space-y-4">
                            <input type="hidden" name="update_profile" value="1">
                            <div>
                                <label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Full Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['Name']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:focus:bg-gray-600" />
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Email Address</label>
                                <input type="email" value="<?php echo htmlspecialchars($user['Email']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-200 text-gray-500 cursor-not-allowed dark:bg-gray-600 dark:border-gray-500 dark:text-gray-400" readonly />
                                <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">Email cannot be changed.</p>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Address</label>
                                <input type="text" name="address" value="<?php echo htmlspecialchars($user['Address'] ?? ''); ?>" placeholder="Enter your address" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400 dark:focus:bg-gray-600" />
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Gender</label>
                                <select name="gender" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:focus:bg-gray-600">
                                     <option value="N/A" <?php echo (($user['Gender'] ?? 'N/A') == 'N/A') ? 'selected' : ''; ?>>Prefer not to say</option>
                                     <option value="Male" <?php echo (($user['Gender'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                                     <option value="Female" <?php echo (($user['Gender'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                                     <option value="Other" <?php echo (($user['Gender'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="text-right pt-4">
                                <button type="submit" class="bg-poultrix-green hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold transition-colors">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php $conn->close(); // <<< MOVE THE CLOSE CALL HERE ?>
    
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>