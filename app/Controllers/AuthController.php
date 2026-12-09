<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private User $users) {}

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = input_string('email', 190);
            $result = $this->users->authenticate($email, request_string($_POST, 'password'));
            if (!$result['ok']) {
                flash('error', $result['reason'] === 'suspended' ? __('auth.account_suspended') : __('auth.invalid_credentials'));
                redirect(page_url('login'));
            }
            session_regenerate_id(true);
            $user = $result['user'];
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'language' => $user['language'],
            ];
            if (empty($_SESSION['language_explicit'])) {
                setLanguage((string) $user['language'], false);
            }
            flash('success', __('auth.login_title'));
            redirect(page_url('account'));
        }
        render('auth/login', ['title' => __('auth.login_title')]);
    }

    public function register(): void
    {
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = input_string('name', 120);
            $email = input_string('email', 190);
            $password = request_string($_POST, 'password');
            $confirmation = request_string($_POST, 'password_confirmation');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = __('form.required');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = __('form.invalid_email');
            }
            if (strlen($password) < 10) {
                $errors[] = __('form.password_length');
            }
            if ($password !== $confirmation) {
                $errors[] = __('auth.password_mismatch');
            }
            if ($this->users->countByEmail($email)) {
                $errors[] = __('auth.email_exists');
            }
            if (!$errors) {
                try {
                    $this->users->create($name, $email, $password, getCurrentLanguage());
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $errors[] = __('auth.email_exists');
                    render('auth/register', ['title' => __('auth.register_title'), 'errors' => $errors]);
                    return;
                }
                flash('success', __('auth.register_success'));
                redirect(page_url('login'));
            }
        }
        render('auth/register', ['title' => __('auth.register_title'), 'errors' => $errors]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect(page_url('home'));
    }

    public function forgot(): void
    {
        $devLink = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = input_string('email', 190);
            $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->users->findByEmail($email) : null;
            if ($user && !$this->users->resetIsCoolingDown((int) $user['id'])) {
                $token = bin2hex(random_bytes(32));
                $this->users->rememberResetToken((int) $user['id'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 3600));
                if (is_local_development_request()) {
                    $devLink = page_url('reset', ['token' => $token]);
                    $_SESSION['dev_reset_link'] = $devLink;
                } elseif (SmtpMailer::isConfigured()) {
                    try {
                        if (APP_URL === '') {
                            throw new RuntimeException('APP_URL must be configured before production reset emails can be sent.');
                        }
                        $resetUrl = absolute_url(page_url('reset', ['token' => $token]));
                        (new SmtpMailer())->send($email, APP_NAME . ' - ' . __('auth.reset_title'), __('email.password_reset', ['link' => $resetUrl]));
                    } catch (Throwable $exception) {
                        error_log('Password reset email delivery failed: ' . $exception->getMessage());
                    }
                } else {
                    error_log('Password reset email delivery skipped: SMTP is not configured.');
                }
            }
            flash('success', __('auth.reset_sent'));
            render('auth/forgot', ['title' => __('auth.forgot_title'), 'devLink' => $devLink ?? $_SESSION['dev_reset_link'] ?? null]);
            unset($_SESSION['dev_reset_link']);
            return;
        }
        render('auth/forgot', ['title' => __('auth.forgot_title'), 'devLink' => null]);
    }

    public function reset(): void
    {
        $token = request_string($_GET, 'token');
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = request_string($_POST, 'token');
            $password = request_string($_POST, 'password');
            if (strlen($password) < 10) {
                $errors[] = __('form.password_length');
            } elseif ($password !== request_string($_POST, 'password_confirmation')) {
                $errors[] = __('auth.password_mismatch');
            } elseif (!$this->users->resetPassword($token, $password)) {
                $errors[] = __('auth.reset_invalid');
            } else {
                flash('success', __('auth.password_changed'));
                redirect(page_url('login'));
            }
        }
        render('auth/reset', ['title' => __('auth.reset_title'), 'token' => $token, 'errors' => $errors]);
    }
}
