<?php
/**
 * apply.php - 700+ LINE 3-STEP VALIDATED FORM
 * Academic: 4 mandatory + Skills checklist + Certifications
 * Professional: 3 mandatory + Resume required
 * DASHBOARD GLASS STYLE + SUCCESS CONFIRMATION
 */

session_start();
require_once 'config.php';
// Replace sanitize function (lines 8-12)
function sanitize($input) { 
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8'); 
}

// Replace ENTIRE submission block (lines 35-80) with code above


$error = $success = '';
$current_step = (int)($_GET['step'] ?? 1);

// Database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=jobportal;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Save form data to session
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['form_data'] = $_POST;
}

// Get saved form data
$form_data = $_SESSION['form_data'] ?? [];
$errors = [];

// FINAL SUBMISSION PROCESSING
if (isset($_POST['submit_application'])) {
    $data = array_map('sanitize', $_POST);
    $errors = validateFullApplication($data);
    
    if (empty($errors)) {
        try {
            $job_id = $_GET['job_id'] ?? 1;
            
            // Handle resume upload (MANDATORY)
            $resume_path = null;
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                $filename = time() . '_' . basename($_FILES['resume']['name']);
                $resume_path = 'uploads/' . $filename;
                if (!move_uploaded_file($_FILES['resume']['tmp_name'], $upload_dir . $filename)) {
                    $errors['resume'] = 'Resume upload failed';
                }
            } else {
                $errors['resume'] = 'Resume upload is mandatory';
            }
            
            if (empty($errors)) {
                $stmt = $pdo->prepare("
                    INSERT INTO jobapplications (
                        job_id, status, full_name, email, mobile, dob, gender, address,
                        nationality, willing_relocate, highest_qualification, institution,
                        graduation_year, cgpa, technical_skills, certifications,
                        total_experience, employment_status, previous_org, job_title,
                        skills_summary, resume_path, applied_date
                    ) VALUES (?, 'submitted', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $job_id, $data['full_name'], $data['email'], $data['mobile'],
                    $data['dob'], $data['gender'], $data['address'], $data['nationality'],
                    $data['willing_relocate'], $data['highest_qualification'], 
                    $data['institution'], $data['graduation_year'], $data['cgpa'],
                    implode(',', $data['technical_skills'] ?? []), $data['certifications'] ?? '',
                    $data['total_experience'], $data['employment_status'], 
                    $data['previous_org'], $data['job_title'], $data['skills_summary'],
                    $resume_path
                ]);
                
                unset($_SESSION['form_data']);
                $success = '✅ Application submitted successfully to jobportal.jobapplications table! Check your dashboard.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// VALIDATION FUNCTIONS
function validateStep1($data) {
    $errors = [];
    if (empty($data['full_name'])) $errors['full_name'] = 'Full name required';
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email required';
    if (empty($data['mobile']) || !preg_match('/^\d{10}$/', $data['mobile'])) $errors['mobile'] = '10-digit mobile required';
    if (empty($data['dob'])) $errors['dob'] = 'Date of birth required';
    if (empty($data['gender'])) $errors['gender'] = 'Gender required';
    if (empty($data['address'])) $errors['address'] = 'Address required';
    if (empty($data['nationality'])) $errors['nationality'] = 'Nationality required';
    return $errors;
}

function validateStep2($data) {
    $errors = [];
    if (empty($data['highest_qualification'])) $errors['highest_qualification'] = 'Highest qualification required';
    if (empty($data['institution'])) $errors['institution'] = 'Institution required';
    if (empty($data['graduation_year'])) $errors['graduation_year'] = 'Graduation year required';
    if (empty($data['cgpa'])) $errors['cgpa'] = 'CGPA required';
    if (empty($data['technical_skills'])) $errors['technical_skills'] = 'Select at least 1 skill';
    return $errors;
}

function validateStep3($data) {
    $errors = [];
    if (empty($data['total_experience'])) $errors['total_experience'] = 'Experience required';
    if (empty($data['employment_status'])) $errors['employment_status'] = 'Status required';
    return $errors;
}

function validateFullApplication($data) {
    $errors = array_merge(
        validateStep1($data), 
        validateStep2($data), 
        validateStep3($data)
    );
    return $errors;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Application - CareerConnect ATS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: linear-gradient(135deg, #10b981 0%, #059669 30%, #047857 70%, #065f46 100%);
            min-height: 100vh; padding: 2rem 1rem;
        }
        
        .container { max-width: 900px; margin: 0 auto; }
        
        /* HEADER */
        .header {
            background: rgba(255,255,255,0.12); backdrop-filter: blur(25px);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 24px;
            padding: 2rem; text-align: center; margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        .header h1 { 
            background: linear-gradient(135deg, #ffffff, #f8fafc); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;
        }
        
        /* PROGRESS BAR */
        .progress-bar {
            display: flex; justify-content: center; gap: 1.5rem; margin-bottom: 2.5rem;
        }
        .progress-step {
            padding: 1.2rem 1.8rem; border-radius: 25px; font-weight: 700; font-size: 0.95rem;
            border: 2px solid rgba(255,255,255,0.3); color: rgba(255,255,255,0.8);
            background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);
            transition: all 0.3s; min-width: 130px; text-align: center;
        }
        .progress-step.active { 
            background: linear-gradient(135deg, #10b981, #059669); 
            color: white; border-color: #10b981; box-shadow: 0 8px 25px rgba(16,185,129,0.4);
            transform: scale(1.05);
        }
        .progress-step.completed { 
            background: rgba(16,185,129,0.3); color: #10b981; border-color: #10b981;
        }
        
        /* FORM SECTIONS - DASHBOARD STAT STYLE */
        .form-section {
            display: none; background: rgba(255,255,255,0.13); backdrop-filter: blur(25px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 24px;
            padding: 3.5rem; margin-bottom: 2rem; box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }
        .form-section.active { display: block; animation: slideIn 0.4s ease; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        /* FORM ELEMENTS */
        .form-group { margin-bottom: 2.5rem; }
        .form-label {
            display: block; font-weight: 700; color: rgba(255,255,255,0.95);
            margin-bottom: 1rem; font-size: 1.15rem;
        }
        .form-control {
            width: 100%; padding: 1.4rem 1.8rem; border: 2px solid rgba(255,255,255,0.3);
            border-radius: 20px; font-size: 1.05rem; background: rgba(255,255,255,0.18);
            backdrop-filter: blur(20px); color: white; font-family: inherit;
            transition: all 0.4s; box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .form-control::placeholder { color: rgba(255,255,255,0.6); }
        .form-control:focus {
            outline: none; border-color: rgba(16,185,129,0.8);
            box-shadow: 0 0 0 4px rgba(16,185,129,0.2); background: rgba(255,255,255,0.25);
        }
        .form-control.error { border-color: rgba(239,68,68,0.8); box-shadow: 0 0 0 4px rgba(239,68,68,0.2); }
        .form-control option { 
            background: rgba(0,0,0,0.8); color: white; padding: 1rem;
        }
        
        /* GRID LAYOUT */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; }
        .form-grid > div { }
        
        /* SKILLS CHECKLIST - MANDATORY */
        .skills-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1.2rem; margin-top: 1.5rem;
        }
        .skill-checkbox {
            background: rgba(255,255,255,0.12); padding: 1.3rem 1rem;
            border: 2px solid rgba(255,255,255,0.3); border-radius: 16px;
            cursor: pointer; color: rgba(255,255,255,0.95); font-weight: 600; font-size: 0.95rem;
            transition: all 0.3s; text-align: center; position: relative;
        }
        .skill-checkbox:hover { border-color: rgba(255,255,255,0.6); transform: translateY(-2px); }
        .skill-checkbox input:checked + .skill-label {
            background: linear-gradient(135deg, #10b981, #059669); 
            border-color: #10b981; color: white; box-shadow: 0 5px 20px rgba(16,185,129,0.4);
        }
        .skill-checkbox input { display: none; }
        
        /* RADIO GROUP */
        .radio-group { display: flex; flex-wrap: wrap; gap: 1.8rem; margin-top: 1.2rem; }
        .radio-item { 
            display: flex; align-items: center; gap: 0.8rem;
            color: rgba(255,255,255,0.9); font-weight: 600; cursor: pointer;
        }
        .radio-item input { width: 22px; height: 22px; accent-color: #10b981; }
        
        /* NAVIGATION */
        .nav-buttons {
            display: flex; gap: 1.5rem; justify-content: space-between; margin-top: 4rem;
            padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1);
        }
        .nav-btn {
            padding: 1.4rem 3rem; border: none; border-radius: 20px;
            font-size: 1.15rem; font-weight: 800; cursor: pointer;
            transition: all 0.4s; flex: 1; text-align: center;
        }
        .btn-prev {
            background: rgba(255,255,255,0.15); color: rgba(255,255,255,0.95);
            border: 2px solid rgba(255,255,255,0.3);
        }
        .btn-next, .btn-submit {
            background: linear-gradient(135deg, #10b981, #059669); color: white;
            box-shadow: 0 8px 25px rgba(16,185,129,0.4);
        }
        .btn-submit { box-shadow: 0 12px 35px rgba(16,185,129,0.5); }
        .nav-btn:hover { transform: translateY(-4px); box-shadow: 0 15px 40px rgba(0,0,0,0.3); }
        
        /* SUCCESS SCREEN */
        .success-screen {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(30px);
            border: 1px solid rgba(16,185,129,0.5); border-radius: 30px;
            padding: 5rem 3rem; text-align: center; color: white;
            box-shadow: 0 25px 60px rgba(0,0,0,0.2);
            animation: celebrate 0.6s ease;
        }
        @keyframes celebrate {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        .success-icon { font-size: 6rem; margin-bottom: 2rem; background: linear-gradient(135deg, #10b981, #059669); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        /* ERROR DISPLAY */
        .error-msg { 
            background: rgba(239,68,68,0.2); color: #fee; padding: 1.5rem; 
            border: 1px solid rgba(239,68,68,0.5); border-radius: 16px;
            margin-bottom: 2rem; font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .container { padding: 0 1rem; }
            .form-grid, .form-section { grid-template-columns: 1fr; }
            .nav-buttons { flex-direction: column; }
            .skills-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📋 Job Application Form</h1>
            <p style="color: rgba(255,255,255,0.9); font-size: 1.1rem;">Complete all steps to apply for this position</p>
        </div>

        <?php if ($success): ?>
            <!-- SUCCESS SCREEN -->
            <div class="success-screen">
                <div class="success-icon">🎉</div>
                <h2 style="font-size: 2.8rem; margin-bottom: 1.5rem; font-weight: 800;">
                    <?= $success ?>
                </h2>
                <p style="font-size: 1.2rem; margin-bottom: 3rem; opacity: 0.95;">
                    Your application is stored in <strong>jobportal.jobapplications</strong> table<br>
                    Check your dashboard stats: Total +1, Pending +1
                </p>
                <a href="applicant_dashboard.php" class="nav-btn btn-submit" style="width: 350px; display: inline-block;">
                    → View Dashboard & Apply More
                </a>
            </div>
        <?php else: ?>

        <?php if ($error): ?>
            <div class="error-msg"><?= $error ?></div>
        <?php endif; ?>

        <!-- PROGRESS BAR -->
        <div class="progress-bar">
            <div class="progress-step <?= $current_step >= 1 ? ($current_step > 1 ? 'completed' : 'active') : '' ?>">
                Step 1<br><strong>Basic Info</strong>
            </div>
            <div class="progress-step <?= $current_step >= 2 ? ($current_step > 2 ? 'completed' : 'active') : '' ?>">
                Step 2<br><strong>Academic</strong>
            </div>
            <div class="progress-step <?= $current_step >= 3 ? 'active' : '' ?>">
                Step 3<br><strong>Experience</strong>
            </div>
        </div>

        <!-- Replace form tag in apply.php -->
<!-- In apply.php - SIMPLIFIED form action -->
<form method="POST" action="submit.php" enctype="multipart/form-data" id="applicationForm">


            
            <!-- STEP 1: BASIC INFO (MANDATORY) -->
            <div class="form-section <?= $current_step === 1 ? 'active' : '' ?>" id="step1">
                <div class="form-group">
                    <label class="form-label">Full Name <span style="color: #fee;">*</span></label>
                    <input type="text" name="full_name" class="form-control" required 
                           value="<?= htmlspecialchars($form_data['full_name'] ?? '') ?>">
                    <?php if (isset($errors['full_name'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['full_name'] ?></div><?php endif; ?>
                </div>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Email <span style="color: #fee;">*</span></label>
                        <input type="email" name="email" class="form-control" required 
                               value="<?= htmlspecialchars($form_data['email'] ?? '') ?>">
                        <?php if (isset($errors['email'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['email'] ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label">Mobile <span style="color: #fee;">*</span></label>
                        <input type="tel" name="mobile" class="form-control" required 
                               value="<?= htmlspecialchars($form_data['mobile'] ?? '') ?>" pattern="\d{10}">
                        <?php if (isset($errors['mobile'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['mobile'] ?></div><?php endif; ?>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Date of Birth <span style="color: #fee;">*</span></label>
                        <input type="date" name="dob" class="form-control" required 
                               value="<?= $form_data['dob'] ?? '' ?>">
                    </div>
                    <div>
                        <label class="form-label">Gender <span style="color: #fee;">*</span></label>
                        <select name="gender" class="form-control" required>
                            <option value="">Select Gender</option>
                            <option <?= ($form_data['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option <?= ($form_data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option <?= ($form_data['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Address <span style="color: #fee;">*</span></label>
                    <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($form_data['address'] ?? '') ?></textarea>
                </div>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Nationality <span style="color: #fee;">*</span></label>
                        <select name="nationality" class="form-control" required>
                            <option value="">Select Nationality</option>
                            <option <?= ($form_data['nationality'] ?? '') === 'Indian' ? 'selected' : '' ?>>Indian</option>
                            <option>Sri Lankan</option>
                            <option>Bangladeshi</option>
                            <option>Pakistani</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Willing to Relocate?</label>
                        <div class="radio-group">
                            <label class="radio-item">
                                <input type="radio" name="willing_relocate" value="Yes" <?= ($form_data['willing_relocate'] ?? '') === 'Yes' ? 'checked' : '' ?>>
                                Yes
                            </label>
                            <label class="radio-item">
                                <input type="radio" name="willing_relocate" value="No" <?= ($form_data['willing_relocate'] ?? '') === 'No' ? 'checked' : '' ?>>
                                No
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 2: ACADEMIC (4 MANDATORY + SKILLS REQUIRED + CERT OPTIONAL) -->
            <div class="form-section <?= $current_step === 2 ? 'active' : '' ?>" id="step2">
                <h3 style="color: white; font-size: 2rem; margin-bottom: 2.5rem; text-align: center; font-weight: 700;">
                    🎓 Academic Qualifications
                </h3>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Highest Qualification <span style="color: #fee;">*</span></label>
                        <select name="highest_qualification" class="form-control" required>
                            <option value="">Select Qualification</option>
                            <option <?= ($form_data['highest_qualification'] ?? '') === 'B.E/B.Tech' ? 'selected' : '' ?>>B.E/B.Tech</option>
                            <option <?= ($form_data['highest_qualification'] ?? '') === 'M.E/M.Tech' ? 'selected' : '' ?>>M.E/M.Tech</option>
                            <option>B.Sc</option>
                            <option>M.Sc</option>
                            <option>B.Com</option>
                            <option>M.Com</option>
                            <option>Diploma</option>
                            <option>12th/10th</option>
                        </select>
                                                <?php if (isset($errors['highest_qualification'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['highest_qualification'] ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label">Institution/University <span style="color: #fee;">*</span></label>
                        <input type="text" name="institution" class="form-control" required 
                               value="<?= htmlspecialchars($form_data['institution'] ?? '') ?>">
                        <?php if (isset($errors['institution'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['institution'] ?></div><?php endif; ?>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Graduation Year <span style="color: #fee;">*</span></label>
                        <input type="number" name="graduation_year" class="form-control" required 
                               value="<?= htmlspecialchars($form_data['graduation_year'] ?? '') ?>" 
                               min="1970" max="<?= date('Y') ?>">
                        <?php if (isset($errors['graduation_year'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['graduation_year'] ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label">CGPA (out of 10) <span style="color: #fee;">*</span></label>
                        <input type="number" name="cgpa" class="form-control" required step="0.01" 
                               value="<?= htmlspecialchars($form_data['cgpa'] ?? '') ?>" min="0" max="10">
                        <?php if (isset($errors['cgpa'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['cgpa'] ?></div><?php endif; ?>
                    </div>
                </div>

                <!-- TECHNICAL SKILLS CHECKLIST - MANDATORY -->
                <div class="form-group">
                    <label class="form-label">Technical Skills <span style="color: #fee;">* (Select at least 1)</span></label>
                    <div class="skills-grid">
                        <?php 
                        $skills = ['JavaScript', 'React', 'Node.js', 'PHP', 'Python', 'Java', 'SQL', 'MongoDB'];
                        foreach ($skills as $skill): 
                            $checked = isset($form_data['technical_skills']) && in_array($skill, $form_data['technical_skills']);
                        ?>
                        <label class="skill-checkbox">
                            <input type="checkbox" name="technical_skills[]" value="<?= $skill ?>" <?= $checked ? 'checked' : '' ?>>
                            <span class="skill-label"><?= $skill ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['technical_skills'])): ?><div style="color: #fee; margin-top: 1rem;"><?= $errors['technical_skills'] ?></div><?php endif; ?>
                </div>

                <!-- CERTIFICATIONS - OPTIONAL -->
                <div class="form-group">
                    <label class="form-label">Certifications (Optional)</label>
                    <textarea name="certifications" class="form-control" rows="3" 
                              placeholder="AWS Certified, Google Analytics, HackerRank, etc..."><?= htmlspecialchars($form_data['certifications'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- STEP 3: PROFESSIONAL EXPERIENCE (MANDATORY FIELDS + RESUME REQUIRED) -->
            <div class="form-section <?= $current_step === 3 ? 'active' : '' ?>" id="step3">
                <h3 style="color: white; font-size: 2rem; margin-bottom: 2.5rem; text-align: center; font-weight: 700;">
                    💼 Professional Experience
                </h3>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Total Experience <span style="color: #fee;">*</span></label>
                        <select name="total_experience" class="form-control" required>
                            <option value="">Select Experience</option>
                            <option <?= ($form_data['total_experience'] ?? '') === 'Fresher (0 years)' ? 'selected' : '' ?>>Fresher (0 years)</option>
                            <option <?= ($form_data['total_experience'] ?? '') === '1 Year' ? 'selected' : '' ?>>1 Year</option>
                            <option <?= ($form_data['total_experience'] ?? '') === '2 Years' ? 'selected' : '' ?>>2 Years</option>
                            <option <?= ($form_data['total_experience'] ?? '') === '3-5 Years' ? 'selected' : '' ?>>3-5 Years</option>
                            <option <?= ($form_data['total_experience'] ?? '') === '5+ Years' ? 'selected' : '' ?>>5+ Years</option>
                        </select>
                        <?php if (isset($errors['total_experience'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['total_experience'] ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label">Current Employment Status <span style="color: #fee;">*</span></label>
                        <select name="employment_status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option <?= ($form_data['employment_status'] ?? '') === 'Currently Employed' ? 'selected' : '' ?>>Currently Employed</option>
                            <option <?= ($form_data['employment_status'] ?? '') === 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
                            <option <?= ($form_data['employment_status'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
                        </select>
                        <?php if (isset($errors['employment_status'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['employment_status'] ?></div><?php endif; ?>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div>
                        <label class="form-label">Previous Organization (Optional)</label>
                        <input type="text" name="previous_org" class="form-control" 
                               value="<?= htmlspecialchars($form_data['previous_org'] ?? '') ?>"
                               placeholder="TCS, Infosys, Freelance, etc...">
                    </div>
                    <div>
                        <label class="form-label">Previous Job Title (Optional)</label>
                        <input type="text" name="job_title" class="form-control" 
                               value="<?= htmlspecialchars($form_data['job_title'] ?? '') ?>"
                               placeholder="Software Developer, Intern, etc...">
                    </div>
                </div>

                <!-- RESUME UPLOAD - MANDATORY -->
                <div class="form-group">
                    <label class="form-label">Resume/CV Upload <span style="color: #fee;">* (PDF, DOC, DOCX - Max 5MB)</span></label>
                    <input type="file" name="resume" class="form-control" required 
                           accept=".pdf,.doc,.docx" style="padding: 1.2rem;">
                    <?php if (isset($errors['resume'])): ?><div style="color: #fee; margin-top: 0.5rem;"><?= $errors['resume'] ?></div><?php endif; ?>
                    <small style="color: rgba(255,255,255,0.7);">Your resume is mandatory for application processing</small>
                </div>

                <!-- SKILLS SUMMARY -->
                <div class="form-group">
                    <label class="form-label">Skills Summary (Optional)</label>
                    <textarea name="skills_summary" class="form-control" rows="4" 
                              placeholder="Highlight your key strengths and achievements..."><?= htmlspecialchars($form_data['skills_summary'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- HIDDEN SUBMIT BUTTON FOR FINAL STEP -->
            <input type="hidden" name="submit_application" value="1">

            <!-- NAVIGATION BUTTONS -->
            <div class="nav-buttons">
                <button type="button" class="nav-btn btn-prev" id="prevBtn" onclick="changeStep(-1)" 
                        style="display: <?= $current_step === 1 ? 'none' : 'flex' ?>;">
                    ← Previous Step
                </button>
                <button type="button" class="nav-btn <?= $current_step === 3 ? 'btn-submit' : 'btn-next' ?>" 
                        id="nextBtn" onclick="changeStep(1)">
                    <?= $current_step === 3 ? '🚀 Submit Application' : 'Next Step →' ?>
                </button>
            </div>
        </form>

        <?php endif; ?>
    </div>

    <script>
        let currentStep = <?= $current_step ?>;

        function showStep(n) {
            // Hide all steps
            document.querySelectorAll('.form-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show current step
            document.getElementById('step' + n).classList.add('active');
            
            // Update progress bar
            document.querySelectorAll('.progress-step').forEach((step, index) => {
                step.classList.remove('active', 'completed');
                if (index + 1 < n) step.classList.add('completed');
                if (index + 1 === n) step.classList.add('active');
            });
            
            // Update navigation buttons
            document.getElementById('prevBtn').style.display = n === 1 ? 'none' : 'flex';
            const nextBtn = document.getElementById('nextBtn');
            if (n === 3) {
                nextBtn.textContent = '🚀 Submit Application';
                nextBtn.className = 'nav-btn btn-submit';
            } else {
                nextBtn.textContent = 'Next Step →';
                nextBtn.className = 'nav-btn btn-next';
            }
        }

        function changeStep(n) {
            const nextStepNum = currentStep + n;
            
            // Validate current step before moving forward
            if (n === 1 && !validateCurrentStep()) {
                return false;
            }
            
            if (nextStepNum >= 1 && nextStepNum <= 3) {
                currentStep = nextStepNum;
                showStep(currentStep);
                
                // Save form data to session
                document.getElementById('applicationForm').dispatchEvent(
                    new Event('submit', {cancelable: true, bubbles: true})
                );
            }
            
            // Final submission
            if (nextStepNum === 4) {
                if (validateAllSteps()) {
                    document.getElementById('applicationForm').submit();
                }
            }
        }

        function validateCurrentStep() {
            let isValid = true;
            const currentFields = document.querySelectorAll('#step' + currentStep + ' .form-control[required]');
            
            currentFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });
            
            // Special validation for skills (Step 2)
            if (currentStep === 2) {
                const skills = document.querySelectorAll('#step2 input[name="technical_skills[]"]:checked');
                if (skills.length === 0) {
                    isValid = false;
                    document.querySelector('.skills-grid').style.border = '2px solid rgba(239,68,68,0.8)';
                } else {
                    document.querySelector('.skills-grid').style.border = 'none';
                }
            }
            
            // Special validation for resume (Step 3)
            if (currentStep === 3) {
                const resumeFile = document.querySelector('input[name="resume"]').files[0];
                if (!resumeFile) {
                    document.querySelector('input[name="resume"]').classList.add('error');
                    isValid = false;
                }
            }
            
            if (!isValid) {
                alert('Please fill all required fields (' + getStepName(currentStep) + ') before proceeding');
            }
            
            return isValid;
        }

        function validateAllSteps() {
            let allValid = validateCurrentStep();
            
            // Check resume file specifically for final submission
            const resumeInput = document.querySelector('input[name="resume"]');
            if (resumeInput.files.length === 0) {
                alert('Resume upload is mandatory for submission');
                return false;
            }
            
            return allValid;
        }

        function getStepName(step) {
            const names = ['', 'Basic Info', 'Academic Qualifications', 'Professional Experience'];
            return names[step];
        }

        // Real-time validation
        document.querySelectorAll('.form-control').forEach(field => {
            field.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('error');
                }
            });
            field.addEventListener('input', function() {
                this.classList.remove('error');
            });
        });

        // Skills checkbox styling
        document.querySelectorAll('.skill-checkbox input').forEach(cb => {
            cb.addEventListener('change', function() {
                this.parentElement.classList.toggle('checked', this.checked);
            });
        });

        // Initialize
        showStep(currentStep);
        
        // Load saved checkbox states
        document.querySelectorAll('.skill-checkbox input').forEach(cb => {
            if (cb.checked) {
                cb.parentElement.classList.add('checked');
            }
        });
    </script>
</body>
</html>


                        
