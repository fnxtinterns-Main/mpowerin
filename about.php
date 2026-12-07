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
    <meta name="description" content="Learn about MPowerIn's mission, vision, values, and education and career guidance work.">
    <title>About Us | MPowerIn</title>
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
                <a class="nav-link" href="counseling.php">Counseling</a>
                <a class="nav-link active" href="about.php" aria-current="page">About Us</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link nav-login" href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="about-main">
        <section class="container about-hero" aria-labelledby="about-title">
            <div>
                <h1 id="about-title">Welcome to MPowerIn</h1>
                <p>At MPowerIn, we are dedicated to guiding individuals towards their ideal career paths through personalized counseling, training, and career aptitude testing. We believe that collaboration is the key to expanding our impact and reaching more individuals who can benefit from our services. That’s why we invite educational institutions, training centers, and career service providers to partner with us.</p>
            </div>
            <div class="about-experience" aria-label="30-plus years of experience">
                <strong>30<span>+</span></strong>
                <span>Years of experience</span>
            </div>
        </section>

        <section class="container about-principles" aria-label="Our mission, vision, and core values">
            <article class="about-principle">
                <h2>Our Mission</h2>
                <p>Our mission is to empower students with personalized guidance, top-notch training, and skill development, ensuring they achieve academic excellence and career success in their chosen fields.</p>
            </article>
            <article class="about-principle">
                <h2>Our Vision</h2>
                <p>Our vision is to become a leading education and career guidance provider, transforming lives by enabling students to reach their full potential and excel in their chosen careers globally.</p>
            </article>
            <article class="about-principle">
                <h2>Core Values</h2>
                <p>Our Core Values guide everything we do. We are committed to upholding integrity and excellence in all our educational and career guidance services. Innovation drives us to continuously evolve, ensuring our methods stay relevant.</p>
            </article>
        </section>

        <section class="container final-cta about-video" aria-labelledby="about-video-title">
            <div>
                <h2 id="about-video-title">Learn more about MPowerIn</h2>
            </div>
            <a class="btn" href="https://www.youtube.com/watch?v=TEnks7wOBKs" target="_blank" rel="noopener noreferrer">
                Watch our video <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
        </section>

        <section class="about-impact" aria-labelledby="about-impact-title">
            <div class="container about-impact-inner">
                <h2 id="about-impact-title">Our impact</h2>
                <ul class="about-impact-grid">
                    <li><strong>325,200</strong><span>Students Enrolled</span></li>
                    <li><strong>15,525</strong><span>Scholarships</span></li>
                    <li><strong>355</strong><span>Mentors</span></li>
                    <li><strong>21</strong><span>Courses Offered</span></li>
                </ul>
            </div>
        </section>
    </main>

    <footer class="site-footer about-footer">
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