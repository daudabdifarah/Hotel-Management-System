<?php
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/crud.php';   // $conn, clean(), getRow()
/** CUSTOMERS: input + validation. */
require_once __DIR__ . '/../config/functions.php';

function customer_input(): array
{
    return ['full_name' => post('full_name'), 'sex' => post('sex'), 'phone' => post('phone'), 'email' => post('email'), 'address' => post('address')];
}

function validate_customer(array $d, ?int $ignoreId = null): array
{
    $err = [];
    if (!valid_name($d['full_name'])) $err['full_name'] = 'Enter a valid name (letters only, 2-100 characters).';
    if (!in_array($d['sex'], ['Male', 'Female'], true)) $err['sex'] = 'Choose Male or Female.';
    if (!valid_phone($d['phone'])) $err['phone'] = 'Enter a valid phone number.';
    if ($d['email'] !== '' && (!valid_email($d['email']) || strlen($d['email']) > 100)) $err['email'] = 'Enter a valid email address.';
    if (str_len($d['address']) > 255) $err['address'] = 'Address is too long (max 255 characters).';
    if (!isset($err['email']) && $d['email'] !== '') {
        global $conn;
        $email = clean($conn, $d['email']);
        $same = $conn->query("SELECT id FROM customers WHERE email = '$email' AND id <> " . (int)$ignoreId);
        if ($same->num_rows > 0) $err['email'] = 'Another customer already uses this email.';
    }
    return $err;
}
