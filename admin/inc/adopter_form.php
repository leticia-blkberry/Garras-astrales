<?php
function adopter_from_post(array &$errors, string $prefix = ''): array {
    $g = fn($k, $m) => post($prefix . $k, $m);
    $d = [
        'first_name' => $g('first_name', 100), 'last_name' => $g('last_name', 100),
        'email' => strtolower($g('email', 190)), 'phone' => $g('phone', 50),
        'address' => $g('address', 255), 'city' => $g('city', 100), 'state' => $g('state', 50), 'zip' => $g('zip', 20),
        'notes' => $g('notes', 10000),
    ];
    if ($d['first_name'] === '' || $d['last_name'] === '') $errors[] = 'Enter the adopter’s first and last name.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Check the adopter’s email address.';
    return $d;
}

function adopter_fields(array $a, string $prefix = ''): string {
    $f = fn($label, $k, $type = 'text', $opt = []) => field($label, $prefix . $k, $a[$k] ?? '', $type, $opt);
    return '<div class="a-fields">'
        . $f('First name', 'first_name', 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'off'])
        . $f('Last name', 'last_name', 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'off'])
        . $f('Email', 'email', 'email', ['maxlength' => 190, 'autocomplete' => 'off'])
        . $f('Phone', 'phone', 'tel', ['maxlength' => 50, 'autocomplete' => 'off'])
        . $f('Street address', 'address', 'text', ['maxlength' => 255, 'autocomplete' => 'off'])
        . $f('City', 'city', 'text', ['maxlength' => 100, 'autocomplete' => 'off'])
        . $f('State', 'state', 'text', ['maxlength' => 50, 'autocomplete' => 'off'])
        . $f('ZIP code', 'zip', 'text', ['maxlength' => 20, 'autocomplete' => 'off', 'inputmode' => 'numeric'])
        . $f('Notes', 'notes', 'textarea', ['rows' => 3])
        . '</div>';
}
