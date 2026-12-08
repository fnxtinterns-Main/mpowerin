<?php

function applyEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
    $experienceMinimum = $job['experience_min'] ?? null;
    $experienceMaximum = $job['experience_max'] ?? null;
    ?>
    <article class="apply-job-card <?= applyEscape($extraClass) ?>">
        <div class="apply-job-card-top">
            <span class="apply-company-mark" aria-hidden="true"><?= applyEscape(strtoupper(substr((string) ($job['company_name'] ?? 'M'), 0, 1))) ?></span>
            <div class="apply-job-company">
                <p><?= applyEscape(($job['company_name'] ?? '') ?: 'Company') ?></p>
                <span><?= applyEscape(($job['location'] ?? '') ?: 'Location not specified') ?></span>
            </div>
            <?php if (!empty($job['is_featured'])): ?>
                <span class="apply-featured-tag">Featured</span>
            <?php endif; ?>
        </div>
        <h3><?= applyEscape($job['title'] ?? '') ?></h3>
        <?php if ($reason !== ''): ?>
            <p class="apply-job-reason"><?= applyEscape($reason) ?></p>
        <?php endif; ?>
        <p class="apply-job-salary"><?= applyEscape(applySalaryLabel($job)) ?></p>
        <div class="apply-job-tags">
            <?php if (!empty($job['job_type'])): ?><span><?= applyEscape($job['job_type']) ?></span><?php endif; ?>
            <?php if (!empty($job['work_mode'])): ?><span><?= applyEscape($job['work_mode']) ?></span><?php endif; ?>
            <?php if ($experienceMinimum !== null || $experienceMaximum !== null): ?>
                <span>
                    <?php if ($experienceMinimum !== null && $experienceMaximum !== null): ?>
                        <?= applyEscape($experienceMinimum) ?>–<?= applyEscape($experienceMaximum) ?> yrs experience
                    <?php elseif ($experienceMinimum !== null): ?>
                        <?= applyEscape($experienceMinimum) ?>+ yrs experience
                    <?php else: ?>
                        Up to <?= applyEscape($experienceMaximum) ?> yrs experience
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
