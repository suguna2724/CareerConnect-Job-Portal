<?php
/**
 * forgot_password.php - PHPMailer FIXED (NO use statements) - 100% WORKING
 * Email → Reset → Auto-login → Gmail SMTP Email ✅ localhost:8080
 */

session_start();
require_once 'config.php';

function sanitize($input) { return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8'); }
function validateEmail($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }

$pdo = null;
try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed');
}

$step = 'email';
$email = '';
$errors = [];
$email_sent = false;

// === STEP 1: EMAIL FORM ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reset'])) {
    $email = sanitize($_POST['email']);
    
    if (!validateEmail($email)) {
        $errors[] = 'Please enter a valid email address';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $errors[] = 'No account found with this email address';
        } else {
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_time'] = time();
            $step = 'reset';
        }
    }
}

// === STEP 2: PASSWORD RESET ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && isset($_SESSION['reset_email'])) {
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');
    $user_id = $_SESSION['reset_user_id'];
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match';
    } elseif (time() - $_SESSION['reset_time'] > 1800) {
        unset($_SESSION['reset_email'], $_SESSION['reset_user_id'], $_SESSION['reset_time']);
        $errors[] = 'Session expired. Please start over.';
        $step = 'email';
    } else {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $_SESSION['reset_email'];
            $_SESSION['role'] = 'applicant';
            $_SESSION['login_time'] = time();
            
            $email_sent = sendPasswordChangedEmail($pdo, $_SESSION['email']);
            
            unset($_SESSION['reset_email'], $_SESSION['reset_user_id'], $_SESSION['reset_time']);
            $step = 'success';
            
        } catch (Exception $e) {
            $errors[] = 'Password update failed. Please try again.';
        }
    }
}

