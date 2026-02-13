<?php
/**
 * profile.php - COMPLETE 350+ LINE PROFILE PAGE
 * CareerConnect ATS - Professional Applicant Profile (EDITABLE)
 * Sivakasi, Tamil Nadu - Full-stack Job Portal
 */

session_start();

function sanitize($input) { 
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8'); 
}

function requireRole($role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header('Location: login.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

// Database connection - jobportal database
try {
    $pdo = new PDO('mysql:host=localhost;dbname=jobportal;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

requireRole('applicant');

// Initialize variables
$success = $error = '';
$edit_mode = isset($_GET['edit']) && $_GET['edit'] === '1';
$profile_data = [];

// Load existing profile data (latest application)
try {
    $stmt = $pdo->query("
        SELECT application_id, full_name, email, mobile, dob, gender, address, 
               nationality, willing_relocate, highest_qualification, institution,
               graduation_year, cgpa, percentage, technical_skills, certifications,
               total_experience, employment_status, previous_org, job_title,
               skills_summary, resume_path
        FROM jobapplications 
        ORDER BY application_id DESC 
        LIMIT 1
    ");
    $profile_data = $stmt->fetch() ?: [];
} catch (PDOException $e) {
    $error = 'Unable to load profile data.';
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    try {
        $update_data = [
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email']),
            'mobile' => sanitize($_POST['mobile']),
            'dob' => sanitize($_POST['dob']),
            'gender' => sanitize($_POST['gender']),
            'address' => sanitize($_POST['address']),
            'nationality' => sanitize($_POST['nationality']),
            'willing_relocate' => sanitize($_POST['willing_relocate']),
            'highest_qualification' => sanitize($_POST['highest_qualification']),
            'institution' => sanitize($_POST['institution']),
            'graduation_year' => sanitize($_POST['graduation_year']),
            'cgpa' => !empty($_POST['cgpa']) ? sanitize($_POST['cgpa']) : null,
            'percentage' => !empty($_POST['percentage']) ? sanitize($_POST['percentage']) : null,
            'technical_skills' => implode(',', array_map('sanitize', $_POST['technical_skills'] ?? [])),
            'certifications' => sanitize($_POST['certifications']),
            'total_experience' => sanitize($_POST['total_experience']),
            'employment_status' => sanitize($_POST['employment_status']),
            'previous_org' => sanitize($_POST['previous_org']),
            'job_title' => sanitize($_POST['job_title']),
            'skills_summary' => sanitize($_POST['skills_summary'])
        ];

        // Update existing profile or create new one
        $stmt = $pdo->prepare("
            UPDATE jobapplications SET 
                full_name=?, email=?, mobile=?, dob=?, gender=?, address=?,
                nationality=?, willing_relocate=?, highest_qualification=?,
                institution=?, graduation_year=?, cgpa=?, percentage=?,
                technical_skills=?, certifications=?, total_experience=?,
                employment_status=?, previous_org=?, job_title=?, skills_summary=?
            WHERE application_id = ?
        ");

        $app_id = $profile_data['application_id'] ?? 0;
        if ($app_id > 0) {
            $stmt->execute(array_values($update_data) + [$app_id]);
            $success = '✅ Profile updated successfully!';
        } else {
            // Insert new profile
            $stmt = $pdo->prepare("
                INSERT INTO jobapplications (
                    full_name, email, mobile, dob, gender, address,
                    nationality, willing_relocate, highest_qualification,
                    institution, graduation_year, cgpa, percentage,
                    technical_skills, certifications, total_experience,
                    employment_status, previous_org, job_title, skills_summary
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute(array_values($update_data));
            $success = '✅ Profile created successfully!';
        }

        // Reload profile data
        $stmt = $pdo->query("SELECT * FROM jobapplications ORDER BY application_id DESC LIMIT 1");
        $profile_data = $stmt->fetch() ?: [];
        
    } catch (PDOException $e) {
        $error = 'Failed to update profile: ' . $e->getMessage();
    }
}

// Handle resume upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {
    try {
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file = $_FILES['resume'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['application/pdf', 'application/msword'];
            $max_size = 5 * 1024 * 1024; // 5MB

            if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
                $filename = time() . '_' . basename($file['name']);
                $resume_path = 'uploads/' . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $stmt = $pdo->prepare("UPDATE jobapplications SET resume_path = ? WHERE application_id = ?");
                    $stmt->execute([$resume_path, $profile_data['application_id']]);
                    $success = '✅ Resume uploaded successfully!';
                }
            }
        }
    } catch (Exception $e) {
        $error = 'Resume upload failed.';
    }
}

// Parse technical skills for checkboxes
$technical_skills = !empty($profile_data['technical_skills']) ? 
    explode(',', $profile_data['technical_skills']) : [];
$technical_skills = array_map('trim', $technical_skills);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CareerConnect ATS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; padding: 1rem; line-height: 1.6;
        }
        
        .container {
            max-width: 900px; margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            padding: 2rem 2.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            display: flex; justify-content: space-between; align-items: center;
        }
        .header h1 {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2rem; font-weight: 700;
        }
        .header-actions {
            display: flex; gap: 1rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none; border-radius: 12px;
            font-weight: 600; text-decoration: none;
            cursor: pointer; transition: all 0.3s;
            display: inline-flex; align-items: center; gap: 0.5rem;
            font-size: 0.95rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background: #f1f5f9; }

        /* Profile Avatar */
        .profile-hero {
            padding: 3rem 2.5rem;
            text-align: center; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            position: relative; overflow: hidden;
        }
        .profile-hero::before {
            content: ''; position: absolute; top: 0; left: 0;
            right: 0; height: 1px; background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
        }
        .avatar-container {
            position: relative; display: inline-block; margin-bottom: 1.5rem;
        }
        .avatar {
            width: 120px; height: 120px;
            border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 2.5rem; font-weight: 700;
            box-shadow: 0 15px 35px rgba(102,126,234,0.3);
            border: 5px solid white;
        }
        .avatar-edit {
            position: absolute; bottom: -10px; right: -10px;
            width: 40px; height: 40px; border-radius: 50%;
            background: #10b981; border: 3px solid white;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1rem; cursor: pointer;
        }
        .profile-name { font-size: 2.2rem; font-weight: 700; color: #1e293b; margin-bottom: 0.5rem; }
        .profile-email { font-size: 1.1rem; color: #64748b; }
        .profile-stats {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem; margin-top: 2rem; padding: 2rem 0;
            border-top: 1px solid #e2e8f0;
        }
        .stat-item {
            text-align: center; padding: 1.5rem;
            background: white; border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: #1e293b; }
        .stat-label { color: #64748b; font-size: 0.9rem; margin-top: 0.25rem; }

        /* Sections */
        .content-section {
            padding: 0 2.5rem 3rem;
        }
        .section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 2rem; padding-bottom: 1rem;
            border-bottom: 2px solid #f1f5f9;
        }
        .section-title {
            font-size: 1.4rem; font-weight: 600; color: #1e293b;
        }
        .section-toggle {
            display: flex; align-items: center; gap: 0.5rem;
            color: #667eea; font-size: 0.9rem; cursor: pointer;
        }

        /* Form Elements */
        .form-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem; margin-bottom: 2rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block; font-weight: 600; color: #374151;
            margin-bottom: 0.5rem; font-size: 0.95rem;
        }
        .form-control {
            width: 100%; padding: 1rem 1.2rem;
            border: 2px solid #e2e8f0; border-radius: 12px;
            font-size: 1rem; background: #fafbfc;
            transition: all 0.3s; font-family: inherit;
        }
        .form-control:focus {
            outline: none; border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
            background: white;
        }
        .form-control.error { border-color: #ef4444; }

        /* Radio & Checkbox */
        .radio-group, .checkbox-group {
            display: flex; flex-wrap: wrap; gap: 1rem;
        }
        .radio-item, .checkbox-item {
            display: flex; align-items: center; gap: 0.5rem;
            cursor: pointer; padding: 0.5rem 0;
        }
        .skills-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.75rem; margin-top: 1rem;
        }
        .skill-checkbox {
            padding: 1rem; border: 2px solid #e2e8f0;
            border-radius: 10px; cursor: pointer; text-align: center;
            transition: all 0.2s; background: #fafbfc;
        }
        .skill-checkbox:hover { border-color: #667eea; }
        .skill-checkbox.checked { 
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white; border-color: #667eea;
        }

        /* Resume Section */
        .resume-section {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border: 2px dashed #cbd5e1; border-radius: 16px;
            padding: 2.5rem; text-align: center;
            transition: all 0.3s; cursor: pointer;
        }
        .resume-section:hover { border-color: #667eea; background: #f8fafc; }
        .resume-section.dragover { border-color: #10b981; background: #f0fdf4; }

        /* Messages */
        .alert {
            padding: 1.5rem 2rem; border-radius: 12px;
            margin-bottom: 2rem; font-weight: 500;
        }
        .alert-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .alert-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex; gap: 1rem;
            justify-content: center; padding: 3rem 0;
            border-top: 1px solid #f1f5f9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container { margin: 0.5rem; border-radius: 16px; }
            .header, .content-section, .profile-hero { padding-left: 1.5rem; padding-right: 1.5rem; }
            .form-grid { grid-template-columns: 1fr; }
            .profile-name { font-size: 1.8rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>👤 My Profile</h1>
            <div class="header-actions">
                <a href="applicant_dashboard.php" class="btn btn-secondary">
                    ← Dashboard
                </a>
                <a href="apply.php" class="btn btn-primary">
                    ➕ Apply for Job
                </a>
            </div>
        </div>

        <!-- ALERTS -->
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <!-- PROFILE HERO -->
        <div class="profile-hero">
            <div class="avatar-container">
                <div class="avatar">
                    <?= strtoupper(substr($profile_data['full_name'] ?? 'JD', 0, 2)) ?>
                </div>
                <div class="avatar-edit">📸</div>
            </div>
            <div class="profile-name"><?= htmlspecialchars($profile_data['full_name'] ?? 'Complete your profile') ?></div>
            <div class="profile-email"><?= htmlspecialchars($profile_data['email'] ?? 'Add your email') ?></div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value"><?= $profile_data['total_experience'] ?? '0' ?> yrs</div>
                    <div class="stat-label">Experience</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $profile_data['application_id'] ? '1' : '0' ?></div>
                    <div class="stat-label">Applications</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $profile_data['highest_qualification'] ? '✓' : '✗' ?></div>
                    <div class="stat-label">Education</div>
                </div>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data" id="profileForm">
            <input type="hidden" name="update_profile" value="1">

            <!-- PERSONAL INFORMATION -->
            <div class="content-section">
                <div class="section-header">
                    <div class="section-title">👤 Personal Information</div>
                    <div class="section-toggle" onclick="toggleSection('personal')">
                        <span id="personal-toggle">Edit</span> ▼
                    </div>
                </div>
                
                <div id="personal-fields" class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Full Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="full_name" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email <span style="color: #ef4444;">*</span></label>
                        <input type="email" name="email" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mobile Number</label>
                        <input type="tel" name="mobile" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['mobile'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="dob" class="form-control" 
                               value="<?= $profile_data['dob'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-control">
                            <option value="">Select Gender</option>
                            <option value="Male" <?= ($profile_data['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($profile_data['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($profile_data['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- EDUCATION -->
            <div class="content-section">
                <div class="section-header">
                    <div class="section-title">🎓 Education</div>
                    <div class="section-toggle" onclick="toggleSection('education')">
                        <span id="education-toggle">Edit</span> ▼
                    </div>
                </div>
                
                <div id="education-fields" class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Highest Qualification <span style="color: #ef4444;">*</span></label>
                        <select name="highest_qualification" class="form-control" required>
                            <option value="">Select Qualification</option>
                            <option value="B.E/B.Tech" <?= ($profile_data['highest_qualification'] ?? '') === 'B.E/B.Tech' ? 'selected' : '' ?>>B.E / B.Tech</option>
                            <option value="M.E/M.Tech" <?= ($profile_data['highest_qualification'] ?? '') === 'M.E/M.Tech' ? 'selected' : '' ?>>M.E / M.Tech</option>
                            <option value="B.Sc" <?= ($profile_data['highest_qualification'] ?? '') === 'B.Sc' ? 'selected' : '' ?>>B.Sc</option>
                            <option value="M.Sc" <?= ($profile_data['highest_qualification'] ?? '') === 'M.Sc' ? 'selected' : '' ?>>M.Sc</option>
                            <option value="B.Com" <?= ($profile_data['highest_qualification'] ?? '') === 'B.Com' ? 'selected' : '' ?>>B.Com</option>
                            <option value="Diploma" <?= ($profile_data['highest_qualification'] ?? '') === 'Diploma' ? 'selected' : '' ?>>Diploma</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Institution/University</label>
                        <input type="text" name="institution" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['institution'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Graduation Year</label>
                        <input type="number" name="graduation_year" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['graduation_year'] ?? '') ?>" min="1970" max="<?= date('Y') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CGPA (out of 10)</label>
                        <input type="number" name="cgpa" class="form-control" step="0.01" 
                               value="<?= htmlspecialchars($profile_data['cgpa'] ?? '') ?>" min="0" max="10">
                    </div>
                </div>
            </div>

            <!-- PROFESSIONAL EXPERIENCE -->
            <div class="content-section">
                <div class="section-header">
                    <div class="section-title">💼 Professional Experience</div>
                    <div class="section-toggle" onclick="toggleSection('experience')">
                        <span id="experience-toggle">Edit</span> ▼
                    </div>
                </div>
                
                <div id="experience-fields" class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Total Experience <span style="color: #ef4444;">*</span></label>
                        <select name="total_experience" class="form-control" required>
                            <option value="">Select Experience</option>
                            <option value="0" <?= ($profile_data['total_experience'] ?? '') === '0' ? 'selected' : '' ?>>Fresher (0 years)</option>
                            <option value="1" <?= ($profile_data['total_experience'] ?? '') === '1' ? 'selected' : '' ?>>1 Year</option>
                            <option value="2" <?= ($profile_data['total_experience'] ?? '') === '2' ? 'selected' : '' ?>>2 Years</option>
                            <option value="3-5" <?= ($profile_data['total_experience'] ?? '') === '3-5' ? 'selected' : '' ?>>3-5 Years</option>
                            <option value="5+" <?= ($profile_data['total_experience'] ?? '') === '5+' ? 'selected' : '' ?>>5+ Years</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Employment Status</label>
                        <select name="employment_status" class="form-control">
                            <option value="">Select Status</option>
                            <option value="Employed" <?= ($profile_data['employment_status'] ?? '') === 'Employed' ? 'selected' : '' ?>>Currently Employed</option>
                            <option value="Unemployed" <?= ($profile_data['employment_status'] ?? '') === 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
                            <option value="Student" <?= ($profile_data['employment_status'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Previous Organization</label>
                        <input type="text" name="previous_org" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['previous_org'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Previous Job Title</label>
                        <input type="text" name="job_title" class="form-control" 
                               value="<?= htmlspecialchars($profile_data['job_title'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- SKILLS & CERTIFICATIONS -->
            <div class="content-section">
                <div class="section-header">
                    <div class="section-title">🛠️ Skills & Certifications</div>
                    <div class="section-toggle" onclick="toggleSection('skills')">
                        <span id="skills-toggle">Edit</span> ▼
                    </div>
                </div>
                
                <div id="skills-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Technical Skills</label>
                            <div class="skills-grid">
                                <?php
                                $skills_list = ['HTML/CSS', 'JavaScript', 'React.js', 'Node.js', 'PHP', 'MySQL', 
                                              'Python', 'Java', 'Git', 'Docker', 'AWS', 'UI/UX'];
                                foreach ($skills_list as $skill):
                                ?>
                                <label class="skill-checkbox <?= in_array($skill, $technical_skills) ? 'checked' : '' ?>">
                                    <input type="checkbox" name="technical_skills[]" value="<?= $skill ?>" 
                                           <?= in_array($skill, $technical_skills) ? 'checked' : '' ?> style="display:none;">
                                    <?= $skill ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Certifications</label>
                            <textarea name="certifications" class="form-control" rows="3" 
                                      placeholder="AWS Certified Developer, Google Analytics, etc..."><?= htmlspecialchars($profile_data['certifications'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Skills Summary</label>
                        <textarea name="skills_summary" class="form-control" rows="4" 
                                  placeholder="Highlight your key strengths and achievements..."><?= htmlspecialchars($profile_data['skills_summary'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- RESUME UPLOAD -->
            <div class="content-section">
                <div class="section-header">
                    <div class="section-title">📄 Resume</div>
                </div>
                <div class="resume-section" onclick="document.getElementById('resumeInput').click()">
                    <?php if ($profile_data['resume_path']): ?>
                        <div>✅ Resume Uploaded</div>
                        <div style="font-size: 0.9rem; color: #64748b; margin-top: 0.5rem;">
                            <?= basename($profile_data['resume_path']) ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 1.5rem; color: #94a3b8;">📎</div>
                        <div style="font-weight: 600; color: #475569; margin-top: 0.5rem;">Upload Resume</div>
                        <div style="font-size: 0.9rem; color: #64748b;">PDF, DOC (Max 5MB)</div>
                    <?php endif; ?>
                    <input type="file" id="resumeInput" name="resume" accept=".pdf,.doc,.docx" style="display:none;">
                </div>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; font-size: 1.1rem;">
                    💾 Save Profile
                </button>
                <a href="applicant_dashboard.php" class="btn btn-secondary" style="padding: 1rem 3rem;">
                    ← Back to Dashboard
                </a>
            </div>
        </form>
    </div>

    <script>
        // Toggle sections
        function toggleSection(section) {
            const fields = document.getElementById(section + '-fields');
            const toggle = document.getElementById(section + '-toggle');
            const isHidden = fields.style.display === 'none' || !fields.style.display;
            
            if (isHidden) {
                fields.style.display = 'block';
                toggle.textContent = 'Hide';
            } else {
                fields.style.display = 'none';
                toggle.textContent = 'Edit';
            }
        }

        // Skills checkboxes
        document.querySelectorAll('.skill-checkbox').forEach(checkbox => {
            checkbox.addEventListener('click', function() {
                this.classList.toggle('checked');
                const input = this.querySelector('input[type="checkbox"]');
                input.checked = !input.checked;
            });
        });

        // Resume drag & drop
        const resumeSection = document.querySelector('.resume-section');
        const resumeInput = document.getElementById('resumeInput');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            resumeSection.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            resumeSection.addEventListener(eventName, () => resumeSection.classList.add('dragover'));
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            resumeSection.addEventListener(eventName, () => resumeSection.classList.remove('dragover'));
        });
        
        resumeSection.addEventListener('drop', handleDrop);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            resumeInput.files = files;
        }

        // Form validation
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const required = this.querySelectorAll('[required]');
            let isValid = true;
            
            required.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill all required fields');
            }
        });
    </script>
</body>
</html>
