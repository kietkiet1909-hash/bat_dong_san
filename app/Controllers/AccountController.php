<?php
declare(strict_types=1);

final class AccountController
{
    public function __construct(private User $users, private Property $properties, private Inquiry $inquiries) {}

    public function dashboard(): void
    {
        $user = require_auth();
        render('account/dashboard', [
            'title' => __('account.dashboard'),
            'listingItems' => $this->properties->search([], 1, getCurrentLanguage(), (int) $user['id'], true),
            'inquiryItems' => $this->inquiries->forOwner((int) $user['id']),
        ]);
    }

    public function profile(): void
    {
        $user = require_auth();
        $profile = $this->users->find((int) $user['id']);
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = input_string('name', 120);
            $phone = input_string('phone', 30);
            $language = request_string($_POST, 'language') ?: 'vi';
            if ($name === '' || !isset(getAvailableLanguages()[$language])) {
                $errors[] = __('form.required');
            } else {
                $this->users->updateProfile((int) $user['id'], $name, $phone, $language);
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['language'] = $language;
                setLanguage($language);
                flash('success', __('account.profile_saved'));
                redirect(page_url('profile'));
            }
        }
        render('account/profile', ['title' => __('account.profile'), 'profile' => $profile, 'errors' => $errors]);
    }

    public function password(): void
    {
        $user = require_auth();
        $profile = $this->users->findByEmail((string) $user['email']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !password_verify(request_string($_POST, 'current_password'), (string) $profile['password_hash'])) {
            flash('error', __('account.password_wrong'));
            redirect(page_url('profile'));
        }
        $password = request_string($_POST, 'new_password');
        if (strlen($password) < 10 || $password !== request_string($_POST, 'password_confirmation')) {
            flash('error', strlen($password) < 10 ? __('form.password_length') : __('auth.password_mismatch'));
            redirect(page_url('profile'));
        }
        $this->users->updatePassword((int) $user['id'], $password);
        session_regenerate_id(true);
        flash('success', __('account.password_saved'));
        redirect(page_url('profile'));
    }

    public function inquiries(): void
    {
        $user = require_auth();
        render('account/inquiries', ['title' => __('inquiry.inbox'), 'inquiries' => $this->inquiries->forOwner((int) $user['id'])]);
    }
}
