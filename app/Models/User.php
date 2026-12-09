<?php
declare(strict_types=1);

final class User
{
    public function __construct(private PDO $db) {}

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower($email)]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, phone, role, status, language, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $email, string $password, string $language): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (name, email, password_hash, language) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT), $language]);
        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $name, string $phone, string $language): void
    {
        $stmt = $this->db->prepare('UPDATE users SET name = ?, phone = ?, language = ? WHERE id = ?');
        $stmt->execute([$name, $phone ?: null, $language, $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function countByEmail(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([mb_strtolower($email)]);
        return (bool) $stmt->fetchColumn();
    }

    public function authenticate(string $email, string $password): array
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            password_verify($password, '$2y$10$abcdefghijklmnopqrstuu7CJxNB3n6Zx8rOXThP1iGE4lqk6u');
            return ['ok' => false, 'reason' => 'invalid'];
        }
        if (!empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time()) {
            return ['ok' => false, 'reason' => 'locked'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'reason' => 'suspended'];
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            $attempts = (int) $user['failed_login_attempts'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 15 * 60) : null;
            $stmt = $this->db->prepare('UPDATE users SET failed_login_attempts=?,locked_until=? WHERE id=?');
            $stmt->execute([$attempts >= 5 ? 0 : $attempts,$lockedUntil,$user['id']]);
            return ['ok' => false, 'reason' => 'invalid'];
        }
        $stmt = $this->db->prepare('UPDATE users SET failed_login_attempts=0,locked_until=NULL WHERE id=?');
        $stmt->execute([$user['id']]);
        return ['ok' => true, 'user' => $user];
    }

    public function recordAdminAction(?int $userId, string $action, string $entityType, ?int $entityId): void
    {
        $stmt = $this->db->prepare('INSERT INTO activity_logs (user_id,action,entity_type,entity_id,ip_address) VALUES (?,?,?,?,?)');
        $stmt->execute([$userId,$action,$entityType,$entityId,substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''),0,45)]);
    }

    public function all(int $page, string $query = ''): array
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $stmt = $this->db->prepare('SELECT id,name,email,role,status,created_at FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        $term = '%' . $query . '%';
        $stmt->execute([$term, $term]);
        return $stmt->fetchAll();
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare("UPDATE users SET status = ? WHERE id = ? AND role <> 'admin'");
        $stmt->execute([$status, $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function countSearch(string $query): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE name LIKE ? OR email LIKE ?');
        $term = '%' . $query . '%';
        $stmt->execute([$term,$term]);
        return (int) $stmt->fetchColumn();
    }

    public function rememberResetToken(int $id, string $tokenHash, string $expiresAt): void
    {
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?');
        $stmt->execute([$id]);
        $stmt = $this->db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$id, $tokenHash, $expiresAt]);
    }

    public function resetIsCoolingDown(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM password_resets WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function resetPassword(string $token, string $password): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() LIMIT 1 FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $userId = $stmt->fetchColumn();
            if (!$userId) {
                $this->db->commit();
                return false;
            }
            $this->updatePassword((int) $userId, $password);
            $delete = $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $delete->execute([$userId]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
