<?php

const LEGAL_UPDATED = '29.12.2026';

function legal_header(string $title, string $intro): void
{
    page_header($title);
    echo '<main id="main" class="wrap narrow page"><article class="legal">'
        . '<h1>' . e($title) . '</h1>'
        . '<p class="muted">Përditësuar më ' . LEGAL_UPDATED . '</p>'
        . '<p>' . e($intro) . '</p>';
}

function legal_footer(): void
{
    echo '</article></main>';
    page_footer();
}

// Email-i i kontaktit vendoset te Wasmer si CONTACT_EMAIL; pa të përdoret faqja e projektit në GitHub.
function legal_contact(): string
{
    $email = config('contact_email');
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return '<a href="mailto:' . e($email) . '">' . e($email) . '</a>';
    }

    return '<a href="https://github.com/bllaxxblla122-code/restaurant-review-blog/issues" rel="noopener">faqja e projektit në GitHub</a>'
        . ' (mesazhet aty janë publike, prandaj mos shkruaj të dhëna personale)';
}
