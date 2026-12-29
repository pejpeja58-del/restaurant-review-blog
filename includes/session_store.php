<?php

// Sesionet në MySQL: në hosting disku është i përkohshëm dhe faqja mund të ketë disa instanca.
class DbSessionStore implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $data = with_table(
            fn () => db_value('SELECT data FROM sessions WHERE id = ? AND updated_at > ?', [$id, $this->oldest()]),
            [$this, 'createTable']
        );

        return $data === false ? '' : (string) $data;
    }

    public function write(string $id, string $data): bool
    {
        // Vizitorët që vetëm shfletojnë nuk kanë çka të ruajnë. Pa këtë, çdo robot do ta mbushte databazën.
        if ($data === '') {
            return $this->destroy($id);
        }
        db_run(
            'INSERT INTO sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)',
            [$id, $data, time()]
        );

        return true;
    }

    public function destroy(string $id): bool
    {
        db_run('DELETE FROM sessions WHERE id = ?', [$id]);

        return true;
    }

    public function gc(int $max_lifetime): int
    {
        return db_run('DELETE FROM sessions WHERE updated_at < ?', [time() - $max_lifetime])->rowCount();
    }

    // Kërkohet nga session.use_strict_mode: ID-të që nuk i ka krijuar serveri refuzohen.
    public function validateId(string $id): bool
    {
        return with_table(
            fn () => db_value('SELECT 1 FROM sessions WHERE id = ? AND updated_at > ?', [$id, $this->oldest()]),
            [$this, 'createTable']
        ) !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function createTable(): void
    {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS sessions (
                id         VARCHAR(128) NOT NULL,
                data       MEDIUMBLOB   NOT NULL,
                updated_at INT UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                KEY idx_sessions_updated (updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    private function oldest(): int
    {
        return time() - (int) ini_get('session.gc_maxlifetime');
    }
}
