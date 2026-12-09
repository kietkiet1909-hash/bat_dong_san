<?php
declare(strict_types=1);

final class PropertyService
{
    public function validate(array $data): array
    {
        $errors = [];
        if ($data['title'] === '' || $data['description'] === '' || $data['address'] === '' || $data['city'] === '') {
            $errors[] = __('form.required');
        }
        if (!in_array($data['listing_type'], ['sale','rent'], true) || !in_array($data['property_type'], ['apartment','house','land','villa','commercial'], true)) {
            $errors[] = __('form.required');
        }
        if (($data['price'] !== null && $data['price'] < 0) || $data['area'] <= 0 || $data['area'] > 1_000_000 ||
            $data['bedrooms'] < 0 || $data['bedrooms'] > 50 || $data['bathrooms'] < 0 || $data['bathrooms'] > 50) {
            $errors[] = __('form.required');
        }
        if ($data['image_url'] !== '' && (!filter_var($data['image_url'], FILTER_VALIDATE_URL) || !str_starts_with(strtolower($data['image_url']), 'https://'))) {
            $errors[] = __('form.required');
        }
        return array_values(array_unique($errors));
    }
}
