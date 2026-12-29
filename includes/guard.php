<?php

const MAX_ATTEMPTS = 8;
const MAX_KEY_ATTEMPTS = 60;
const ATTEMPT_WINDOW = 15 * 60;
const ATTEMPT_KEEP = 60 * 60;
const MAX_REGISTRATIONS = 100; // në orë, për krejt faqen

// Fjalëkalimet që provohen të parat kur dikush tenton të hyjë në llogari të huaja.
const COMMON_PASSWORDS = [
    '12345678', '123456789', '1234567890', '0123456789', '87654321', '987654321', '123123123', '12341234',
    '11223344', '1q2w3e4r', '1q2w3e4r5t', '1qaz2wsx', 'q1w2e3r4', 'qwertyui', 'qwertyuiop', 'qwerty12', 'qwerty123',
    'asdfghjk', 'asdfghjkl', 'zxcvbnm1', 'abcdefgh', 'abc12345', 'abcd1234', 'a1b2c3d4', 'password', 'password1',
    'password12', 'password123', 'passw0rd', 'p@ssw0rd', 'iloveyou', 'iloveyou1', 'sunshine', 'princess', 'football',
    'football1', 'baseball', 'superman', 'batman123', 'pokemon1', 'trustno1', 'welcome1', 'welcome123', 'letmein1',
    'monkey123', 'dragon123', 'master123', 'michael1', 'charlie1', 'admin123', 'admin123!', 'admin1234',
    'administrator', 'user1234', 'user123!', 'test1234', 'changeme', 'secret123',
    'fjalekalim', 'fjalekalimi', 'fjalekalim1', 'fjalekalimi1', 'fjalekalim123', 'fjalekalimi123',
    'shqiperia', 'shqiperia1', 'shqipe123', 'shqiponja', 'shqiponja1', 'kosova123', 'kosova1234', 'kosova2008',
    'prishtina', 'prishtina1', 'prizreni', 'prizren1', 'gjakova1', 'ferizaji', 'mitrovica', 'dardania', 'tirana123',
];

function attempts_table(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS login_attempts (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject      CHAR(64)     NOT NULL,
            attempted_at INT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_attempts_subject (subject, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function too_many_attempts(string $subject, int $max = MAX_ATTEMPTS, int $window = ATTEMPT_WINDOW): bool
{
    return (int) with_table(
        fn () => db_value(
            'SELECT COUNT(*) FROM login_attempts WHERE subject = ? AND attempted_at > ?',
            [hash('sha256', $subject), time() - $window]
        ),
        'attempts_table'
    ) >= $max;
}

function record_attempt(string $subject): void
{
    with_table(
        fn () => db_run('DELETE FROM login_attempts WHERE attempted_at <= ?', [time() - ATTEMPT_KEEP]),
        'attempts_table'
    );
    db_run('INSERT INTO login_attempts (subject, attempted_at) VALUES (?, ?)', [hash('sha256', $subject), time()]);
}

function clear_attempts(string $subject): void
{
    with_table(
        fn () => db_run('DELETE FROM login_attempts WHERE subject = ?', [hash('sha256', $subject)]),
        'attempts_table'
    );
}

// Kontrollon fjalëkalimin. Kur llogaria nuk ekziston, bëhet e njëjta punë me një hash të rremë,
// që koha e përgjigjes të mos tregojë cilat email-a janë të regjistruara.
function password_matches(string $password, ?string $hash): bool
{
    $decoy = '$2y$10$H626CqZoIvu2eQZjN0UuiObGPXaNNjiYqSa6fHsjMiz3vnKzorC/q';

    return password_verify($password, $hash ?? $decoy) && $hash !== null;
}

// Kthen arsyen pse fjalëkalimi nuk pranohet, ose null kur është në rregull.
function password_problem(string $password, string $confirm, string $email = '', string $name = ''): ?string
{
    if (mb_strlen($password) < 8) {
        return 'Fjalëkalimi duhet të ketë së paku 8 shenja.';
    }
    if (strlen($password) > 72) {
        return 'Fjalëkalimi është shumë i gjatë (deri në 72 shenja).';
    }
    if ($password !== $confirm) {
        return 'Dy fjalëkalimet nuk janë të njëjta.';
    }

    $plain = mb_strtolower($password);
    $personal = [mb_strtolower($email), mb_strtolower((string) strstr($email, '@', true)), str_replace(' ', '', mb_strtolower($name))];
    if (in_array($plain, COMMON_PASSWORDS, true) || in_array($plain, $personal, true)
        || count(array_unique(mb_str_split($plain))) < 4) {
        return 'Ky fjalëkalim gjendet lehtë. Zgjidh një tjetër, p.sh. tri ose katër fjalë pa lidhje mes tyre.';
    }

    return null;
}
