# 🐔 Poultrix - Poultry Farm Management System

Poultrix is a web-based **Poultry Farm Management System** designed to streamline and automate farm operations such as flock tracking, inventory management, sales reporting, and financial monitoring. The system is built using **PHP**, **HTML**, and **Tailwind CSS**, with a **MySQL** backend for data storage.

## 🚀 Features

- 🐣 **Flock Management**  
  Add, view, and manage flock details including breed, age, and health status.

- 🛒 **Inventory Tracking**  
  Monitor feed, medicine, and other poultry supplies in real-time.

- 💰 **Sales & Financial Reports**  
  Generate and export financial reports using built-in PDF and spreadsheet functionalities.

- 📄 **Export Functionality**  
  Export data to PDF using TCPDF and to Excel/CSV using PhpSpreadsheet.

- 🔔 **Email Notifications**  
  Send automated email alerts using PHPMailer (e.g., low inventory warnings).

- 🔐 **Role-Based Access Control (RBAC)**  
  Ensure secure access based on user roles like Admin, Manager, and Staff.

## 🛠️ Technologies Used

| Component         | Technology                        |
|-------------------|-----------------------------------|
| Backend           | PHP                               |
| Frontend          | HTML + Tailwind CSS               |
| Database          | MySQL                             |
| Package Manager   | Composer                          |
| Libraries         | PHPMailer, TCPDF, PhpSpreadsheet  |

---

## 📦 Installation Guide

### 🖥️ Prerequisites

- PHP >= 7.4  
- MySQL / MariaDB  
- Composer  
- Web Server (Apache / Nginx)  
- Node.js & NPM (optional, for Tailwind builds)

### 🔧 Setup Steps

1. **Clone the repository:**
   ```bash
   git clone https://github.com/yourusername/poultrix.git
   cd poultrix
Install Composer dependencies:

bash
Copy code
composer install
Setup environment file:
Duplicate .env.example to .env or configure database credentials directly in config.php.

Import Database:
Create a new MySQL database and import the SQL file:

sql
Copy code
mysql -u root -p poultrix < database/poultrix.sql
Serve the App:
Point your Apache/Nginx server to the /public folder or use PHP's built-in server:

bash
Copy code
php -S localhost:8000 -t public
Access App:
http://localhost:8000

📧 Email Setup (PHPMailer)
Configure SMTP settings in forgot-password.php:
$mail->Host = 'smtp.example.com';
$mail->Username = 'you@example.com';
$mail->Password = 'yourpassword';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

📄 PDF & Spreadsheet Exports
PDF Export: Powered by TCPDF

Excel/CSV Export: Powered by PhpSpreadsheet

Examples are located in the exports/ folder.

👥 Contributing
Contributions are welcome! Feel free to submit issues or pull requests to enhance the system.

📝 License
This project is licensed under the MIT License.

🙌 Acknowledgements
PHPMailer
TCPDF
PhpSpreadsheet
Tailwind CSS
