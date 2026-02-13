<?php
/**
 * add_staff.php - PHPMailer Gmail SMTP (WORKS ON LOCALHOST!)
 * CareerConnect ATS - 100% Reliable Email Delivery
 */

session_start();
require_once 'config.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed');
}

// Check admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_name = $_SESSION['full_name'];

// PHPMailer Email Function (GMAIL SMTP)
function sendStaffWelcomeEmail($to_email, $staff_name, $temp_password) {
    $mail = new PHPMailer(true);
    
    try {
        // Gmail SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sugu3922@gmail.com';  // ← CHANGE THIS
        $mail->Password   = 'hhvudclmbfjnjzwa';     // ← CHANGE THIS (16-char)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Email Content
        $mail->setFrom('your-email@gmail.com', 'CareerConnect ATS');
        $mail->addAddress($to_email);
        $mail->addReplyTo('your-email@gmail.com', 'CareerConnect ATS');
        
        $mail->isHTML(true);
        $mail->Subject = '✅ Welcome to CareerConnect ATS - Your Account is Ready!';
        $mail->Body    = "
        <div style='font-family: Segoe UI, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #10b981, #059669); padding: 2rem; text-align: center; border-radius: 20px 20px 0 0;'>
                <h1 style='color: white; margin: 0; font-size: 2.5rem;'>CareerConnect ATS</h1>
            </div>
            <div style='background: white; padding: 3rem; border-radius: 0 0 20px 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1);'>
                <h2 style='color: #1f2937; font-size: 1.8rem; margin-bottom: 1.5rem;'>Welcome $staff_name! 🎉</h2>
                <p style='font-size: 1.1rem; color: #6b7280; line-height: 1.6;'>
                    Your <strong>HR Staff</strong> account has been created!
                </p>
                
                <div style='background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 2rem; border-radius: 16px; text-align: center; margin: 2rem 0;'>
                    <h3 style='margin: 0 0 1rem 0;'>📧 Login Credentials</h3>
                    <div style='background: rgba(255,255,255,0.2); padding: 1.5rem; border-radius: 12px; margin-bottom: 1rem;'>
                        <strong>Email:</strong> $to_email<br>
                        <strong>Password:</strong> <span style='font-size: 1.4rem; font-weight: 800;'>$temp_password</span>
                    </div>
                    <a href='http://localhost/careerconnect/login.php' style='background: white; color: #10b981; padding: 1.2rem 2.5rem; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 1.1rem; display: inline-block;'>🚀 Login Now</a>
                </div>
            </div>
        </div>";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email failed: {$mail->ErrorInfo}");
        return false;
    }
}

// Handle form submission
$message = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_name = trim($_POST['staff_name'] ?? '');
    $staff_email = trim($_POST['staff_email'] ?? '');
    $staff_mobile = trim($_POST['staff_mobile'] ?? '');
    
    if ($staff_name && filter_var($staff_email, FILTER_VALIDATE_EMAIL) && preg_match('/^\d{10}$/', $staff_mobile)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$staff_email]);
            if ($stmt->fetch()) {
                $error = "❌ Email '$staff_email' already exists!";
            } else {
                $temp_password = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'), 0, 10);
                $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, mobile, role, is_active, created_at) VALUES (?, ?, ?, ?, 'staff', 1, NOW())");
                $stmt->execute([$staff_name, $staff_email, $hashed_password, $staff_mobile]);
                
                $email_sent = sendStaffWelcomeEmail($staff_email, $staff_name, $temp_password);
                
                if ($email_sent) {
                    $message = "✅ Staff '$staff_name' added & email sent to <strong>$staff_email</strong>!";
                } else {
                    $message = "✅ Staff '$staff_name' added! ⚠️ Email failed (check Gmail spam)";
                }
            }
        } catch (PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    } else {
        $error = "❌ Fill all fields correctly!";
    }
}

