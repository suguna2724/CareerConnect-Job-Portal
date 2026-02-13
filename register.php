<?php
/**
 * register.php - FIXED DROPDOWN OPTIONS VISIBLE
 * ✅ PERFECT dropdown like screenshot + All roles working
 */

session_start();
require_once 'config.php';

try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

function sanitize($input) {
    return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateMobile($mobile) {
    return preg_match('/^\d{10}$/', $mobile);
}

function validatePassword($password) {
    return strlen($password) >= 8 && 
           preg_match('/[A-Z]/', $password) &&
           preg_match('/[0-9]/', $password) &&
           preg_match('/[!@#$%^&*]/', $password);
}

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') header('Location: admin_dashboard.php');
    elseif ($role === 'staff') header('Location: staff_dashboard.php');
    elseif ($role === 'applicant') header('Location: applicant_dashboard.php');
    exit;
}

$error = $success = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $mobile = sanitize($_POST['mobile'] ?? '');
    $role = sanitize($_POST['role'] ?? 'applicant');
    $terms_accepted = isset($_POST['terms']);
    
    $errors = [];
    if (empty($full_name) || strlen($full_name) < 2) $errors[] = 'Full name must be 2+ characters';
    if (empty($email) || !validateEmail($email)) $errors[] = 'Valid email required';
    if (empty($mobile) || !validateMobile($mobile)) $errors[] = 'Valid 10-digit mobile required';
    if (!validatePassword($password)) $errors[] = 'Password: 8+ chars, Uppercase, Number, Special char';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (!$terms_accepted) $errors[] = 'Accept Terms & Conditions required';
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered. <a href="login.php" style="color:#fef3c7;">Login →</a>';
        }
    }
    
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, mobile, role, is_active, created_at, last_activity) 
                VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())
            ");
            $stmt->execute([$full_name, $email, $hashed_password, $mobile, $role]);
            $user_id = $pdo->lastInsertId();
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['role'] = $role;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            $_SESSION['last_activity'] = time();
            $_SESSION['login_time'] = time();
            
            switch($role) {
                case 'admin': header('Location: admin_dashboard.php?welcome=1'); break;
                case 'staff': header('Location: staff_dashboard.php?welcome=1'); break;
                case 'applicant': header('Location: applicant_dashboard.php?welcome=1'); break;
                default: header('Location: index.php');
            }
            exit;
        } catch (PDOException $e) {
            error_log("Registration ERROR: " . $e->getMessage());
            $error = 'Registration failed. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
        $form_data = [
            'full_name' => $full_name,
            'email' => $email,
            'mobile' => $mobile,
            'role' => $role
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CareerConnect</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 30%, #047857 70%, #065f46 100%); 
            min-height: 100vh; 
            padding: 2rem 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container { max-width: 800px; width: 50%; }
        .logo-card { 
            background: rgba(255,255,255,0.12); 
            backdrop-filter: blur(25px); 
            border: 1px solid rgba(255,255,255,0.2); 
            border-radius: 24px; 
            padding: 2.5rem; 
            text-align: center; 
            margin-bottom: 2rem;
            box-shadow: 0 25px 60px rgba(0,0,0,0.15);
        }
        .logo-card h1 { 
            background: linear-gradient(135deg, #ffffff, #f8fafc); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            font-size: 2.4rem; 
            font-weight: 800; 
            margin-bottom: 0.5rem;
        }
        
        .register-card { 
            background: rgba(255,255,255,0.15); 
            backdrop-filter: blur(30px); 
            border: 1px solid rgba(16,185,129,0.5); 
            border-radius: 30px; 
            padding: 3.5rem 3rem; 
            color: white; 
            box-shadow: 0 25px 60px rgba(0,0,0,0.2);
            animation: slideUp 0.6s ease;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .register-card h2 { 
            text-align: center; 
            font-size: 2.2rem; 
            font-weight: 800; 
            margin-bottom: 1.5rem; 
            background: linear-gradient(135deg, #ffffff, rgba(255,255,255,0.8)); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent;
        }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.8rem; }
        .form-group { margin-bottom: 1.8rem; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-group label { 
            display: block; margin-bottom: 0.8rem; 
            font-weight: 600; color: rgba(255,255,255,0.95);
            font-size: 1rem;
        }
        
        /* 🔥 FIXED DROPDOWN - PERFECTLY VISIBLE OPTIONS */
        .form-group input, .form-group select { 
            width: 100%; padding: 1.2rem 1.5rem; 
            background: #ffffff !important;  /* WHITE background */
            border: 2px solid rgba(255,255,255,0.3); 
            border-radius: 16px; 
            color: #1f2937 !important;  /* DARK TEXT */
            font-size: 1.05rem; 
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        .form-group input::placeholder { color: rgba(31,41,55,0.5); }
        .form-group select option {
            background: #ffffff !important;
            color: #1f2937 !important;
            padding: 1rem;
            font-size: 1rem;
        }
        .form-group input:focus, .form-group select:focus { 
            outline: none; 
            border-color: #10b981; 
            box-shadow: 0 0 0 4px rgba(16,185,129,0.2);
            transform: translateY(-2px);
        }
        
        .terms-group { 
            display: flex; align-items: flex-start; gap: 0.8rem; 
            margin-bottom: 2rem; 
        }
        .terms-group input[type="checkbox"] { 
            width: 1.3rem; height: 1.3rem; 
            accent-color: #10b981; margin-top: 0.2rem;
        }
        .terms-group label { 
            margin: 0; font-size: 0.95rem; 
            color: rgba(255,255,255,0.9); line-height: 1.5;
        }
        
        .btn-register { 
            width: 100%; padding: 1.4rem; 
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border: none; 
            border-radius: 20px; font-size: 1.15rem; 
            font-weight: 700; cursor: pointer; 
            box-shadow: 0 10px 30px rgba(16,185,129,0.4); 
            transition: all 0.3s;
        }
        .btn-register:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 15px 40px rgba(16,185,129,0.5); 
        }
        
        .error-message { 
            background: rgba(239,68,68,0.2); 
            border: 1px solid rgba(239,68,68,0.5); 
            border-radius: 16px; padding: 1.2rem; 
            margin-bottom: 1.8rem; color: #fee2e2; 
            text-align: center; backdrop-filter: blur(10px);
        }
        
        .links { text-align: center; margin-top: 2rem; }
        .links a { 
            color: rgba(255,255,255,0.9); 
            text-decoration: none; font-size: 0.95rem; 
            display: block; margin: 0.5rem 0; 
            transition: color 0.3s;
        }
        .links a:hover { color: #ffffff; }
        
        @media (max-width: 480px) {
            body { padding: 1rem; }
            .register-card { padding: 2.5rem 2rem; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-card">
            <h1>CareerConnect</h1>
        </div>
        
        <div class="register-card">
            <h2>📝 Create Account</h2>
            
            <?php if ($error): ?>
                <div class="error-message"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" novalidate autocomplete="off">
                <!-- 🔥 FIXED ROLE DROPDOWN -->
                <div class="form-group full-width">
                    <label for="role">👤 Choose Your Role *</label>
                    <select name="role" id="role" required>
                        <option value="">Select Role</option>
                        <option value="applicant" <?= ($form_data['role'] ?? 'applicant') === 'applicant' ? 'selected' : '' ?>>
                            👩‍💼 Job Seeker
                        </option>
                        <option value="staff" <?= ($form_data['role'] ?? '') === 'staff' ? 'selected' : '' ?>>
                            👨‍💼 Staff
                        </option>
                        <option value="admin" <?= ($form_data['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                            🛡️ Admin
                        </option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">👤 Full Name *</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?= htmlspecialchars($form_data['full_name'] ?? '') ?>" 
                               placeholder="John Doe" required minlength="2">
                    </div>
                    <div class="form-group">
                        <label for="mobile">📱 Mobile *</label>
                        <input type="tel" id="mobile" name="mobile" 
                               value="<?= htmlspecialchars($form_data['mobile'] ?? '') ?>" 
                               placeholder="9876543210" pattern="\d{10}" required>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label for="email">📧 Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" 
                           placeholder="john@example.com" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">🔒 Password *</label>
                        <input type="password" id="password" name="password" 
                               placeholder="Min 8 chars + Upper + Number + Special" 
                               required minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">🔄 Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Re-enter password" required>
                    </div>
                </div>
                
                <div class="terms-group">
                    <input type="checkbox" id="terms" name="terms" <?= isset($_POST['terms']) ? 'checked' : '' ?> required>
                    <label for="terms">I agree to Terms of Service & Privacy Policy</label>
                </div>
                
                <button type="submit" class="btn-register">
                    🚀 Register & Access Dashboard Instantly
                </button>
            </form>
            
            <div class="links">
                <a href="login.php">🔐 Already have account? Sign In</a>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('confirm_password').addEventListener('input', function() {
            const pass = document.getElementById('password').value;
            const confirm = this.value;
            if (confirm && pass !== confirm) {
                this.style.borderColor = 'rgba(239,68,68,0.8)';
            } else {
                this.style.borderColor = 'rgba(255,255,255,0.3)';
            }
        });
    </script>
</body>
</html>
