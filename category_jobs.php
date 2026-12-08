<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/apply_session.php';
require_once __DIR__ . '/includes/apply_helpers.php';

$categories = [
    'IT' => [
        'title' => 'IT Jobs',
        'column' => 'sector',
        'value' => 'IT',
        'description' => 'Explore openings in information technology and related fields.',
        'banner' => 'assets/banners/home-slide-04-redesigned.jpg',
        'banner_alt' => 'Career opportunities poster listing IT and information technology among available fields.',
    ],
    'Non-IT' => [
        'title' => 'Non-IT Jobs',
        'column' => 'sector',
        'value' => 'Non-IT',
        'description' => 'Browse openings across professional fields beyond information technology.',
        'banner' => 'assets/banners/home-slide-03-redesigned.jpg',
        'banner_alt' => 'Career guidance poster showing a range of professional and education pathways.',
    ],
    'Government' => [
        'title' => 'Government Jobs',
        'column' => 'employer_type',
        'value' => 'Government',
        'description' => 'Explore openings listed for government employers and public service.',
        'banner' => 'assets/banners/home-slide-02-redesigned.jpg',
        'banner_alt' => 'Career pathways poster highlighting civil services.',
    ],
    'Private' => [
        'title' => 'Private Jobs',
        'column' => 'employer_type',
        'value' => 'Private',
        'description' => 'Browse openings listed by private employers.',
        'banner' => 'assets/banners/home-slide-05-redesigned.jpg',
        'banner_alt' => 'Recruitment poster about finding the right talent.',
    ],
];

$requestedCategory = applyRequestString($_GET, 'category');
$category = $categories[$requestedCategory] ?? null;
$requestedPage = filter_var(
    applyRequestString($_GET, 'page'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$requestedPage = $requestedPage === false ? 1 : $requestedPage;
$itemsPerPage = 12;
$jobs = [];
$totalJobs = 0;
$totalPages = 1;
$page = 1;

if ($category === null) {
    http_response_code(404);
} else {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $jobColumns = $pdo->query('SHOW COLUMNS FROM jobs')->fetchAll(PDO::FETCH_COLUMN, 0);
    } elseif ($driver === 'sqlite') {
        $jobColumns = $pdo->query('PRAGMA table_info(jobs)')->fetchAll(PDO::FETCH_COLUMN, 1);
    } else {
        throw new RuntimeException('The configured database driver is not supported on the category jobs page.');
    }

    if (in_array($category['column'], $jobColumns, true)) {
        $countStatement = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE {$category['column']} = ?");
        $countStatement->execute([$category['value']]);
        $totalJobs = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalJobs / $itemsPerPage));
        $page = min($requestedPage, $totalPages);
        $offset = ($page - 1) * $itemsPerPage;
        $featuredOrder = in_array('is_featured', $jobColumns, true) ? 'j.is_featured DESC, ' : '';
        $jobsStatement = $pdo->prepare("
            SELECT j.*, COALESCE(c.name, 'Company') AS company_name
            FROM jobs j
            LEFT JOIN companies c ON c.id = j.company_id
            WHERE j.{$category['column']} = ?
            ORDER BY {$featuredOrder}j.created_at DESC, j.id DESC
            LIMIT ? OFFSET ?
        ");
        $jobsStatement->bindValue(1, $category['value'], PDO::PARAM_STR);
        $jobsStatement->bindValue(2, $itemsPerPage, PDO::PARAM_INT);
        $jobsStatement->bindValue(3, $offset, PDO::PARAM_INT);
        $jobsStatement->execute();
        $jobs = $jobsStatement->fetchAll();
    }
}

$pageTitle = $category ? $category['title'] . ' | MPowerIn' : 'Category not found | MPowerIn';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= applyEscape($category['description'] ?? 'The job category you requested could not be found.') ?>">
    <title><?= applyEscape($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=candidate-education-1">
</head>
<body class="apply-page category-jobs-page">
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

    <main class="apply-main category-jobs-main">
        <?php if ($category !== null): ?>
            <section class="category-jobs-intro" aria-labelledby="category-title">
                <figure class="category-jobs-banner">
                    <img src="<?= applyEscape($category['banner']) ?>" alt="<?= applyEscape($category['banner_alt']) ?>" width="3000" height="1172">
                </figure>
                <div class="category-jobs-heading">
                    <div>
                        <h1 id="category-title"><?= applyEscape($category['title']) ?></h1>
                        <p><?= applyEscape($category['description']) ?></p>
                    </div>
                    <p class="category-jobs-count" aria-live="polite">
                        <?= number_format($totalJobs) ?> <?= $totalJobs === 1 ? 'opening' : 'openings' ?>
                    </p>
                </div>
            </section>

            <section class="apply-section category-jobs-list-section" id="category-listings" aria-labelledby="category-listings-title">
                <div class="apply-section-heading">
                    <div>
                        <h2 id="category-listings-title">Current openings</h2>
                        <p>Review role details and apply to the opportunities that fit.</p>
                    </div>
                    <a class="apply-text-link" href="apply.php#job-categories">All categories</a>
                </div>

                <?php if ($jobs): ?>
                    <div class="apply-job-grid">
                        <?php foreach ($jobs as $job): ?>
                            <?php applyRenderJobCard($job); ?>
                        <?php endforeach; ?>
                    </div>

                    <nav class="category-pagination" aria-label="Job listings pages">
                        <?php if ($page > 1): ?>
                            <a class="category-pagination-control" href="category_jobs.php?category=<?= rawurlencode($category['value']) ?>&amp;page=<?= $page - 1 ?>#category-listings">Previous</a>
                        <?php else: ?>
                            <span class="category-pagination-control is-disabled" aria-disabled="true">Previous</span>
                        <?php endif; ?>

                        <span class="category-page-status">Page <strong aria-current="page"><?= $page ?></strong> of <?= $totalPages ?></span>

                        <?php if ($page < $totalPages): ?>
                            <a class="category-pagination-control" href="category_jobs.php?category=<?= rawurlencode($category['value']) ?>&amp;page=<?= $page + 1 ?>#category-listings">Next</a>
                        <?php else: ?>
                            <span class="category-pagination-control is-disabled" aria-disabled="true">Next</span>
                        <?php endif; ?>
                    </nav>
                <?php else: ?>
                    <div class="apply-empty-state">
                        <span class="apply-empty-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
                        <h3>No openings in this category yet</h3>
                        <p>There are no listings in this category right now. Browse another category or check back later.</p>
                        <a class="apply-text-link" href="apply.php#job-categories">Browse other categories</a>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="apply-empty-state category-jobs-not-found" aria-labelledby="category-not-found-title">
                <span class="apply-empty-icon"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></span>
                <h1 id="category-not-found-title">Category not found</h1>
                <p>Choose one of the available job categories to browse current openings.</p>
                <a class="apply-button" href="apply.php#job-categories">Browse job categories</a>
            </section>
        <?php endif; ?>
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
