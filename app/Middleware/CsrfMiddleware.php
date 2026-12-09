<?php
declare(strict_types=1);

final class CsrfMiddleware
{
    public static function verify(): void
    {
        $token = $_POST['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
            http_response_code(419);
            render('errors/419');
            exit;
        }
    }
}
