<?php
declare(strict_types=1);

final class ListingController
{
    public function __construct(private Property $properties, private Inquiry $inquiries, private PropertyService $propertyService) {}

    public function home(): void
    {
        $items = $this->properties->search([], 1, getCurrentLanguage(), current_user()['id'] ?? null);
        render('pages/home', ['title' => APP_NAME, 'properties' => array_slice($items, 0, 6)]);
    }

    public function index(): void
    {
        $filters = [
            'q' => mb_substr(trim(request_string($_GET, 'q')), 0, 100),
            'type' => request_string($_GET, 'type'),
            'kind' => request_string($_GET, 'kind'),
            'min_price' => request_string($_GET, 'min_price'),
            'max_price' => request_string($_GET, 'max_price'),
        ];
        $page = max(1, min(10000, request_int($_GET, 'p', 1)));
        $userId = current_user()['id'] ?? null;
        $properties = $this->properties->search($filters, $page, getCurrentLanguage(), $userId);
        $count = $this->properties->count($filters, getCurrentLanguage());
        render('pages/listings', [
            'title' => __('property.results'), 'properties' => $properties, 'filters' => $filters,
            'page' => $page, 'pageCount' => max(1, (int) ceil($count / 9)), 'count' => $count,
        ]);
    }

    public function show(): void
    {
        $property = $this->properties->find(request_int($_GET, 'id'), getCurrentLanguage(), current_user()['id'] ?? null);
        $viewer = current_user();
        if ($property && $property['status'] !== 'published' && $viewer) {
            $viewer = require_auth();
        }
        if (!$property || ($property['status'] !== 'published' && (int) $property['user_id'] !== (int) ($viewer['id'] ?? 0) && ($viewer['role'] ?? '') !== 'admin')) {
            http_response_code(404);
            render('errors/404', ['title' => __('error.404_title')]);
            return;
        }
        render('pages/property', ['title' => $property['display_title'], 'property' => $property]);
    }

    public function create(): void
    {
        $user = require_auth();
        $errors = [];
        $property = $this->formData();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->propertyService->validate($property);
            if (!$errors) {
                $id = $this->properties->create($property, (int) $user['id']);
                flash('success', __('form.property_saved'));
                redirect(page_url('property', ['id' => $id]));
            }
        }
        render('pages/property-form', ['title' => __('property.create'), 'property' => $property, 'errors' => $errors]);
    }

    public function edit(): void
    {
        $user = require_auth();
        $id = request_int($_GET, 'id');
        $existing = $this->properties->find($id, getCurrentLanguage(), (int) $user['id']);
        if (!$existing || ((int) $existing['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
            http_response_code(404);
            render('errors/404', ['title' => __('error.404_title')]);
            return;
        }
        $property = $_SERVER['REQUEST_METHOD'] === 'POST' ? $this->formData() : $existing;
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->propertyService->validate($property);
            if (!$errors) {
                $this->properties->update($id, $property, (int) $user['id'], $user['role'] === 'admin');
                flash('success', __('form.property_updated'));
                redirect(page_url('property', ['id' => $id]));
            }
        }
        render('pages/property-form', ['title' => __('property.edit'), 'property' => $property, 'errors' => $errors, 'id' => $id]);
    }

    public function delete(): void
    {
        $user = require_auth();
        $id = request_int($_POST, 'id');
        if ($this->properties->delete($id, (int) $user['id'], $user['role'] === 'admin')) {
            flash('success', __('form.property_deleted'));
        } else {
            flash('error', __('property.not_found'));
        }
        redirect(page_url('my-listings'));
    }

    public function myListings(): void
    {
        $user = require_auth();
        $page = max(1, min(10000, request_int($_GET, 'p', 1)));
        $filters = [];
        $properties = $this->properties->search($filters, $page, getCurrentLanguage(), (int) $user['id'], true);
        $count = $this->properties->count($filters, getCurrentLanguage(), (int) $user['id'], true);
        render('pages/my-listings', ['title' => __('property.my_listings'), 'properties' => $properties, 'page' => $page, 'pageCount' => max(1, (int) ceil($count / 9))]);
    }

    public function favorites(): void
    {
        $user = require_auth();
        render('pages/favorites', ['title' => __('account.favorites'), 'properties' => $this->properties->favorites((int) $user['id'], getCurrentLanguage())]);
    }

    public function favorite(): void
    {
        $user = require_auth();
        $id = request_int($_POST, 'property_id');
        $property = $this->properties->find($id, getCurrentLanguage(), (int) $user['id']);
        if ($property && $property['status'] === 'published') {
            $this->properties->toggleFavorite((int) $user['id'], $id);
            flash('success', __('js.saved'));
        }
        $returnTo = request_string($_POST, 'return_to');
        $path = (string) (parse_url($returnTo, PHP_URL_PATH) ?: '');
        redirect(str_starts_with($returnTo, '/') && !str_starts_with($returnTo, '//') && str_starts_with($path, APP_BASE_PATH . '/') ? $returnTo : page_url('listings'));
    }

    public function inquiry(): void
    {
        $id = request_int($_POST, 'property_id');
        $property = $this->properties->find($id, getCurrentLanguage());
        $name = input_string('name', 120);
        $email = input_string('email', 190);
        $phone = input_string('phone', 30);
        $message = input_string('message', 3000);
        if (!$property || $property['status'] !== 'published' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $message === '') {
            flash('error', __('form.inquiry_error'));
            redirect(page_url('property', ['id' => $id]));
        }
        $this->inquiries->create($id, current_user()['id'] ?? null, $name, $email, $phone, $message);
        flash('success', __('inquiry.sent'));
        redirect(page_url('property', ['id' => $id]));
    }

    private function formData(): array
    {
        $price = trim(request_string($_POST, 'price'));
        $area = trim(request_string($_POST, 'area'));
        $bedrooms = trim(request_string($_POST, 'bedrooms') ?: '0');
        $bathrooms = trim(request_string($_POST, 'bathrooms') ?: '0');
        return [
            'title' => input_string('title', 180), 'description' => input_string('description', 10000),
            'source_language' => getCurrentLanguage(),
            'listing_type' => request_string($_POST, 'listing_type'),
            'property_type' => request_string($_POST, 'property_type'),
            'price' => $price === '' ? null : (ctype_digit($price) ? (int) $price : -1),
            'area' => preg_match('/^\d+(?:\.\d{1,2})?$/', $area) ? (float) $area : 0,
            'bedrooms' => ctype_digit($bedrooms) ? (int) $bedrooms : -1,
            'bathrooms' => ctype_digit($bathrooms) ? (int) $bathrooms : -1,
            'address' => input_string('address', 255), 'city' => input_string('city', 100),
            'image_url' => input_string('image_url', 500),
        ];
    }

}
