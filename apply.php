<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

if ($driver === 'mysql') {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS candidate_profiles (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            session_key CHAR(64) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(254) NOT NULL,
            phone VARCHAR(40) NULL,
            whatsapp_number VARCHAR(40) NULL,
            education_status VARCHAR(30) NULL,
            education_subject VARCHAR(150) NULL,
            advanced_courses TEXT NULL,
            skills TEXT NOT NULL,
            experience_years DECIMAL(4,1) NOT NULL DEFAULT 0,
            resume_path VARCHAR(255) NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS job_applications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            profile_id BIGINT UNSIGNED NOT NULL,
            job_id BIGINT UNSIGNED NOT NULL,
            job_title VARCHAR(255) NOT NULL,
            company_name VARCHAR(255) NOT NULL,
            location VARCHAR(255) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'Applied',
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_profile_job (profile_id, job_id)
        )
    ");
    $profileColumns = $pdo->query('SHOW COLUMNS FROM candidate_profiles')->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('whatsapp_number', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN whatsapp_number VARCHAR(40) NULL');
    }
    if (!in_array('education_status', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN education_status VARCHAR(30) NULL');
    }
    if (!in_array('education_subject', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN education_subject VARCHAR(150) NULL');
    }
    if (!in_array('advanced_courses', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN advanced_courses TEXT NULL');
    }
    $jobColumns = $pdo->query('SHOW COLUMNS FROM jobs')->fetchAll(PDO::FETCH_COLUMN, 0);
} elseif ($driver === 'sqlite') {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS candidate_profiles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_key TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            phone TEXT NULL,
            whatsapp_number TEXT NULL,
            education_status TEXT NULL,
            education_subject TEXT NULL,
            advanced_courses TEXT NULL,
            skills TEXT NOT NULL,
            experience_years REAL NOT NULL DEFAULT 0,
            resume_path TEXT NULL,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS job_applications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            profile_id INTEGER NOT NULL,
            job_id INTEGER NOT NULL,
            job_title TEXT NOT NULL,
            company_name TEXT NOT NULL,
            location TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'Applied',
            applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (profile_id, job_id)
        );
    ");
    $profileColumns = $pdo->query('PRAGMA table_info(candidate_profiles)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('whatsapp_number', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN whatsapp_number TEXT NULL');
    }
    if (!in_array('education_status', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN education_status TEXT NULL');
    }
    if (!in_array('education_subject', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN education_subject TEXT NULL');
    }
    if (!in_array('advanced_courses', $profileColumns, true)) {
        $pdo->exec('ALTER TABLE candidate_profiles ADD COLUMN advanced_courses TEXT NULL');
    }
    $jobColumns = $pdo->query('PRAGMA table_info(jobs)')->fetchAll(PDO::FETCH_COLUMN, 1);
} else {
    throw new RuntimeException('The configured database driver is not supported on the Apply page.');
}

$jobColumnDefinitions = [
    'salary_min_lpa' => 'DECIMAL(8,2) NULL',
    'salary_max_lpa' => 'DECIMAL(8,2) NULL',
    'experience_min' => 'DECIMAL(4,1) NULL',
    'experience_max' => 'DECIMAL(4,1) NULL',
    'job_type' => 'VARCHAR(80) NULL',
    'work_mode' => 'VARCHAR(40) NULL',
    'employer_type' => 'VARCHAR(40) NULL',
    'skills' => 'TEXT NULL',
    'is_featured' => 'INTEGER NOT NULL DEFAULT 0',
];

foreach ($jobColumnDefinitions as $column => $definition) {
    if (!in_array($column, $jobColumns, true)) {
        $pdo->exec("ALTER TABLE jobs ADD COLUMN {$column} {$definition}");
    }
}

if (!isset($_SESSION['apply_guest_key']) || !is_string($_SESSION['apply_guest_key'])) {
    $_SESSION['apply_guest_key'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['apply_csrf']) || !is_string($_SESSION['apply_csrf'])) {
    $_SESSION['apply_csrf'] = bin2hex(random_bytes(32));
}

function applyEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function applyRedirect(string $anchor): void
{
    header('Location: apply.php#' . $anchor);
    exit;
}

function applyFlash(string $type, string $message, string $anchor = 'profile'): void
{
    $_SESSION['apply_flash'] = ['type' => $type, 'message' => $message, 'anchor' => $anchor];
}

function applyRequestString(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function applyFormatLpa(mixed $amount): string
{
    $formatted = number_format((float) $amount, 2, '.', '');
    return rtrim(rtrim($formatted, '0'), '.');
}

function applySalaryLabel(array $job): string
{
    $minimum = $job['salary_min_lpa'] ?? null;
    $maximum = $job['salary_max_lpa'] ?? null;

    if ($minimum === null && $maximum === null) {
        return 'Salary not disclosed';
    }
    if ($minimum !== null && $maximum !== null) {
        return '₹' . applyFormatLpa($minimum) . '–' . applyFormatLpa($maximum) . ' LPA';
    }
    if ($minimum !== null) {
        return 'From ₹' . applyFormatLpa($minimum) . ' LPA';
    }
    return 'Up to ₹' . applyFormatLpa($maximum) . ' LPA';
}

function applyRenderJobCard(array $job, string $extraClass = '', string $reason = ''): void
{
    ?>
    <article class="apply-job-card <?= applyEscape($extraClass) ?>">
        <div class="apply-job-card-top">
            <span class="apply-company-mark" aria-hidden="true"><?= applyEscape(strtoupper(substr((string) ($job['company_name'] ?? 'M'), 0, 1))) ?></span>
            <div class="apply-job-company">
                <p><?= applyEscape($job['company_name'] ?: 'Company') ?></p>
                <span><?= applyEscape($job['location'] ?: 'Location not specified') ?></span>
            </div>
            <?php if (!empty($job['is_featured'])): ?>
                <span class="apply-featured-tag">Featured</span>
            <?php endif; ?>
        </div>
        <h3><?= applyEscape($job['title']) ?></h3>
        <?php if ($reason !== ''): ?>
            <p class="apply-job-reason"><?= applyEscape($reason) ?></p>
        <?php endif; ?>
        <p class="apply-job-salary"><?= applyEscape(applySalaryLabel($job)) ?></p>
        <div class="apply-job-tags">
            <?php if (!empty($job['job_type'])): ?><span><?= applyEscape($job['job_type']) ?></span><?php endif; ?>
            <?php if (!empty($job['work_mode'])): ?><span><?= applyEscape($job['work_mode']) ?></span><?php endif; ?>
            <?php if ($job['experience_min'] !== null || $job['experience_max'] !== null): ?>
                <span>
                    <?php if ($job['experience_min'] !== null && $job['experience_max'] !== null): ?>
                        <?= applyEscape($job['experience_min']) ?>–<?= applyEscape($job['experience_max']) ?> yrs experience
                    <?php elseif ($job['experience_min'] !== null): ?>
                        <?= applyEscape($job['experience_min']) ?>+ yrs experience
                    <?php else: ?>
                        Up to <?= applyEscape($job['experience_max']) ?> yrs experience
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
        <form method="post" action="apply.php#featured-jobs">
            <input type="hidden" name="csrf_token" value="<?= applyEscape($_SESSION['apply_csrf']) ?>">
            <input type="hidden" name="action" value="apply_job">
            <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
            <button class="apply-button" type="submit">Apply Now <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        </form>
    </article>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = applyRequestString($_POST, 'action');
    $flashAnchor = $action === 'save_profile' ? 'profile' : 'featured-jobs';

    try {
        $submittedToken = applyRequestString($_POST, 'csrf_token');
        if (!hash_equals($_SESSION['apply_csrf'], $submittedToken)) {
            throw new RuntimeException('Your form session expired. Refresh the page and try again.');
        }

        if ($action === 'save_profile') {
            $name = applyRequestString($_POST, 'name');
            $email = applyRequestString($_POST, 'email');
            $phone = applyRequestString($_POST, 'phone');
            $whatsappNumber = applyRequestString($_POST, 'whatsapp_number');
            $educationStatus = applyRequestString($_POST, 'education_status');
            $educationSubject = applyRequestString($_POST, 'education_subject');
            $advancedCourses = applyRequestString($_POST, 'advanced_courses');
            $skills = applyRequestString($_POST, 'skills');
            $experienceInput = applyRequestString($_POST, 'experience_years');

            if ($name === '' || strlen($name) > 150) {
                throw new RuntimeException('Enter your name using 150 characters or fewer.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                throw new RuntimeException('Enter a valid email address so employers can reach you.');
            }
            if (strlen($phone) > 40) {
                throw new RuntimeException('Keep your phone number to 40 characters or fewer.');
            }
            if (strlen($whatsappNumber) > 40) {
                throw new RuntimeException('Keep your WhatsApp number to 40 characters or fewer.');
            }
            if (!in_array($educationStatus, ['', 'not_graduated', 'in_progress', 'graduated'], true)) {
                throw new RuntimeException('Choose a valid education status.');
            }
            if (strlen($educationSubject) > 150) {
                throw new RuntimeException('Keep your subject or field of study to 150 characters or fewer.');
            }
            if (strlen($advancedCourses) > 2000) {
                throw new RuntimeException('Keep advanced courses to 2,000 characters or fewer.');
            }
            if ($skills === '' || strlen($skills) > 2000) {
                throw new RuntimeException('Add your skills using 2,000 characters or fewer.');
            }
            if ($experienceInput === '' || !is_numeric($experienceInput) || !is_finite((float) $experienceInput) || (float) $experienceInput < 0 || (float) $experienceInput > 60) {
                throw new RuntimeException('Enter experience from 0 to 60 years.');
            }

            $existingProfileStatement = $pdo->prepare('SELECT * FROM candidate_profiles WHERE session_key = ? LIMIT 1');
            $existingProfileStatement->execute([$_SESSION['apply_guest_key']]);
            $existingProfile = $existingProfileStatement->fetch();
            $resumePath = $existingProfile['resume_path'] ?? null;
            $uploadedResumePath = null;

            if (isset($_FILES['resume']) && is_array($_FILES['resume'])) {
                $upload = $_FILES['resume'];
                $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;

                if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                    throw new RuntimeException('The resume exceeds the server upload limit. Choose a smaller file.');
                }
                if ($uploadError !== UPLOAD_ERR_NO_FILE && $uploadError !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('The resume could not be uploaded. Choose the file again and retry.');
                }
                if ($uploadError === UPLOAD_ERR_OK) {
                    $temporaryPath = is_string($upload['tmp_name'] ?? null) ? $upload['tmp_name'] : '';
                    $originalName = is_string($upload['name'] ?? null) ? $upload['name'] : '';
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $fileSize = (int) ($upload['size'] ?? 0);
                    $allowedExtensions = ['pdf', 'doc', 'docx'];

                    if (!in_array($extension, $allowedExtensions, true)) {
                        throw new RuntimeException('Upload your resume as a PDF, DOC, or DOCX file.');
                    }
                    if ($fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
                        throw new RuntimeException('Keep your resume under 5 MB.');
                    }
                    if (!is_uploaded_file($temporaryPath)) {
                        throw new RuntimeException('The uploaded resume could not be verified. Choose the file again.');
                    }

                    $signature = file_get_contents($temporaryPath, false, null, 0, 8);
                    $signatureValid = false;
                    if ($extension === 'pdf') {
                        $signatureValid = is_string($signature) && strpos($signature, '%PDF-') === 0;
                    } elseif ($extension === 'doc') {
                        $signatureValid = is_string($signature) && bin2hex($signature) === 'd0cf11e0a1b11ae1';
                    } elseif ($extension === 'docx') {
                        $signatureValid = is_string($signature) && strpos($signature, "PK\x03\x04") === 0;
                    }
                    if (!$signatureValid) {
                        throw new RuntimeException('That file does not look like a valid PDF, DOC, or DOCX resume.');
                    }

                    if (class_exists('finfo')) {
                        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $fileInfo->file($temporaryPath);
                        $allowedMimeTypes = [
                            'pdf' => ['application/pdf'],
                            'doc' => ['application/msword', 'application/x-ole-storage', 'application/vnd.ms-office', 'application/octet-stream'],
                            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip'],
                        ];
                        if (!is_string($mimeType) || !in_array($mimeType, $allowedMimeTypes[$extension], true)) {
                            throw new RuntimeException('The resume file type could not be verified. Save it as PDF, DOC, or DOCX and try again.');
                        }
                    }

                    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'resumes';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
                        throw new RuntimeException('Resume storage is unavailable. Try again later.');
                    }
                    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                    if (!move_uploaded_file($temporaryPath, $uploadDirectory . DIRECTORY_SEPARATOR . $storedName)) {
                        throw new RuntimeException('The resume could not be saved. Try uploading it again.');
                    }
                    $uploadedResumePath = 'uploads/resumes/' . $storedName;
                    $resumePath = $uploadedResumePath;
                }
            }

            $profileValues = [
                ':session_key' => $_SESSION['apply_guest_key'],
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':whatsapp_number' => $whatsappNumber !== '' ? $whatsappNumber : null,
                ':education_status' => $educationStatus !== '' ? $educationStatus : null,
                ':education_subject' => $educationSubject !== '' ? $educationSubject : null,
                ':advanced_courses' => $advancedCourses !== '' ? $advancedCourses : null,
                ':skills' => $skills,
                ':experience_years' => (float) $experienceInput,
                ':resume_path' => $resumePath,
            ];

            if ($driver === 'sqlite') {
                $saveProfile = $pdo->prepare("
                    INSERT INTO candidate_profiles (session_key, name, email, phone, whatsapp_number, education_status, education_subject, advanced_courses, skills, experience_years, resume_path)
                    VALUES (:session_key, :name, :email, :phone, :whatsapp_number, :education_status, :education_subject, :advanced_courses, :skills, :experience_years, :resume_path)
                    ON CONFLICT(session_key) DO UPDATE SET
                        name = excluded.name,
                        email = excluded.email,
                        phone = excluded.phone,
                        whatsapp_number = excluded.whatsapp_number,
                        education_status = excluded.education_status,
                        education_subject = excluded.education_subject,
                        advanced_courses = excluded.advanced_courses,
                        skills = excluded.skills,
                        experience_years = excluded.experience_years,
                        resume_path = COALESCE(excluded.resume_path, candidate_profiles.resume_path),
                        updated_at = CURRENT_TIMESTAMP
                ");
            } else {
                $saveProfile = $pdo->prepare("
                    INSERT INTO candidate_profiles (session_key, name, email, phone, whatsapp_number, education_status, education_subject, advanced_courses, skills, experience_years, resume_path)
                    VALUES (:session_key, :name, :email, :phone, :whatsapp_number, :education_status, :education_subject, :advanced_courses, :skills, :experience_years, :resume_path)
                    ON DUPLICATE KEY UPDATE
                        name = VALUES(name),
                        email = VALUES(email),
                        phone = VALUES(phone),
                        whatsapp_number = VALUES(whatsapp_number),
                        education_status = VALUES(education_status),
                        education_subject = VALUES(education_subject),
                        advanced_courses = VALUES(advanced_courses),
                        skills = VALUES(skills),
                        experience_years = VALUES(experience_years),
                        resume_path = COALESCE(VALUES(resume_path), resume_path),
                        updated_at = CURRENT_TIMESTAMP
                ");
            }
            $saveProfile->execute($profileValues);

            $savedProfileStatement = $pdo->prepare('SELECT id FROM candidate_profiles WHERE session_key = ? LIMIT 1');
            $savedProfileStatement->execute([$_SESSION['apply_guest_key']]);
            $_SESSION['candidate_profile_id'] = (int) $savedProfileStatement->fetchColumn();
            applyFlash('success', $uploadedResumePath !== null ? 'Your profile and resume are saved for this browser session.' : 'Your profile is saved for this browser session.');
            applyRedirect('profile');
        }

        if ($action === 'apply_job') {
            $profileStatement = $pdo->prepare('SELECT id FROM candidate_profiles WHERE session_key = ? LIMIT 1');
            $profileStatement->execute([$_SESSION['apply_guest_key']]);
            $profileId = (int) $profileStatement->fetchColumn();

            if ($profileId < 1) {
                $flashAnchor = 'profile';
                throw new RuntimeException('Complete your profile before applying for a job.');
            }
            $jobIdInput = applyRequestString($_POST, 'job_id');
            if ($jobIdInput === '' || !ctype_digit($jobIdInput) || (int) $jobIdInput < 1) {
                throw new RuntimeException('Choose a valid job before applying.');
            }

            $jobStatement = $pdo->prepare("
                SELECT j.id, j.title, j.location, COALESCE(c.name, 'Company') AS company_name
                FROM jobs j
                LEFT JOIN companies c ON c.id = j.company_id
                WHERE j.id = ?
                LIMIT 1
            ");
            $jobStatement->execute([(int) $jobIdInput]);
            $job = $jobStatement->fetch();
            if (!$job) {
                throw new RuntimeException('That job is no longer available.');
            }

            if ($driver === 'sqlite') {
                $createApplication = $pdo->prepare("
                    INSERT INTO job_applications (profile_id, job_id, job_title, company_name, location)
                    VALUES (?, ?, ?, ?, ?)
                    ON CONFLICT(profile_id, job_id) DO NOTHING
                ");
            } else {
                $createApplication = $pdo->prepare("
                    INSERT INTO job_applications (profile_id, job_id, job_title, company_name, location)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE id = id
                ");
            }
            $createApplication->execute([
                $profileId,
                (int) $job['id'],
                $job['title'],
                $job['company_name'],
                $job['location'],
            ]);
            if ($createApplication->rowCount() === 0) {
                applyFlash('info', 'You have already applied for this role. Its latest status is in your tracker.', 'application-tracker');
                applyRedirect('application-tracker');
            }
            applyFlash('success', 'Application submitted. Track its status below.', 'application-tracker');
            applyRedirect('application-tracker');
        }

        throw new RuntimeException('That action is not available. Refresh the page and try again.');
    } catch (RuntimeException $error) {
        applyFlash('error', $error->getMessage(), $flashAnchor);
        applyRedirect($flashAnchor);
    }
}

$profile = null;
if (!empty($_SESSION['candidate_profile_id'])) {
    $profileStatement = $pdo->prepare('SELECT * FROM candidate_profiles WHERE id = ? AND session_key = ? LIMIT 1');
    $profileStatement->execute([(int) $_SESSION['candidate_profile_id'], $_SESSION['apply_guest_key']]);
    $profile = $profileStatement->fetch() ?: null;
}
if ($profile === null) {
    $profileStatement = $pdo->prepare('SELECT * FROM candidate_profiles WHERE session_key = ? LIMIT 1');
    $profileStatement->execute([$_SESSION['apply_guest_key']]);
    $profile = $profileStatement->fetch() ?: null;
    if ($profile) {
        $_SESSION['candidate_profile_id'] = (int) $profile['id'];
    } else {
        unset($_SESSION['candidate_profile_id']);
    }
}

$query = substr(applyRequestString($_GET, 'q'), 0, 120);
$searchLocation = substr(applyRequestString($_GET, 'loc'), 0, 120);
$filters = [
    'category' => applyRequestString($_GET, 'category'),
    'experience' => applyRequestString($_GET, 'experience'),
    'job_type' => applyRequestString($_GET, 'job_type'),
    'salary' => applyRequestString($_GET, 'salary'),
    'work_mode' => applyRequestString($_GET, 'work_mode'),
    'location' => substr(applyRequestString($_GET, 'location'), 0, 120),
];

$validCategories = ['IT', 'Non-IT', 'Government', 'Private'];
$validExperience = ['0-2', '3-5', '6+'];
$validJobTypes = ['Full-time', 'Part-time', 'Contract', 'Internship'];
$validSalaryRanges = ['under-5', '5-10', '10-20', '20-plus'];
$validWorkModes = ['Remote', 'Hybrid', 'Office'];
if (!in_array($filters['category'], $validCategories, true)) {
    $filters['category'] = '';
}
if (!in_array($filters['experience'], $validExperience, true)) {
    $filters['experience'] = '';
}
if (!in_array($filters['job_type'], $validJobTypes, true)) {
    $filters['job_type'] = '';
}
if (!in_array($filters['salary'], $validSalaryRanges, true)) {
    $filters['salary'] = '';
}
if (!in_array($filters['work_mode'], $validWorkModes, true)) {
    $filters['work_mode'] = '';
}

$where = [];
$parameters = [];
if ($query !== '') {
    $where[] = "(j.title LIKE ? OR COALESCE(j.skills, '') LIKE ? OR COALESCE(c.name, '') LIKE ?)";
    $searchPattern = '%' . $query . '%';
    array_push($parameters, $searchPattern, $searchPattern, $searchPattern);
}
if ($searchLocation !== '') {
    $where[] = 'j.location LIKE ?';
    $parameters[] = '%' . $searchLocation . '%';
}
if ($filters['location'] !== '') {
    $where[] = 'j.location LIKE ?';
    $parameters[] = '%' . $filters['location'] . '%';
}
if ($filters['category'] === 'IT' || $filters['category'] === 'Non-IT') {
    $where[] = 'j.sector = ?';
    $parameters[] = $filters['category'];
} elseif ($filters['category'] !== '') {
    $where[] = 'j.employer_type = ?';
    $parameters[] = $filters['category'];
}
if ($filters['experience'] !== '') {
    $experienceRanges = ['0-2' => [0, 2], '3-5' => [3, 5], '6+' => [6, 60]];
    [$experienceLow, $experienceHigh] = $experienceRanges[$filters['experience']];
    $where[] = '(j.experience_min IS NOT NULL OR j.experience_max IS NOT NULL) AND CAST(COALESCE(j.experience_min, 0) AS DECIMAL(4,1)) <= CAST(? AS DECIMAL(4,1)) AND CAST(COALESCE(j.experience_max, 60) AS DECIMAL(4,1)) >= CAST(? AS DECIMAL(4,1))';
    array_push($parameters, $experienceHigh, $experienceLow);
}
if ($filters['job_type'] !== '') {
    $where[] = 'j.job_type = ?';
    $parameters[] = $filters['job_type'];
}
if ($filters['salary'] !== '') {
    $salaryRanges = [
        'under-5' => [0, 5],
        '5-10' => [5, 10],
        '10-20' => [10, 20],
        '20-plus' => [20, null],
    ];
    [$salaryLow, $salaryHigh] = $salaryRanges[$filters['salary']];
    if ($salaryHigh === null) {
        $where[] = 'CAST(COALESCE(j.salary_max_lpa, j.salary_min_lpa) AS DECIMAL(8,2)) >= CAST(? AS DECIMAL(8,2))';
        $parameters[] = $salaryLow;
    } else {
        $where[] = 'CAST(j.salary_min_lpa AS DECIMAL(8,2)) <= CAST(? AS DECIMAL(8,2)) AND CAST(COALESCE(j.salary_max_lpa, j.salary_min_lpa) AS DECIMAL(8,2)) >= CAST(? AS DECIMAL(8,2))';
        array_push($parameters, $salaryHigh, $salaryLow);
    }
}
if ($filters['work_mode'] !== '') {
    $where[] = 'j.work_mode = ?';
    $parameters[] = $filters['work_mode'];
}

$jobSql = "
    SELECT j.*, COALESCE(c.name, 'Company') AS company_name
    FROM jobs j
    LEFT JOIN companies c ON c.id = j.company_id
";
if ($where) {
    $jobSql .= ' WHERE ' . implode(' AND ', $where);
}
$jobSql .= ' ORDER BY j.is_featured DESC, j.created_at DESC LIMIT 12';
$jobStatement = $pdo->prepare($jobSql);
$jobStatement->execute($parameters);
$jobs = $jobStatement->fetchAll();

$allJobs = $pdo->query("
    SELECT j.*, COALESCE(c.name, 'Company') AS company_name
    FROM jobs j
    LEFT JOIN companies c ON c.id = j.company_id
    ORDER BY j.is_featured DESC, j.created_at DESC
    LIMIT 200
")->fetchAll();

$applications = [];
$applicationCounts = array_fill_keys(['Applied', 'Shortlisted', 'Interview', 'Rejected'], 0);
if ($profile) {
    $applicationStatement = $pdo->prepare('SELECT * FROM job_applications WHERE profile_id = ? ORDER BY applied_at DESC');
    $applicationStatement->execute([(int) $profile['id']]);
    $applications = $applicationStatement->fetchAll();
    foreach ($applications as $application) {
        if (isset($applicationCounts[$application['status']])) {
            $applicationCounts[$application['status']]++;
        }
    }
}

$appliedJobIds = array_fill_keys(array_map('intval', array_column($applications, 'job_id')), true);
$recommendations = [];
if ($profile) {
    $skillTerms = preg_split('/[,;\r\n]+/', strtolower($profile['skills']), -1, PREG_SPLIT_NO_EMPTY);
    $skillTerms = array_values(array_filter(array_map('trim', $skillTerms), static function ($skill): bool {
        return strlen($skill) >= 2;
    }));
    $candidateExperience = (float) $profile['experience_years'];

    foreach ($allJobs as $job) {
        if (isset($appliedJobIds[(int) $job['id']])) {
            continue;
        }
        $jobText = strtolower($job['title'] . ' ' . ($job['skills'] ?? ''));
        $matchingSkills = [];
        foreach ($skillTerms as $skill) {
            if (strpos($jobText, $skill) !== false) {
                $matchingSkills[] = $skill;
            }
        }

        $minimumExperience = $job['experience_min'] !== null ? (float) $job['experience_min'] : 0;
        $maximumExperience = $job['experience_max'] !== null ? (float) $job['experience_max'] : 60;
        $hasExperienceRange = $job['experience_min'] !== null || $job['experience_max'] !== null;
        $experienceMatch = $hasExperienceRange
            && $candidateExperience >= $minimumExperience
            && $candidateExperience <= $maximumExperience;
        $score = (count($matchingSkills) * 3) + ($experienceMatch ? 1 : 0);

        if ($score > 0) {
            $reasons = [];
            if ($matchingSkills) {
                $reasons[] = 'Skills match: ' . implode(', ', array_slice($matchingSkills, 0, 2));
            }
            if ($experienceMatch) {
                $reasons[] = 'Experience level match';
            }
            $recommendations[] = ['job' => $job, 'score' => $score, 'reason' => implode(' · ', $reasons)];
        }
    }
    usort($recommendations, static function (array $first, array $second): int {
        return $second['score'] <=> $first['score'];
    });
    $recommendations = array_slice($recommendations, 0, 3);
}

$profileFields = $profile ? [
    !empty($profile['name']),
    !empty($profile['email']),
    !empty($profile['skills']),
    $profile['experience_years'] !== null,
    !empty($profile['resume_path']),
] : [false, false, false, false, false];
$profileProgress = (int) round((count(array_filter($profileFields)) / count($profileFields)) * 100);
$flash = $_SESSION['apply_flash'] ?? null;
unset($_SESSION['apply_flash']);
$categoryCards = [
    ['value' => 'IT', 'title' => 'IT Jobs', 'description' => 'Build, design and support technology.', 'icon' => 'fa-laptop-code'],
    ['value' => 'Non-IT', 'title' => 'Non-IT Jobs', 'description' => 'Explore roles across every other field.', 'icon' => 'fa-briefcase'],
    ['value' => 'Government', 'title' => 'Government', 'description' => 'Find opportunities in public service.', 'icon' => 'fa-landmark'],
    ['value' => 'Private', 'title' => 'Private', 'description' => 'Discover roles at private employers.', 'icon' => 'fa-building'],
];
$salaryRangeLabels = [
    'under-5' => 'Under ₹5 LPA',
    '5-10' => '₹5–10 LPA',
    '10-20' => '₹10–20 LPA',
    '20-plus' => '₹20 LPA and above',
];
$statusClasses = [
    'Applied' => 'applied',
    'Shortlisted' => 'shortlisted',
    'Interview' => 'interview',
    'Rejected' => 'rejected',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search jobs, build your profile, and keep track of your applications with MPowerIn.">
    <title>Apply for Jobs | MPowerIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=candidate-education-1">
</head>
<body class="apply-page">
    <header class="site-header">
        <div class="container navbar">
            <a href="index.php" class="logo" aria-label="MPowerIn home">
                <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
            </a>
            <nav class="nav-links" aria-label="Main navigation">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link active" href="apply.php" aria-current="page">Apply</a>
                <a class="nav-link" href="companies.php">Companies</a>
                <a class="nav-link" href="counseling.php">Counseling</a>
                <a class="nav-link" href="about.php">About Us</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link nav-login" href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="apply-main">
        <?php if (is_array($flash)): ?>
            <div class="apply-alert apply-alert-<?= applyEscape($flash['type'] ?? 'info') ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                <span><?= applyEscape($flash['message'] ?? '') ?></span>
                <a href="#<?= applyEscape($flash['anchor'] ?? 'profile') ?>">Go to <?= applyEscape(($flash['anchor'] ?? 'profile') === 'application-tracker' ? 'tracker' : 'profile') ?></a>
            </div>
        <?php endif; ?>

        <section class="apply-hero" aria-labelledby="apply-title">
            <div class="apply-hero-copy">
                <h1 id="apply-title">Find a role that fits your next move.</h1>
                <p>Search opportunities, make your experience easy to understand, and keep every application in view.</p>
                <form class="apply-search" action="apply.php#featured-jobs" method="get">
                    <?php foreach (['experience', 'job_type', 'salary', 'work_mode', 'location', 'category'] as $filterName): ?>
                        <?php if ($filters[$filterName] !== ''): ?>
                            <input type="hidden" name="<?= applyEscape($filterName) ?>" value="<?= applyEscape($filters[$filterName]) ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <label class="apply-search-field">
                        <span>Role or keyword</span>
                        <span class="apply-input-wrap"><i class="fas fa-search" aria-hidden="true"></i><input type="search" name="q" value="<?= applyEscape($query) ?>" placeholder="e.g. product designer"></span>
                    </label>
                    <label class="apply-search-field">
                        <span>Location</span>
                        <span class="apply-input-wrap"><i class="fas fa-location-dot" aria-hidden="true"></i><input type="text" name="loc" value="<?= applyEscape($searchLocation) ?>" placeholder="City or remote"></span>
                    </label>
                    <button class="apply-search-button" type="submit">Search jobs <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </form>
            </div>
            <aside class="apply-hero-note">
                <h2>Make each step count.</h2>
                <p>Your profile, job search, and application updates come together in one place.</p>
                <a href="#profile">Complete your profile <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
                <span class="apply-hero-note-rule" aria-hidden="true"></span>
                <small>Guest access · This browser session only</small>
            </aside>
        </section>

        <section class="apply-section apply-category-section" id="job-categories" aria-labelledby="categories-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="categories-title">Browse by category</h2>
                    <p>Start with the kind of work you want to explore.</p>
                </div>
            </div>
            <div class="apply-category-grid">
                <?php foreach ($categoryCards as $category): ?>
                    <a class="apply-category-card" href="apply.php?category=<?= rawurlencode($category['value']) ?>#featured-jobs">
                        <span class="apply-category-icon"><i class="fas <?= applyEscape($category['icon']) ?>" aria-hidden="true"></i></span>
                        <span class="apply-category-copy"><strong><?= applyEscape($category['title']) ?></strong><small><?= applyEscape($category['description']) ?></small></span>
                        <i class="fas fa-arrow-right apply-category-arrow" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="apply-section apply-jobs-section" id="featured-jobs" aria-labelledby="featured-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="featured-title">Featured Jobs</h2>
                    <p>Explore current openings and narrow the list to your priorities.</p>
                </div>
                <?php if ($query !== '' || $searchLocation !== '' || array_filter($filters)): ?>
                    <a class="apply-clear-link" href="apply.php#featured-jobs">Clear filters <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>

            <form class="apply-filters" action="apply.php#featured-jobs" method="get">
                <input type="hidden" name="q" value="<?= applyEscape($query) ?>">
                <input type="hidden" name="loc" value="<?= applyEscape($searchLocation) ?>">
                <label>
                    <span>Experience</span>
                    <select name="experience">
                        <option value="">Any experience</option>
                        <option value="0-2" <?= $filters['experience'] === '0-2' ? 'selected' : '' ?>>0–2 years</option>
                        <option value="3-5" <?= $filters['experience'] === '3-5' ? 'selected' : '' ?>>3–5 years</option>
                        <option value="6+" <?= $filters['experience'] === '6+' ? 'selected' : '' ?>>6+ years</option>
                    </select>
                </label>
                <label>
                    <span>Job type</span>
                    <select name="job_type">
                        <option value="">Any job type</option>
                        <?php foreach ($validJobTypes as $jobType): ?>
                            <option value="<?= applyEscape($jobType) ?>" <?= $filters['job_type'] === $jobType ? 'selected' : '' ?>><?= applyEscape($jobType) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Salary range</span>
                    <select name="salary">
                        <option value="">Any salary</option>
                        <?php foreach ($salaryRangeLabels as $value => $label): ?>
                            <option value="<?= applyEscape($value) ?>" <?= $filters['salary'] === $value ? 'selected' : '' ?>><?= applyEscape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Work mode</span>
                    <select name="work_mode">
                        <option value="">Any work mode</option>
                        <?php foreach ($validWorkModes as $workMode): ?>
                            <option value="<?= applyEscape($workMode) ?>" <?= $filters['work_mode'] === $workMode ? 'selected' : '' ?>><?= applyEscape($workMode) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Location</span>
                    <input type="search" name="location" value="<?= applyEscape($filters['location']) ?>" placeholder="City or remote">
                </label>
                <label>
                    <span>Category</span>
                    <select name="category">
                        <option value="">All categories</option>
                        <?php foreach ($validCategories as $category): ?>
                            <option value="<?= applyEscape($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= applyEscape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="apply-filter-button" type="submit">Apply filters</button>
            </form>

            <?php if ($jobs): ?>
                <div class="apply-job-grid">
                    <?php foreach ($jobs as $job): ?>
                        <?php applyRenderJobCard($job); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="apply-empty-state">
                    <span class="apply-empty-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
                    <h3><?= $query !== '' || $searchLocation !== '' || array_filter($filters) ? 'No jobs match those filters yet.' : 'No jobs have been posted yet.' ?></h3>
                    <p><?= $query !== '' || $searchLocation !== '' || array_filter($filters) ? 'Try another keyword, location, or filter to see more opportunities.' : 'New openings will appear here as soon as employers publish them.' ?></p>
                    <?php if ($query !== '' || $searchLocation !== '' || array_filter($filters)): ?>
                        <a class="apply-text-link" href="apply.php#featured-jobs">View all jobs</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="apply-section apply-profile-section" id="profile" aria-labelledby="profile-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="profile-title">Your resume &amp; profile</h2>
                    <p>Give employers the essentials they need to understand your experience.</p>
                </div>
                <?php if ($profile): ?>
                    <span class="apply-saved-label"><i class="fas fa-check" aria-hidden="true"></i> Saved in this session</span>
                <?php endif; ?>
            </div>
            <div class="apply-profile-layout">
                <form class="apply-profile-form" method="post" action="apply.php#profile" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= applyEscape($_SESSION['apply_csrf']) ?>">
                    <input type="hidden" name="action" value="save_profile">
                    <div class="apply-form-grid">
                        <label>
                            <span>Full name</span>
                            <input type="text" name="name" value="<?= applyEscape($profile['name'] ?? '') ?>" maxlength="150" autocomplete="name" required>
                        </label>
                        <label>
                            <span>Email address</span>
                            <input type="email" name="email" value="<?= applyEscape($profile['email'] ?? '') ?>" maxlength="254" autocomplete="email" required>
                        </label>
                        <label>
                            <span>Phone</span>
                            <input type="tel" name="phone" value="<?= applyEscape($profile['phone'] ?? '') ?>" maxlength="40" autocomplete="tel">
                        </label>
                        <label>
                            <span>WhatsApp number</span>
                            <input type="tel" name="whatsapp_number" value="<?= applyEscape($profile['whatsapp_number'] ?? '') ?>" maxlength="40" autocomplete="tel" placeholder="+91 98765 43210">
                        </label>
                        <label>
                            <span>Graduation status</span>
                            <select name="education_status">
                                <option value="">Select status</option>
                                <option value="not_graduated" <?= ($profile['education_status'] ?? '') === 'not_graduated' ? 'selected' : '' ?>>Not graduated</option>
                                <option value="in_progress" <?= ($profile['education_status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>Currently studying</option>
                                <option value="graduated" <?= ($profile['education_status'] ?? '') === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                            </select>
                        </label>
                        <label>
                            <span>Subject / field of study</span>
                            <input type="text" name="education_subject" value="<?= applyEscape($profile['education_subject'] ?? '') ?>" maxlength="150" autocomplete="off">
                        </label>
                        <label>
                            <span>Experience in years</span>
                            <input type="number" name="experience_years" value="<?= applyEscape($profile['experience_years'] ?? '') ?>" min="0" max="60" step="0.5" required>
                        </label>
                        <label class="apply-form-full">
                            <span>Skills</span>
                            <textarea name="skills" rows="3" maxlength="2000" placeholder="Add skills separated by commas, e.g. PHP, SQL, project management" required><?= applyEscape($profile['skills'] ?? '') ?></textarea>
                        </label>
                        <label class="apply-form-full">
                            <span>Advanced courses</span>
                            <textarea name="advanced_courses" rows="3" maxlength="2000" placeholder="List advanced courses you have completed"><?= applyEscape($profile['advanced_courses'] ?? '') ?></textarea>
                        </label>
                        <label class="apply-form-full apply-upload-field">
                            <span>Resume <small>PDF, DOC, or DOCX · up to 5 MB</small></span>
                            <input type="file" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                            <?php if (!empty($profile['resume_path'])): ?>
                                <span class="apply-file-saved"><i class="fas fa-file-alt" aria-hidden="true"></i> Resume saved. Choose a new file to replace it.</span>
                            <?php endif; ?>
                        </label>
                    </div>
                    <button class="apply-submit-button" type="submit"><?= $profile ? 'Update profile' : 'Save profile' ?> <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <aside class="apply-profile-progress">
                    <div class="apply-progress-heading"><span>Profile checklist</span><strong><?= $profileProgress ?>%</strong></div>
                    <div class="apply-progress-track" role="progressbar" aria-label="Profile completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $profileProgress ?>"><span style="width: <?= $profileProgress ?>%"></span></div>
                    <ul>
                        <?php
                        $profileChecklist = ['Name added', 'Email added', 'Skills listed', 'Experience added', 'Resume uploaded'];
                        foreach ($profileChecklist as $index => $item):
                        ?>
                            <li class="<?= $profileFields[$index] ? 'is-complete' : '' ?>">
                                <i class="fas <?= $profileFields[$index] ? 'fa-circle-check' : 'fa-circle' ?>" aria-hidden="true"></i>
                                <?= applyEscape($item) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="apply-privacy-note"><i class="fas fa-lock" aria-hidden="true"></i> Your profile, resume, and tracker are stored on this site and linked to this browser session. Keep your session private.</p>
                </aside>
            </div>
        </section>

        <section class="apply-section apply-tracker-section" id="application-tracker" aria-labelledby="tracker-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="tracker-title">Application tracker</h2>
                    <p>See where each submitted application stands.</p>
                </div>
            </div>
            <?php if ($profile): ?>
                <div class="apply-status-grid">
                    <?php foreach ($applicationCounts as $status => $count): ?>
                        <div class="apply-status-tile apply-status-<?= applyEscape($statusClasses[$status]) ?>">
                            <span><?= applyEscape($status) ?></span>
                            <strong><?= (int) $count ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($applications): ?>
                    <div class="apply-application-list">
                        <?php foreach ($applications as $application): ?>
                            <?php $statusClass = $statusClasses[$application['status']] ?? 'applied'; ?>
                            <article class="apply-application-row">
                                <div>
                                    <h3><?= applyEscape($application['job_title']) ?></h3>
                                    <p><?= applyEscape($application['company_name']) ?> <span>·</span> <?= applyEscape($application['location']) ?></p>
                                    <small>Applied <?= applyEscape(date('M j, Y', strtotime($application['applied_at']))) ?></small>
                                </div>
                                <span class="apply-status-badge apply-status-<?= applyEscape($statusClass) ?>"><?= applyEscape($application['status']) ?></span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="apply-inline-empty"><i class="fas fa-inbox" aria-hidden="true"></i><p>You haven’t applied to a role yet. Your applications will appear here.</p><a href="#featured-jobs">Browse jobs</a></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="apply-inline-empty"><i class="fas fa-user-lock" aria-hidden="true"></i><p>Save your profile to start applying and tracking updates in this session.</p><a href="#profile">Complete your profile</a></div>
            <?php endif; ?>
        </section>

        <section class="apply-section apply-recommendations-section" id="recommended-jobs" aria-labelledby="recommended-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="recommended-title">Recommended for you</h2>
                    <p>Suggestions use the skills and experience in your saved profile.</p>
                </div>
            </div>
            <?php if (!$profile): ?>
                <div class="apply-inline-empty"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i><p>Complete your profile to see roles matched to your skills and experience.</p><a href="#profile">Build your profile</a></div>
            <?php elseif ($recommendations): ?>
                <div class="apply-job-grid apply-recommendation-grid">
                    <?php foreach ($recommendations as $recommendation): ?>
                        <?php applyRenderJobCard($recommendation['job'], 'apply-job-card-compact', $recommendation['reason']); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="apply-inline-empty"><i class="fas fa-compass" aria-hidden="true"></i><p>No close matches yet. Add more skills or experience to your profile, or check back as new roles are posted.</p><a href="#profile">Update your profile</a></div>
            <?php endif; ?>
        </section>

        <section class="apply-section apply-career-section" id="career-tips" aria-labelledby="career-tips-title">
            <div class="apply-section-heading">
                <div>
                    <h2 id="career-tips-title">Prepare with confidence</h2>
                    <p>Small, practical steps can make your next application clearer.</p>
                </div>
            </div>
            <div class="apply-tips-layout">
                <article class="apply-tip">
                    <span class="apply-tip-icon"><i class="fas fa-file-lines" aria-hidden="true"></i></span>
                    <div>
                        <h3>Make your resume easy to scan</h3>
                        <p>Lead with relevant experience, use concise bullet points, and describe outcomes with specific examples. Tailor skills and keywords to each role.</p>
                    </div>
                </article>
                <article class="apply-tip">
                    <span class="apply-tip-icon"><i class="fas fa-comments" aria-hidden="true"></i></span>
                    <div>
                        <h3>Get ready for the interview</h3>
                        <p>Review the role, prepare a few examples of your work, and practise explaining the decisions you made. Bring thoughtful questions for the interviewer.</p>
                    </div>
                </article>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="index.php" class="logo" aria-label="MPowerIn home"><img src="assets/mpowerin-logo.jpg" alt="MPowerIn"></a>
                <p>Connecting talent with opportunity across every career path.</p>
            </div>
            <div class="footer-col"><strong>Explore</strong><a href="index.php">Home</a><a href="apply.php">Apply</a><a href="companies.php">Companies</a></div>
            <div class="footer-col"><strong>Company</strong><a href="about.php">About Us</a><a href="mailto:support@mpowerin.com">Contact</a></div>
            <div class="footer-col"><strong>Connect</strong><a href="mailto:support@mpowerin.com">support@mpowerin.com</a><a href="tel:+918935910555">+91 89359 10555</a></div>
        </div>
        <div class="container footer-bottom"><span>© <?= date('Y') ?> MPowerIn</span><span>All rights reserved.</span></div>
    </footer>
</body>
</html>
