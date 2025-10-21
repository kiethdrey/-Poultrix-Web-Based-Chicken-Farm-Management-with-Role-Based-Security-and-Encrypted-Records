<?php
//session_start();
require_once __DIR__ . '/../../../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="text-center">
        <h1 class="text-6xl font-bold text-red-500">403</h1>
        <p class="text-2xl font-semibold text-gray-800">Unauthorized</p>
        <p class="text-gray-600">You are not authorized to view this page.</p>
        <a href="<?php echo BASE_URL; ?>/assets/pages/dashboard/ownerDashboard.php" class="mt-4 inline-block bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">Go to Dashboard</a>
    </div>
</body>
</html>