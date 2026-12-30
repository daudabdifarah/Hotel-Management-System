<?php
/** STAFF: input + validation. */
require_once __DIR__ . '/../config/functions.php';

function staff_input(): array
{
    return ['full_name' => post('full_name'), 'sex' => post('sex'), 'phone' => post('phone'), 'email' => post('email'),
            'position' => post('position'), 'salary' => post('salary'), 'hire_date' => post('hire_date')];
}

function valid_date(string $v): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

function validate_staff(array $d, string $oldDate = ''): array
{
    $err = [];
    if (!valid_name($d['full_name'])) $err['full_name'] = 'Enter a valid name (letters only, 2-100 characters).';
    if (!in_array($d['sex'], ['Male', 'Female'], true)) $err['sex'] = 'Choose Male or Female.';
    if (!valid_phone($d['phone'])) $err['phone'] = 'Enter a valid phone number.';
    if ($d['email'] !== '' && (!valid_email($d['email']) || strlen($d['email']) > 100)) $err['email'] = 'Enter a valid email address.';
    if (str_len($d['position']) > 50) $err['position'] = 'Position is too long (max 50 characters).';
    if ($d['salary'] !== '' && (!is_numeric($d['salary']) || (float)$d['salary'] < 0 || (float)$d['salary'] > 99999999.99)) $err['salary'] = 'Enter a valid salary.';
    if ($d['hire_date'] !== '' && !valid_date($d['hire_date'])) $err['hire_date'] = 'Enter a valid date.';
    elseif ($d['hire_date'] !== $oldDate && $d['hire_date'] < date('Y-m-d')) $err['hire_date'] = 'Hire date cannot be in the past.';
    return $err;
}

function staff_positions(): array
{
    global $conn;
    return array_column($conn->query('SELECT DISTINCT position FROM staff WHERE position IS NOT NULL ORDER BY position')->fetch_all(MYSQLI_ASSOC), 'position');
}
