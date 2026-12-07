<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore education and career guidance from MPowerIn. Ask about study choices, skills, training, or career direction.">
    <title>Counseling | MPowerIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=brand-palette-6">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a href="index.php" class="logo" aria-label="MPowerIn home">
                <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
            </a>
            <nav class="nav-links" aria-label="Main navigation">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="apply.php">Apply</a>
                <a class="nav-link" href="companies.php">Companies</a>
                <a class="nav-link active" href="counseling.php" aria-current="page">Counseling</a>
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

    <main class="counseling-main">
        <section class="container counseling-hero" aria-labelledby="counseling-title">
            <div class="counseling-copy">
                <h1 id="counseling-title">Make your next move with clarity.</h1>
                <p>Explore learning and career directions that fit where you are now. Whether you are considering study options, building skills, or looking for work, start with the questions on your mind.</p>
                <a class="btn" href="mailto:support@mpowerin.com?subject=Counseling%20inquiry">
                    Ask us about guidance <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div>
                <div class="counseling-flow" aria-label="Explore learning, build skills, and plan a direction">
                    <article class="counseling-flow-step">
                        <small>Education</small>
                        <strong>Explore learning</strong>
                        <span>K12, coaching, and career courses</span>
                    </article>
                    <span class="counseling-flow-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <article class="counseling-flow-step">
                        <small>Development</small>
                        <strong>Build skills</strong>
                        <span>IT and practical skills training</span>
                    </article>
                    <span class="counseling-flow-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <article class="counseling-flow-step">
                        <small>Career</small>
                        <strong>Plan a direction</strong>
                        <span>Consider your next education or work step</span>
                    </article>
                </div>
                <div class="counseling-outcome">Your next step</div>
            </div>
        </section>

        <section class="container content-section" aria-labelledby="counseling-topics-title">
            <div class="section-heading">
                <div><h2 id="counseling-topics-title">Start with what matters to you</h2></div>
            </div>
            <div class="counseling-details-layout">
                <p>MPowerIn's education and training areas include support for learners at different stages, alongside career and job-search guidance. Tell us what you are considering and ask which direction may be relevant to you.</p>
                <div>
                    <ul class="counseling-topics" aria-label="MPowerIn education and training categories">
                        <li>K12 Academics</li>
                        <li>Tuition/Coaching</li>
                        <li>Career Courses</li>
                        <li>Information Technology</li>
                        <li>Skill Courses</li>
                        <li>Teacher Training</li>
                    </ul>
                    <a class="text-link counseling-training-link" href="https://mpowerin.com/trainings.php" target="_blank" rel="noopener noreferrer">
                        Explore training programmes <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <section class="container final-cta">
            <div>
                <h2>Have a question about your next step?</h2>
                <p>Email MPowerIn about education, skills, or career guidance.</p>
            </div>
            <a class="btn" href="mailto:support@mpowerin.com?subject=Counseling%20inquiry">
                Email MPowerIn <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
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
            <div class="footer-col"><strong>Explore</strong><a href="index.php">Home</a><a href="apply.php">Apply</a><a href="companies.php">Companies</a><a href="counseling.php">Counseling</a></div>
            <div class="footer-col"><strong>Company</strong><a href="about.php">About Us</a><a href="mailto:support@mpowerin.com">Contact</a></div>
            <div class="footer-col"><strong>Connect</strong><a href="mailto:support@mpowerin.com">support@mpowerin.com</a><a href="tel:+918935910555">+91 89359 10555</a></div>
        </div>
        <div class="container footer-bottom"><span>&copy; <?= date('Y') ?> MPowerIn</span><span>All rights reserved</span></div>
    </footer>
</body>
</html>
