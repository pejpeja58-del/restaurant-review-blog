<?php
// Kopjoje këtë skedar si config.php dhe plotëso vlerat e serverit tënd.
// Në XAMPP dhe Laragon lëri kështu: root pa fjalëkalim.
// Në hosting (p.sh. Wasmer) variablat DB_HOST, DB_PORT, DB_NAME, DB_USERNAME dhe
// DB_PASSWORD i vendos vetë serveri dhe kanë përparësi ndaj vlerave këtu.
$env = static function (string $key, string $default): string {
    $value = getenv($key);

    return ($value === false || $value === '') ? $default : $value;
};
$hosted = getenv('DB_HOST') !== false && getenv('DB_HOST') !== '';

return [
    'db_host' => $env('DB_HOST', 'localhost'),
    'db_port' => $env('DB_PORT', '3306'),
    'db_name' => $env('DB_NAME', 'restaurant_review_db'),
    'db_user' => $env('DB_USERNAME', 'root'),
    'db_pass' => $env('DB_PASSWORD', ''),

    // Në hosting: lidhje e koduar, dhe sesionet e fotot e reja ruhen në MySQL,
    // sepse disku i serverit zbrazet me çdo deploy.
    'hosted'  => $hosted ? '1' : '',

    // Çelësi për hyrjen e parë të adminit në hosting (së paku 16 shenja). Vendose si "secret"
    // ADMIN_KEY te Wasmer, jo këtu ose në GitHub. Pasi krijon linkun tënd te paneli → Siguria,
    // kjo vlerë nuk pranohet më. Ndërroje vetëm nëse e humb linkun.
    'admin_key' => $env('ADMIN_KEY', ''),

    // Email-i publik i kontaktit te faqet ligjore (opsionale).
    'contact_email' => $env('CONTACT_EMAIL', ''),

    'site_name' => $env('SITE_NAME', 'Sofra'),
];
