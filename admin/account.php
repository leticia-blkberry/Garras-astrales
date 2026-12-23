<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row = q('SELECT pass_hash FROM users WHERE id = ?', [$u['id']])->fetch();
    $cur = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['new'] ?? '');
    if (!password_verify($cur, $row['pass_hash'])) $errors[] = 'Your current password is not correct.';
    if (strlen($new) < 12) $errors[] = 'Use a new password of at least 12 characters.';
    if ($new !== (string) ($_POST['new2'] ?? '')) $errors[] = 'The new passwords do not match.';
    if (!$errors) {
        q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('Your password was changed.');
        redirect('account.php');
    }
}
page_head('My account', $u, 'account.php');
echo '<div class="a-narrow"><h1>My account</h1><p>' . h($u['name']) . ' · ' . h($u['email']) . ' · ' . ($u['role'] === 'admin' ? 'Administrator' : 'Volunteer') . '</p>';
echo '<h2>Change password</h2>';
if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
echo '<form method="post" class="a-card a-form">' . csrf_field();
echo field('Current password', 'current', '', 'password', ['required' => true, 'autocomplete' => 'current-password']);
echo field('New password', 'new', '', 'password', ['required' => true, 'autocomplete' => 'new-password', 'hint' => 'At least 12 characters.']);
echo field('Repeat new password', 'new2', '', 'password', ['required' => true, 'autocomplete' => 'new-password']);
echo '<div class="a-actions"><button class="a-btn" type="submit">Change password</button></div></form></div>';
page_foot();
