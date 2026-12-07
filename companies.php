<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$companyOpportunities = [
    [
        'name' => 'Infinity Learning',
        'details' => 'Teachers for Physics and Mathematics',
        'link' => 'https://infintylearning.net/',
    ],
    [
        'name' => 'TechNxtAi',
        'details' => 'Intern',
        'link' => 'https://technxtai.com/',
    ],
    [
        'name' => 'Neet Academy',
        'details' => 'Physics, Biology, and Chemistry',
        'link' => 'https://neetacademy.net/',
    ],
    [
        'name' => 'Angrezi English',
        'details' => 'Teacher for Angrezi / English',
        'link' => null,
    ],
    [
        'name' => 'Prithwasi',
        'details' => 'Volunteer',
        'link' => 'https://prithviwasi.org/',
    ],
    [
        'name' => 'Mymbmart',
        'details' => 'Intern',
        'link' => 'https://mymbmart.com/',
    ],
];

$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore the education, wellness, technology, and community organizations connected with MPowerIn.">
    <title>Companies | MPowerIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=company-links-1">
</head>
<body>
    <header class="site-header companies-header">
        <div class="container navbar">
            <a href="index.php" class="logo" aria-label="MPowerIn home">
                <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
            </a>
            <nav class="nav-links" aria-label="Main navigation">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="apply.php">Apply</a>
                <a class="nav-link active" href="companies.php" aria-current="page">Companies</a>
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

    <main class="companies-main">
        <section class="companies-hero" aria-labelledby="companies-title">
            <h1 id="companies-title">Our companies</h1>
            <p>Explore organizations working across education, wellness, technology, and community initiatives.</p>
        </section>

        <section class="container company-directory company-opportunities" aria-labelledby="company-opportunities-title">
            <h2 id="company-opportunities-title">Company opportunities</h2>
            <div class="company-opportunities-table-wrap">
                <table class="company-opportunities-table" aria-label="Company opportunities">
                    <thead>
                        <tr>
                            <th scope="col">Company</th>
                            <th scope="col">Opportunity / details</th>
                            <th scope="col">Company link</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($companyOpportunities as $opportunity): ?>
                            <tr>
                                <th scope="row"><?= $escape($opportunity['name']) ?></th>
                                <td><?= $escape($opportunity['details']) ?></td>
                                <td>
                                    <?php if (!empty($opportunity['link'])): ?>
                                        <a class="company-link" href="<?= $escape($opportunity['link']) ?>" target="_blank" rel="noopener noreferrer">
                                            Visit website <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="company-link-unavailable">Not available</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="site-footer companies-footer">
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