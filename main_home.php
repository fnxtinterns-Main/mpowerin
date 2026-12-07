<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$jobs = $pdo->query("
    SELECT j.*, c.name AS company_name
    FROM jobs j
    JOIN companies c ON c.id = j.company_id
    ORDER BY j.created_at DESC
    LIMIT 6
")->fetchAll();

$stats = [
    'jobs' => $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn(),
    'companies' => $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn(),
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE role='candidate'")->fetchColumn(),
];

$homeBannerSlides = [
    [
        'image' => 'assets/banners/home-slide-01.jpg',
        'alt' => 'MPowerIn career banner featuring healthcare, business, education, and support professionals.',
    ],
    [
        'image' => 'assets/banners/home-slide-02.jpg',
        'alt' => 'Career guidance after Class 12 and graduation, covering engineering, law, commerce, medicine, defence, global careers, civil services, corporate roles, and entrepreneurship.',
    ],
    [
        'image' => 'assets/banners/home-slide-03.jpg',
        'alt' => 'MPowerIn teaching and training banner showing learning opportunities across professional fields.',
    ],
    [
        'image' => 'assets/banners/home-slide-04.jpg',
        'alt' => 'MPowerIn career opportunities for job aspirants across sectors including government, IT, healthcare, marketing, and training.',
    ],
    [
        'image' => 'assets/banners/home-slide-05.jpg',
        'alt' => 'MPowerIn recruitment banner about finding talent across healthcare and professional fields.',
    ],
    [
        'image' => 'assets/banners/home-slide-06.jpg',
        'alt' => 'MPowerIn incubator and accelerator programs for entrepreneurs and startups.',
    ],
    [
        'image' => 'assets/banners/home-slide-07.jpg',
        'alt' => 'MPowerIn banner promoting future MBA preparation.',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MPowerIn - Find IT and Non-IT Jobs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=home-carousel-1">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a href="index.php" class="logo" aria-label="MPowerIn home">
                <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
            </a>
            <nav class="nav-links" aria-label="Main navigation">
                <a class="nav-link active" href="index.php">Home</a>
                <a class="nav-link" href="apply.php">Apply</a>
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

    <main>
        <section class="container home-banner" data-home-banner role="region" aria-label="Featured MPowerIn banners" aria-roledescription="carousel">
            <div class="home-banner-window">
                <?php foreach ($homeBannerSlides as $index => $slide): ?>
                    <figure class="home-banner-slide<?= $index === 0 ? ' is-active' : '' ?>" data-home-banner-slide role="group" aria-roledescription="slide" aria-label="Slide <?= $index + 1 ?> of <?= count($homeBannerSlides) ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                        <img
                            <?php if ($index === 0): ?>
                                src="<?= htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8') ?>"
                                fetchpriority="high"
                            <?php else: ?>
                                data-src="<?= htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8') ?>"
                            <?php endif; ?>
                            alt="<?= htmlspecialchars($slide['alt'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            width="3000"
                            height="1172"
                            decoding="async">
                    </figure>
                <?php endforeach; ?>
            </div>
            <div class="home-banner-controls" aria-label="Banner controls">
                <button class="home-banner-control" type="button" data-banner-previous aria-label="Previous banner">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                </button>
                <span class="home-banner-counter" aria-hidden="true">
                    <span data-banner-current>01</span> / <?= count($homeBannerSlides) ?>
                </span>
                <span class="home-banner-live-status" data-banner-status role="status" aria-live="polite" aria-atomic="true"></span>
                <button class="home-banner-control" type="button" data-banner-next aria-label="Next banner">
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
                <button class="home-banner-control home-banner-pause" type="button" data-banner-toggle>
                    <i class="fas fa-pause" data-banner-pause-icon aria-hidden="true"></i>
                    <i class="fas fa-play" data-banner-play-icon aria-hidden="true" hidden></i>
                    <span data-banner-toggle-label>Pause</span>
                </button>
            </div>
        </section>

        <section class="container hero">
            <div class="hero-copy">
                <p class="hero-kicker">Careers built around your potential</p>
                <h1>Find work that moves <span>you forward.</span></h1>
                <p class="hero-lead">Explore trusted IT and Non-IT opportunities, discover employers, and build a profile that gets noticed.</p>

                <form class="search-bar" action="companies.php" method="get">
                    <label>
                        <span>Role or keyword</span>
                        <input type="text" name="q" placeholder="Designer, engineer, analyst...">
                    </label>
                    <label>
                        <span>Location</span>
                        <input type="text" name="loc" placeholder="City or remote">
                    </label>
                    <button class="btn search-button" type="submit">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        Search jobs
                    </button>
                </form>

                <div class="stats-bar">
                    <div><strong><?= number_format($stats['jobs']) ?>+</strong><span>Open jobs</span></div>
                    <div><strong><?= number_format($stats['companies']) ?>+</strong><span>Companies</span></div>
                    <div><strong><?= number_format($stats['users']) ?>+</strong><span>Candidates</span></div>
                </div>
            </div>

            <aside class="hero-visual" aria-label="Featured opportunities">
                <div class="hero-orbit orbit-one"></div>
                <div class="hero-orbit orbit-two"></div>
                <div class="hero-card hero-card-main">
                    <span class="hero-card-icon"><i class="fas fa-briefcase"></i></span>
                    <div><small>Featured openings</small><strong><?= number_format($stats['jobs']) ?> opportunities</strong></div>
                </div>
                <div class="hero-card hero-card-profile">
                    <span class="avatar">RS</span>
                    <div><strong>Profile ready</strong><small>Get discovered faster</small></div>
                </div>
            </aside>
        </section>

        <section class="container content-section">
            <div class="section-heading">
                <div><p class="section-kicker">Explore roles</p><h2>Browse by category</h2></div>
            </div>
            <div class="category-grid">
                <a class="category-card" href="companies.php?sector=IT"><i class="fas fa-laptop-code"></i><span>IT Jobs</span><b><i class="fas fa-arrow-right"></i></b></a>
                <a class="category-card" href="companies.php?sector=Non-IT"><i class="fas fa-briefcase"></i><span>Non-IT Jobs</span><b><i class="fas fa-arrow-right"></i></b></a>
                <a class="category-card" href="companies.php?type=Government"><i class="fas fa-landmark"></i><span>Government</span><b><i class="fas fa-arrow-right"></i></b></a>
                <a class="category-card" href="companies.php?type=Private"><i class="fas fa-building"></i><span>Private</span><b><i class="fas fa-arrow-right"></i></b></a>
                <a class="category-card" href="companies.php?type=Internship"><i class="fas fa-graduation-cap"></i><span>Internships</span><b><i class="fas fa-arrow-right"></i></b></a>
            </div>
        </section>

        <section class="container content-section learning-section" aria-labelledby="learning-title">
            <div class="learning-panel">
                <div>
                    <h2 id="learning-title">Education, Training &amp; Skill Courses</h2>
                    <p>Explore learning across K12 academics, tuition and coaching, career courses, information technology, skill courses, and teacher training.</p>
                    <a class="text-link" href="https://mpowerin.com/trainings.php" target="_blank" rel="noopener noreferrer">Explore training programmes <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                </div>
                <ul class="training-categories" aria-label="Top course categories">
                    <li>K12 Academics</li>
                    <li>Tuition/Coaching</li>
                    <li>Career Courses</li>
                    <li>Information Technology</li>
                    <li>Skill Courses</li>
                    <li>Teacher Training</li>
                </ul>
            </div>
        </section>

        <section class="container student-quote" aria-labelledby="student-quote-title">
            <h2 id="student-quote-title">What our students say</h2>
            <blockquote>
                “Mpowerin has been a game-changer for my career aspirations. Their training in IT and computers has given me a clear path for my future. The courses are comprehensive and engaging, and the instructors are truly knowledgeable. Thanks to Mpowerin, I'm more confident about my future studies and career choices!”
            </blockquote>
            <cite>Satya Singh <span>Our Student</span></cite>
        </section>

        <section class="container content-section">
            <div class="section-heading">
                <div><p class="section-kicker">Fresh opportunities</p><h2>Latest vacancies</h2></div>
                <a class="text-link" href="companies.php">View all jobs <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($jobs)): ?>
                <div class="empty-state"><i class="fas fa-folder-open"></i><h3>No jobs posted yet</h3><p>New vacancies will appear here as soon as employers publish them.</p></div>
            <?php else: ?>
                <div class="job-grid">
                    <?php foreach ($jobs as $job): ?>
                        <article class="job-card">
                            <div class="job-card-top"><span class="sector-tag"><?= htmlspecialchars($job['sector']) ?></span><i class="far fa-bookmark" aria-label="Save job"></i></div>
                            <h3><?= htmlspecialchars($job['title']) ?></h3>
                            <p><i class="fas fa-building"></i><?= htmlspecialchars($job['company_name']) ?></p>
                            <p><i class="fas fa-location-dot"></i><?= htmlspecialchars($job['location']) ?></p>
                            <a class="job-link" href="apply_job.php?id=<?= (int)$job['id'] ?>">View opportunity <i class="fas fa-arrow-right"></i></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="container content-section">
            <div class="section-heading"><div><p class="section-kicker">Simple and effective</p><h2>How it works</h2></div></div>
            <div class="steps">
                <article><span>01</span><i class="fas fa-user-plus"></i><h3>Create your profile</h3><p>Register and tell employers what makes you a great fit.</p></article>
                <article><span>02</span><i class="fas fa-file-lines"></i><h3>Build your CV</h3><p>Use modern templates to present your experience clearly.</p></article>
                <article><span>03</span><i class="fas fa-paper-plane"></i><h3>Apply with confidence</h3><p>Discover matching roles and submit applications quickly.</p></article>
            </div>
        </section>

        <section class="container content-section">
            <div class="section-heading"><div><p class="section-kicker">Trusted names</p><h2>Featured companies</h2></div></div>
            <div class="logo-strip"><span>TechNova</span><span>InfoSys</span><span>GlobalBank</span><span>CloudCore</span><span>FinEdge</span><span>DataFlow</span></div>
        </section>

        <section class="container final-cta">
            <div><p class="section-kicker">Your next chapter</p><h2>Create your free profile</h2><p>Join candidates finding opportunities across IT and Non-IT industries.</p></div>
            <a class="btn" href="apply.php">Get started <i class="fas fa-arrow-right"></i></a>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <a href="index.php" class="logo" aria-label="MPowerIn home">
                    <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
                </a>
                <p>Connecting talent with opportunity across every career path.</p>
            </div>
            <div class="footer-col"><strong>Explore</strong><a href="index.php">Home</a><a href="apply.php">Apply</a><a href="companies.php">Companies</a></div>
            <div class="footer-col"><strong>Company</strong><a href="about.php">About Us</a><a href="mailto:support@mpowerin.com">Contact</a></div>
            <div class="footer-col"><strong>Connect</strong><a href="mailto:support@mpowerin.com">support@mpowerin.com</a><a href="tel:+918935910555">+91 89359 10555</a></div>
        </div>
        <div class="container footer-bottom"><span>&copy; <?= date('Y') ?> MPowerIn</span><span>All rights reserved</span></div>
    </footer>
    <script src="assets/home-banner.js?v=1" defer></script>
</body>
</html>