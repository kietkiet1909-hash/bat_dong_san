<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public static function requireUser(): array
    {
        $user = current_user();
        if (!$user) {
            flash('error', __('auth.login_required'));
            redirect(page_url('login'));
        }
        $stmt = db()->prepare('SELECT role,status FROM users WHERE id=? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $account = $stmt->fetch();
        if (!$account || $account['status'] !== 'active') {
            unset($_SESSION['user']);
            flash('error', __('auth.account_suspended'));
            redirect(page_url('login'));
        }
        $_SESSION['user']['role'] = $account['role'];
        $user['role'] = $account['role'];
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if (($user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            render('errors/403');
            exit;
        }
        return $user;
    }
}
