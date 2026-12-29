<?php

// Hyrja e adminit në hosting bëhet me një link që mban një çelës të rastësishëm.
// Në databazë ruhet vetëm hash-i i çelësit, prandaj linkun nuk e tregon as databaza, as serveri.
//
// ADMIN_KEY te serveri shërben vetëm për hyrjen e parë, ose kur humbet linku. Sapo krijohet
// një link i ri te paneli, vlera e atëhershme e ADMIN_KEY nuk pranohet më.

const ADMIN_LOG_DAYS = 90;

function create_admin_tables(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS admin_links (
            token_hash CHAR(64)         NOT NULL,
            active     TINYINT UNSIGNED NOT NULL,
            created_at INT UNSIGNED     NOT NULL,
            PRIMARY KEY (token_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    db()->exec(
        'CREATE TABLE IF NOT EXISTS admin_log (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event      VARCHAR(20)  NOT NULL,
            device     VARCHAR(80)  NOT NULL,
            hits       INT UNSIGNED NOT NULL DEFAULT 1,
            created_at INT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_admin_log_event (event, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function admin_key_is_set(): bool
{
    return strlen(config('admin_key')) >= 16;
}

function admin_key_matches($sent): bool
{
    return admin_key_is_set() && is_string($sent) && hash_equals(config('admin_key'), trim($sent));
}

// A e hap panelin çelësi me këtë hash: si link i krijuar te paneli, ose si ADMIN_KEY ende i pandërruar?
function admin_secret_active(string $hash, bool $allowKey = true): bool
{
    $link = with_table(
        fn () => db_one('SELECT active FROM admin_links WHERE token_hash = ?', [$hash]),
        'create_admin_tables'
    );
    if ($link !== null) {
        return (int) $link['active'] === 1;
    }

    return $allowKey && admin_key_is_set() && hash_equals(hash('sha256', config('admin_key')), $hash);
}

// Kthen hash-in e çelësit kur ai e hap panelin, ndryshe null.
function admin_secret_hash($sent, bool $allowKey = true): ?string
{
    if (!is_string($sent) || trim($sent) === '' || strlen($sent) > 300) {
        return null;
    }
    $hash = hash('sha256', trim($sent));

    return admin_secret_active($hash, $allowKey) ? $hash : null;
}

function confirm_admin(string $hash): void
{
    $_SESSION['admin_secret'] = $hash;
}

// Kontrollohet në çdo kërkesë: kur ndërrohet linku, hyrjet e vjetra mbyllen menjëherë.
// Në kompjuterin lokal admini hyn me email dhe fjalëkalim, pa link.
function admin_confirmed(): bool
{
    if (!is_hosted()) {
        return true;
    }
    $hash = (string) ($_SESSION['admin_secret'] ?? '');

    return $hash !== '' && admin_secret_active($hash);
}

// Linku i tanishëm i krijuar te paneli; null derisa përdoret ende ADMIN_KEY.
function current_admin_link(): ?array
{
    return db_one('SELECT created_at FROM admin_links WHERE token_hash = ? AND active = 1', [
        (string) ($_SESSION['admin_secret'] ?? ''),
    ]);
}

// Krijon çelës të ri, e shfuqizon të vjetrin dhe i mbyll të gjitha hyrjet tjera të adminit.
// Çelësi kthehet vetëm këtu, një herë.
function create_admin_link(): string
{
    $token = bin2hex(random_bytes(24));
    $hash = hash('sha256', $token);

    db()->beginTransaction();
    try {
        db_run('DELETE FROM admin_links WHERE active = 1');
        if (admin_key_is_set()) {
            db_run(
                'INSERT INTO admin_links (token_hash, active, created_at) VALUES (?, 0, ?)
                 ON DUPLICATE KEY UPDATE active = 0',
                [hash('sha256', config('admin_key')), time()]
            );
        }
        db_run('INSERT INTO admin_links (token_hash, active, created_at) VALUES (?, 1, ?)', [$hash, time()]);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }

    session_regenerate_id(true);
    confirm_admin($hash);
    // Token i ri CSRF: rifreskimi i faqes nuk e dërgon dot formularin sërish dhe nuk e prish linkun e ri.
    unset($_SESSION['csrf_token']);
    log_admin_event('new_link');

    return $token;
}

function log_admin_event(string $event): void
{
    $now = time();

    // Provat e gabuara numërohen bashkë për çdo orë, që një sulm të mos e mbushë regjistrin.
    if ($event === 'failed') {
        $updated = with_table(
            fn () => db_run(
                "UPDATE admin_log SET hits = hits + 1 WHERE event = 'failed' AND created_at > ? ORDER BY id DESC LIMIT 1",
                [$now - 3600]
            )->rowCount(),
            'create_admin_tables'
        );
        if ($updated > 0) {
            return;
        }
    }

    with_table(
        fn () => db_run(
            'INSERT INTO admin_log (event, device, created_at) VALUES (?, ?, ?)',
            [$event, device_name((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), $now]
        ),
        'create_admin_tables'
    );
    db_run('DELETE FROM admin_log WHERE created_at < ?', [$now - ADMIN_LOG_DAYS * 86400]);
}

// "Safari në iPhone": mjafton për ta njohur pajisjen, pa ruajtur adresën IP.
function device_name(string $agent): string
{
    $find = function (array $names) use ($agent): string {
        foreach ($names as $needle => $name) {
            if (str_contains($agent, $needle)) {
                return $name;
            }
        }

        return '';
    };
    $browser = $find([
        'Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'FxiOS' => 'Firefox',
        'Firefox/' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari',
    ]) ?: 'Shfletues i panjohur';
    $system = $find([
        'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android',
        'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux',
    ]);

    return $system === '' ? $browser : $browser . ' në ' . $system;
}
