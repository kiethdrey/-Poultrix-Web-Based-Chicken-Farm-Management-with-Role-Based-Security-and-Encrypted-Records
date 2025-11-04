<?php
session_start();
require_once __DIR__ . '/../../../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta charset="utf-8"/>
    <title>Poultrix - Reset Password</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    
    <!-- Custom brand colors -->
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
            
            <a href="login.php" class="absolute top-6 left-6 flex items-center gap-2 text-gray-600 hover:text-poultrix-green font-semibold transition-colors" aria-label="Back to Login">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
                <span>Back to Login</span>
            </a>
            
            <div class="text-center">
                <div class="inline-block p-4 bg-green-100 rounded-full mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-poultrix-green" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H5v-2H3v-2H1v-4a6 6 0 017.743-5.743z" />
                    </svg>
                </div>
                
                <h2 class="text-2xl font-semibold text-gray-800">Reset Password</h2>
                <p class="text-gray-600 mt-2">Create a new password for your Poultrix account.</p>
            </div>
            
            <form class="mt-8 space-y-4" novalidate>
                <!-- New Password -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="new-password">New Password</label>
                    <div class="relative">
                        <input class="w-full px-4 py-2 border border-red-500 rounded-lg bg-gray-50 pr-10 focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="Create a password" type="password" id="new-password" required aria-invalid="true" />
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500">
                           <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </div>
                    </div>
                    <p class="text-xs text-red-600 mt-1">Password must be at least 6 characters</p>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="confirm-password">Confirm New Password</label>
                    <input class="w-full px-4 py-2 border border-red-500 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="Confirm your password" type="password" id="confirm-password" required aria-invalid="true" />
                    <p class="text-xs text-red-600 mt-1">Passwords do not match</p>
                </div>
                
                <!-- This button should link to the final success page -->
                <a href="password-reset-success.php" class="block w-full pt-2">
                    <button class="w-full py-3 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-600 transition-colors" type="button">
                        Reset Password
                    </button>
                </a>
            </form>
        </section>

        <!-- Progress Indicator (Step 3 of 4) -->
        <nav class="flex gap-2 w-1/2 mx-auto mt-8" aria-label="Progress indicator">
            <div class="h-2 flex-1 bg-poultrix-green rounded-full" aria-hidden="true"></div>
            <div class="h-2 flex-1 bg-poultrix-green rounded-full" aria-hidden="true"></div>
            <div class="h-2 flex-1 bg-poultrix-green rounded-full" role="progressbar" aria-valuenow="3" aria-valuemin="1" aria-valuemax="4" aria-label="Step 3 of 4"></div>
            <div class="h-2 flex-1 bg-gray-200 rounded-full" aria-hidden="true"></div>
        </nav>
    </main>
</body>
</html>