// Rest of your HTML remains EXACTLY THE SAME...
$staff_count = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff'");
    $staff_count = $stmt->fetch()['count'];
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff - CareerConnect ATS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%); 
            min-height: 100vh; padding: 2rem 1rem; 
        }
        
        .container { max-width: 800px; margin: 0 auto; }
        .back-btn { 
            display: inline-flex; align-items: center; gap: 0.5rem; 
            color: rgba(255,255,255,0.9); text-decoration: none; 
            font-weight: 600; font-size: 1.1rem; margin-bottom: 2rem; 
            padding: 1rem 1.5rem; background: rgba(255,255,255,0.15); 
            border-radius: 16px; backdrop-filter: blur(10px); 
            transition: all 0.3s;
        }
        .back-btn:hover { color: white; background: rgba(255,255,255,0.25); transform: translateY(-2px); }
        
        .header-card { 
            background: rgba(255,255,255,0.15); backdrop-filter: blur(30px); 
            border: 1px solid rgba(255,255,255,0.3); border-radius: 30px; 
            padding: 1rem; text-align: center; color: white; 
            box-shadow: 0 25px 60px rgba(0,0,0,0.2); margin-bottom: 3rem;
        }
        .header-card h1 { 
            font-size: 2.8rem; font-weight: 800; 
            background: linear-gradient(135deg, #ffffff, rgba(255,255,255,0.8)); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
            margin-bottom: 1rem;
        }
        .staff-count { 
            background: rgba(255,255,255,0.2); padding: 1rem 2rem; 
            border-radius: 20px; font-size: 1.2rem; font-weight: 600;
        }
        
        .form-card { 
            background: rgba(255,255,255,0.95); backdrop-filter: blur(30px); 
            border-radius: 30px; padding: 3.5rem; box-shadow: 0 25px 60px rgba(0,0,0,0.2);
        }
        
        .message { padding: 1.5rem 2rem; border-radius: 16px; margin-bottom: 2.5rem; font-weight: 600; font-size: 1.1rem; }
        .success { background: rgba(16,185,129,0.2); color: #065f46; border: 2px solid rgba(16,185,129,0.5); }
        .error { background: rgba(239,68,68,0.2); color: #dc2626; border: 2px solid rgba(239,68,68,0.5); }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2.5rem; }
        .form-group { margin-bottom: 2rem; }
        .form-group label { display: block; margin-bottom: 0.8rem; font-weight: 700; color: #374151; font-size: 1.1rem; }
        .form-group input { width: 100%; padding: 1.3rem 1.5rem; border: 2px solid rgba(0,0,0,0.1); border-radius: 16px; font-size: 1.1rem; transition: all 0.3s; background: #f9fafb; }
        .form-group input:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,0.1); transform: translateY(-2px); }
        .form-group input::placeholder { color: #9ca3af; }
        
        .btn-add-staff { 
            width: 100%; padding: 1.5rem; background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border: none; border-radius: 20px; font-size: 1.3rem; 
            font-weight: 800; cursor: pointer; transition: all 0.3s; 
            display: flex; align-items: center; justify-content: center; gap: 1rem;
        }
        .btn-add-staff:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(16,185,129,0.4); }
        
        .features { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 1.5rem; margin-top: 3rem; text-align: center;
        }
        .feature { padding: 2rem; background: rgba(255,255,255,0.7); border-radius: 20px; }
        .feature-icon { font-size: 3rem; color: #10b981; margin-bottom: 1rem; }
        .feature h4 { font-size: 1.3rem; font-weight: 800; color: #1f2937; margin-bottom: 0.5rem; }
        .feature p { color: #6b7280; }
        
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-card { padding: 2.5rem 2rem; }
            body { padding: 1rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back Button -->
        <a href="admin_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Admin Dashboard
        </a>
        
        <!-- Header -->
        <div class="header-card">
            <h1><i class="fas fa-user-plus"></i> Add New Staff</h1>
           
        </div>
        
        <!-- Form Card -->
        <div class="form-card">
            <?php if ($message): ?>
                <div class="message success"><?= $message ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="message error"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" novalidate autocomplete="off">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="staff_name">👤 Full Name *</label>
                        <input type="text" id="staff_name" name="staff_name" 
                               placeholder="Enter staff full name" required minlength="2">
                    </div>
                    <div class="form-group">
                        <label for="staff_mobile">📱 Mobile Number *</label>
                        <input type="tel" id="staff_mobile" name="staff_mobile" 
                               placeholder="9876543210" pattern="\d{10}" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="staff_email">📧 Email Address * 
                        <span style="font-weight: 400; font-size: 0.9rem; color: #6b7280;">
                            (Staff will receive login details here)
                        </span>
                    </label>
                    <input type="email" id="staff_email" name="staff_email" 
                           placeholder="staff@company.com" required>
                </div>
                
                <button type="submit" class="btn-add-staff">
                    <i class="fas fa-rocket"></i> Create Staff Account & Send Email
                </button>
            </form>
        </div>
        
        <

    <script>
        // Real-time form validation
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.validity.valid) {
                    this.style.borderColor = '#10b981';
                } else {
                    this.style.borderColor = '#ef4444';
                }
            });
        });
        
        // Email format validation
        document.getElementById('staff_email').addEventListener('input', function() {
            const email = this.value;
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            this.style.borderColor = isValid ? '#10b981' : '#ef4444';
        });
    </script>
</body>
