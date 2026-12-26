<?php

final class MysqliSessionHandler implements SessionHandlerInterface
{
    public function __construct(
        private readonly mysqli $connection,
        private readonly int $lifetime
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->connection->prepare(
            'SELECT session_data FROM app_sessions WHERE session_id = ? AND expires_at > ? LIMIT 1'
        );
        $now = time();
        $stmt->bind_param('si', $id, $now);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? (string) $row['session_data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        $expiresAt = time() + $this->lifetime;
        $stmt = $this->connection->prepare(
            'INSERT INTO app_sessions (session_id, session_data, expires_at)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires_at = VALUES(expires_at)'
        );
        $stmt->bind_param('ssi', $id, $data, $expiresAt);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->connection->prepare('DELETE FROM app_sessions WHERE session_id = ?');
        $stmt->bind_param('s', $id);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->connection->prepare('DELETE FROM app_sessions WHERE expires_at <= ?');
        $now = time();
        $stmt->bind_param('i', $now);
        $success = $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();

        return $success ? $deleted : false;
    }
}