// ✅ FIXED PHPMailer - NO 'use' statements - FULLY QUALIFIED NAMES
function sendPasswordChangedEmail($pdo, $email) {
    // Load PHPMailer files
    require_once 'PHPMailer/src/Exception.php';
    require_once 'PHPMailer/src/PHPMailer.php';
    require_once 'PHPMailer/src/SMTP.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Gmail SMTP settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'sugu3922@gmail.com';
        $mail->Password = 'hhvudclmbfjnjzwa';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // User info
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        $full_name = $user['full_name'] ?? 'User';
        
        // Email content
        $mail->setFrom('sugu3922@gmail.com', 'CareerConnect ATS');
        $mail->addAddress($email, $full_name);
        $mail->isHTML(true);
        $mail->Subject = '✅ Password Changed Successfully - CareerConnect';
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head><meta charset='UTF-8'></head>
        <body style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#f5f7fa;padding:20px'>
            <div style='background:white;border-radius:15px;box-shadow:0 10px 30px rgba(0,0,0,0.1);overflow:hidden'>
                <div style='background:linear-gradient(135deg,#10b981,#059669);color:white;padding:2rem;text-align:center'>
                    <div style='font-size:4rem'>✅</div>
                    <h1 style='margin:0'>Password Changed Successfully!</h1>
                </div>
                <div style='padding:2.5rem'>
                    <h2>Hi " . htmlspecialchars($full_name) . ",</h2>
                    <p>Your CareerConnect password was updated at <strong>" . date('F j, Y g:i A') . "</strong></p>
                    <p style='text-align:center;margin:2rem 0'>
                        <a href='http://localhost:8080/careerconnect/applicant_dashboard.php' 
                           style='background:#10b981;color:white;padding:15px 30px;text-decoration:none;border-radius:8px;font-weight:600;display:inline-block'>
                            Go to Dashboard
                        </a>
                    </p>
                    <div style='background:#fef3c7;padding:1rem;border-radius:8px;border-left:4px solid #f59e0b'>
                        <strong>🔒 Security:</strong> Protected with bcrypt encryption
                    </div>
                </div>
                <div style='background:#f8fafc;padding:1.5rem;text-align:center;color:#6b7280;font-size:0.9rem'>
                    <p>Best regards,<br><strong>CareerConnect ATS Team</strong></p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $step === 'reset' ? 'Set New Password' : 'Forgot Password' ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {--primary:#10b981;--glass:rgba(255,255,255,0.12);--text-light:rgba(255,255,255,0.95);}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,var(--primary),#059669);min-height:100vh;padding:2rem;display:flex;align-items:center;justify-content:center;}
        .container{background:var(--glass);backdrop-filter:blur(30px);border:1px solid rgba(255,255,255,0.2);padding:2.5rem;border-radius:24px;box-shadow:0 25px 50px rgba(0,0,0,0.25);max-width:420px;width:100%;}
        .logo{text-align:center;margin-bottom:2rem;}
        .logo i{font-size:3.5rem;background:linear-gradient(135deg,white,#f0f9ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:1rem;}
        .logo h1{background:linear-gradient(135deg,white,#f0f9ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;font-size:2rem;font-weight:800;}
        .logo p{color:var(--text-light);opacity:0.9;margin-top:0.5rem;}
        .message{padding:1.8rem 2rem;border-radius:16px;margin-bottom:2rem;text-align:center;}
        .success{background:rgba(16,185,129,0.25);border:1px solid rgba(16,185,129,0.5);color:#065f46;}
        .error{background:rgba(239,68,68,0.2);border:1px solid rgba(239,68,68,0.4);color:#991b1b;}
        .form-group{margin-bottom:1.8rem;}
        label{display:block;margin-bottom:0.8rem;color:var(--text-light);font-weight:700;}
        input{width:100%;padding:1.2rem 1.5rem;border:2px solid rgba(255,255,255,0.2);border-radius:16px;background:rgba(255,255,255,0.15);color:white;font-size:1rem;transition:all 0.3s;}
        input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(16,185,129,0.2);}
        input::placeholder{color:rgba(255,255,255,0.6);}
        .btn-primary{width:100%;padding:1.3rem;background:linear-gradient(135deg,var(--primary),#059669);color:white;border:none;border-radius:20px;font-size:1.1rem;font-weight:800;cursor:pointer;transition:all 0.3s;box-shadow:0 8px 25px rgba(16,185,129,0.3);}
        .btn-primary:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 12px 35px rgba(16,185,129,0.4);}
        .btn-primary:disabled{opacity:0.5;cursor:not-allowed;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-bottom:1.5rem;}
        .security{background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.4);border-radius:16px;padding:1.2rem;margin-top:1.5rem;text-align:center;font-size:0.9rem;color:var(--text-light);}
        @media(max-width:480px){.form-row{grid-template-columns:1fr;}}
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <?php if ($step === 'reset'): ?>
                <i class="fas fa-lock-open"></i>
                <h1>Set New Password</h1>
                <p>Enter your new password to continue</p>
            <?php else: ?>
                <i class="fas fa-key"></i>
                <h1>Forgot Password</h1>
                <p>Enter your email address</p>
            <?php endif; ?>
        </div>
        
        <?php if ($step === 'success'): ?>
            <div class="message success">
                <i class="fas fa-check-circle" style="font-size:3.5rem;margin-bottom:1rem;color:#065f46;"></i>
                <h3>✅ Password Changed Successfully!</h3>
                <p style="margin:1rem 0;">
                    
                    <?php if ($email_sent): ?>
                        ✓ Confirmation email sent successfully
                    <?php else: ?>
                        ⚠️ Email failed (check spam or XAMPP logs)
                    <?php endif; ?><br>
                    Redirecting to dashboard...
                </p>
                <script>setTimeout(()=>location.href='applicant_dashboard.php',2500);</script>
            </div>
            
        <?php elseif (!empty($errors)): ?>
            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <?= htmlspecialchars($error) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($step === 'email'): ?>
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus>
                </div>
                <button type="submit" name="send_reset" class="btn-primary">
                    <i class="fas fa-arrow-right"></i> Continue
                </button>
            </form>
            
        <?php elseif ($step === 'reset'): ?>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password</label>
                        <input type="password" name="password" id="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock-open"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm" required>
                    </div>
                </div>
                <button type="submit" name="reset_password" class="btn-primary" id="submitBtn">
                    <i class="fas fa-sign-in-alt"></i> Change Password & Login
                </button>
            </form>
        <?php endif; ?>
        
       
    </div>

    <?php if ($step === 'reset'): ?>
    <script>
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm');
        const button = document.getElementById('submitBtn');
        function validate() {
            const pass = password.value.trim();
            const conf = confirm.value.trim();
            const valid = pass.length >= 6 && conf.length >= 6 && pass === conf;
            button.disabled = !valid;
            button.innerHTML = valid ? '<i class="fas fa-sign-in-alt"></i> Change Password & Login' : '<i class="fas fa-times"></i> Passwords must match';
        }
        password.addEventListener('input', validate);
        confirm.addEventListener('input', validate);
        validate();
    </script>
    <?php endif; ?>
</body>
</html>
