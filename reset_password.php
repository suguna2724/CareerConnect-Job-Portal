<?php
/**
 * reset_password.php - ABSOLUTE NO DASHBOARD REDIRECT
 * ✅ HARDCODED SUCCESS SCREEN → LOGIN ONLY (NO SESSION TRICKS)
 */

session_start();
require_once 'config.php';

// 🔥 FORCE CLEAR ALL SESSION DATA (CRITICAL)
session_unset();
session_destroy();
session_start(); // Clean slate

function sanitize($input) { 
    return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8'); 
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function isValidResetToken($token) {
    if (!isset($_SESSION['reset_token']) || $_SESSION['reset_token']['used']) {
        return false;
    }
    if ($_SESSION['reset_token']['token'] !== $token) {
        return false;
    }
    if (time() > $_SESSION['reset_token']['expires']) {
        unset($_SESSION['reset_token']);
        return false;
    }
    return true;
}

$errors = [];
$success = '';
$token = sanitize($_GET['token'] ?? '');
$valid_token = false;
$user_email = '';
$step = 'verify';

try {
    if (!empty($token) && isValidResetToken($token)) {
        $valid_token = true;
        $user_email = $_SESSION['reset_token']['email'];
        $step = 'reset';
        
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ?");
        $stmt->execute([$user_email]);
        if (!$stmt->fetch()) {
            $errors[] = 'User not found.';
            $valid_token = false;
            $step = 'invalid';
        }
    } else {
        $step = 'invalid';
        $errors[] = 'Invalid/expired link. <a href="forgot_password.php">Get new link</a>';
    }
    
    // 🔥 PASSWORD RESET - ZERO SESSION SETTING
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        // Simple validation
        if (strlen($password) < 8 || $password !== $confirm || 
            !preg_match('/[A-Z]/', $password) || 
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[!@#$%^&*]/', $password)) {
            $errors[] = 'Password: 8+ chars, Uppercase, Number, Special char';
        } else {
            // UPDATE PASSWORD ONLY
            $hashed_password = hashPassword($password);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE email = ?");
            $stmt->execute([$hashed_password, $user_email]);
            
            // MARK TOKEN USED (ONLY)
            $_SESSION['reset_token']['used'] = true;
            
            // 🔥 HARDCODED SUCCESS - NO SESSION
            $success = "✅ Password reset successful! Please login with new password.";
            $step = 'success';
        }
    }
    
} catch (Exception $e) {
    $errors[] = 'Error occurred.';
    $step = 'invalid';
}

// 🔥 CRITICAL: DESTROY SESSION AGAIN (DOUBLE PROTECTION)
if ($step === 'success') {
    session_unset();
    session_destroy();
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - CareerConnect</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%);
            min-height: 100vh; display: flex; align-items: center; 
            justify-content: center; padding: 2rem;
        }
        .container {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(25px);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 24px;
            padding: 3rem; max-width: 450px; width: 100%; color: white;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        .logo i { font-size: 4rem; color: #10b981; margin-bottom: 1rem; }
        .logo h1 { font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem; }
        
        .success-box {
            background: rgba(16,185,129,0.3); border: 2px solid #10b981;
            border-radius: 20px; padding: 3rem 2rem; margin-bottom: 2rem;
        }
        .error-box {
            background: rgba(239,68,68,0.2); border: 2px solid #ef4444;
            border-radius: 20px; padding: 2rem; margin-bottom: 2rem;
        }
        
        .btn-login {
            display: inline-block; padding: 1.2rem 3rem; 
            background: linear-gradient(135deg, #10b981, #059669);
            color: white; text-decoration: none; border-radius: 20px;
            font-weight: 700; font-size: 1.1rem; transition: all 0.3s;
            box-shadow: 0 8px 20px rgba(16,185,129,0.3);
        }
        .btn-login:hover {
            transform: translateY(-3px); box-shadow: 0 15px 30px rgba(16,185,129,0.4);
        }
        
        input[type="password"] {
            width: 100%; padding: 1.2rem; margin-bottom: 1rem;
            background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.3);
            border-radius: 16px; color: white; font-size: 1rem;
        }
        input[type="password"]:focus { outline: none; border-color: #10b981; }
        input[type="password"]::placeholder { color: rgba(255,255,255,0.6); }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        button {
            width: 100%; padding: 1.3rem; background: linear-gradient(135deg, #10b981, #059669);
            color: white; border: none; border-radius: 20px; font-size: 1.1rem;
            font-weight: 700; cursor: pointer;
        }
        .links a {
            color: rgba(255,255,255,0.8); text-decoration: none;
            display: block; margin: 1rem 0; font-weight: 600;
        }
        .links a:hover { color: white; }
        
        @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <i class="fas fa-key"></i>
            <h1>Password Reset</h1>
        </div>

        <?php if ($step === 'success'): ?>
            <!-- 🔥 HARDCODED SUCCESS SCREEN -->
            <div class="success-box">
                <i class="fas fa-check-circle" style="font-size: 4rem; color: #10b981; margin-bottom: 1.5rem;"></i>
                <h2 style="font-size: 1.8rem; margin-bottom: 1rem;">Success!</h2>
                <p style="font-size: 1.1rem; line-height: 1.6; margin-bottom: 2rem;">
                    <?= $success ?>
                </p>
        
            </div>

        <?php elseif ($step === 'invalid' || !empty($errors)): ?>
            <div class="error-box">
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: 1rem;"></i>
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
                <a href="forgot_password.php" class="btn-login" style="margin-top: 1.5rem; display: inline-block;">
                    <i class="fas fa-redo"></i> Get New Reset Link
                </a>
            </div>

        <?php else: ?>
            <!-- RESET FORM -->
            <div style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 16px; margin-bottom: 2rem;">
                <div style="color: #10b981; font-weight: 700; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i> Valid for: <?= htmlspecialchars($user_email) ?>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error-box"><?php foreach ($errors as $error) echo $error . '<br>'; ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="form-row">
                    <div>
                        <label>New Password *</label>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" required autocomplete="new-password">
                    </div>
                </div>
                <button type="submit">
                    <i class="fas fa-lock"></i> Reset Password
                </button>
            </form>
        <?php endif; ?>

        
    </div>
</body>
</html>
