<?php
declare(strict_types=1);

function phone_limits(): array
{
    $min = max(4, min(15, (int) setting('phone_min_digits', '7')));
    $max = max($min, min(15, (int) setting('phone_max_digits', '15')));
    return [$min, $max];
}

/** Returns [clean values, errors by field]. The React form uses the same rules. */
function validate_contact(array $input): array
{
    $get = fn(string $k) => is_string($input[$k] ?? null) ? trim($input[$k]) : '';
    $data = ['name' => preg_replace('/\s+/u', ' ', $get('name')) ?? '', 'email' => $get('email'), 'phone' => $get('phone'), 'service' => $get('service'), 'message' => $get('message')];
    $errors = [];

    $length = mb_strlen($data['name']);
    if ($length === 0) {
        $errors['name'] = 'Please enter your name.';
    } elseif ($length < 2 || $length > 80) {
        $errors['name'] = 'Name must be 2 to 80 characters.';
    } elseif (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .'’-]*$/u", $data['name'])) {
        $errors['name'] = 'Name can contain letters only.';
    }

    if ($data['email'] === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (strlen($data['email']) > 160 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address, like name@example.com.';
    }

    [$min, $max] = phone_limits();
    if ($data['phone'] === '') {
        $errors['phone'] = 'Please enter your phone number.';
    } elseif (!preg_match('/^[0-9]+$/D', $data['phone'])) {
        $errors['phone'] = 'Phone number can contain digits only.';
    } elseif (strlen($data['phone']) < $min || strlen($data['phone']) > $max) {
        $errors['phone'] = $min === $max ? "Phone number must be exactly $min digits." : "Phone number must be $min to $max digits.";
    } elseif (preg_match('/^(\d)\1+$/', $data['phone'])) {
        $errors['phone'] = 'Please enter a real phone number.';
    }

    if ($data['service'] === '') {
        $errors['service'] = 'Please select a service.';
    } elseif (!q('SELECT 1 FROM services WHERE title = ? AND is_active = 1', [$data['service']])->fetchColumn()) {
        $errors['service'] = 'Please select a service from the list.';
    }

    $length = mb_strlen($data['message']);
    if ($length === 0) {
        $errors['message'] = 'Please enter your message.';
    } elseif ($length < 10 || $length > 1000) {
        $errors['message'] = 'Message must be 10 to 1000 characters.';
    }
    return [$data, $errors];
}
