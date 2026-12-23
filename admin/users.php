<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();
require_admin($u);
$errors = [];
$new = ['name' => '', 'email' => '', 'role' => 'volunteer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $target = (int) ($_POST['user'] ?? 0);
    if ($action === 'add') {
        $new = ['name' => post('name', 100), 'email' => strtolower(post('email', 190)), 'role' => ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'volunteer'];
        $pass = (string) ($_POST['password'] ?? '');
        if ($new['name'] === '') $errors[] = 'Enter their name.';
        if (!filter_var($new['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        elseif (q('SELECT 1 FROM users WHERE email = ?', [$new['email']])->fetchColumn()) $errors[] = 'Someone already uses that email.';
        if (strlen($pass) < 12) $errors[] = 'Use a temporary password of at least 12 characters.';
        if (!$errors) {
            q('INSERT INTO users (name, email, pass_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)', [$new['name'], $new['email'], password_hash($pass, PASSWORD_DEFAULT), $new['role'], now()]);
            flash($new['name'] . ' can now sign in. Share the temporary password with them privately, and ask them to change it.');
            redirect('users.php');
        }
    } elseif ($target && $target !== (int) $u['id']) {
        if ($action === 'toggle') { q('UPDATE users SET active = 1 - active WHERE id = ?', [$target]); flash('Access updated.'); }
        if ($action === 'role') { q('UPDATE users SET role = CASE WHEN role = ? THEN ? ELSE ? END WHERE id = ?', ['admin', 'volunteer', 'admin', $target]); flash('Role updated.'); }
        if ($action === 'reset') {
            $pass = (string) ($_POST['password'] ?? '');
            if (strlen($pass) < 12) flash('Use a temporary password of at least 12 characters.', 'error');
            else { q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $target]); flash('Password reset. Share it with them privately.'); }
        }
        redirect('users.php');
    } else {
        flash('You cannot change your own access here. Use My account instead.', 'error');
        redirect('users.php');
    }
}

$users = q('SELECT id, name, email, role, active, last_login FROM users ORDER BY active DESC, name')->fetchAll();
page_head('Team', $u, 'users.php');
echo '<h1>Team</h1><p>Administrators can add volunteers, reset passwords, download spreadsheets and delete records. Volunteers can add and edit cats, adopters and adoptions.</p>';
echo '<div class="a-table-wrap"><table class="a-table"><caption class="sr-only">Team members</caption><thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Access</th><th scope="col">Last sign in</th><th scope="col">Actions</th></tr></thead><tbody>';
foreach ($users as $r) {
    $me = (int) $r['id'] === (int) $u['id'];
    echo '<tr><th scope="row">' . h($r['name']) . '<br><span class="a-muted">' . h($r['email']) . '</span></th><td>' . ($r['role'] === 'admin' ? 'Administrator' : 'Volunteer') . '</td>';
    echo '<td>' . ($r['active'] ? 'Active' : '<span class="a-badge a-badge--passed">Turned off</span>') . '</td><td>' . ($r['last_login'] ? h(fmt_date($r['last_login'])) : '<span class="a-muted">Never</span>') . '</td><td>';
    if ($me) echo '<span class="a-muted">This is you</span>';
    else {
        $hid = csrf_field() . '<input type="hidden" name="user" value="' . (int) $r['id'] . '">';
        $who = '<span class="sr-only"> for ' . h($r['name']) . '</span>';
        echo '<div class="a-row-actions">';
        echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="role"><button class="a-link-btn" type="submit">' . ($r['role'] === 'admin' ? 'Make volunteer' : 'Make administrator') . $who . '</button></form>';
        echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="toggle"><button class="a-link-btn' . ($r['active'] ? ' a-danger' : '') . '" type="submit">' . ($r['active'] ? 'Turn off access' : 'Turn on access') . $who . '</button></form>';
        echo '<details><summary>Reset password' . $who . '</summary><form method="post" class="a-inline-form">' . $hid . '<input type="hidden" name="action" value="reset"><label for="rp-' . (int) $r['id'] . '">New temporary password</label><input id="rp-' . (int) $r['id'] . '" name="password" type="text" minlength="12" required autocomplete="off"><button class="a-btn a-btn--small" type="submit">Reset</button></form></details>';
        echo '</div>';
    }
    echo '</td></tr>';
}
echo '</tbody></table></div>';
echo '<h2>Add a team member</h2>';
if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
echo '<form method="post" class="a-card a-form">' . csrf_field() . '<input type="hidden" name="action" value="add"><div class="a-fields">';
echo field('Name', 'name', $new['name'], 'text', ['required' => true, 'maxlength' => 100]);
echo field('Email', 'email', $new['email'], 'email', ['required' => true, 'maxlength' => 190]);
echo field('Role', 'role', $new['role'], 'select', ['options' => ['volunteer' => 'Volunteer', 'admin' => 'Administrator']]);
echo field('Temporary password', 'password', '', 'text', ['required' => true, 'autocomplete' => 'off', 'hint' => 'At least 12 characters. They can change it under My account.']);
echo '</div><div class="a-actions"><button class="a-btn" type="submit">Add team member</button></div></form>';
page_foot();
