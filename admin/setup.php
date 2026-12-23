<?php
require __DIR__ . '/inc/bootstrap.php';
start_session();
check_csrf();

try { db(); } catch (PDOException $e) {
    page_head('Setup');
    echo '<h1>Setup</h1><p class="a-flash a-flash--error">Could not connect to the database. Check the details in <code>admin/config.php</code>.</p>';
    page_foot(); exit;
}

if (tables_exist() && (int) q('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    http_response_code(403);
    page_head('Setup');
    echo '<h1>Setup is complete</h1><p>An administrator already exists. <a href="login.php">Go to sign in</a>.</p>';
    page_foot(); exit;
}

$errors = [];
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name', 100);
    $email = strtolower(post('email', 190));
    $pass = (string) ($_POST['password'] ?? '');
    if ($name === '') $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 12) $errors[] = 'Use a password of at least 12 characters.';
    if ($pass !== (string) ($_POST['password2'] ?? '')) $errors[] = 'The two passwords do not match.';
    if (!$errors) {
        foreach (schema_sql(db_driver()) as $sql) db()->exec($sql);
        if ((int) q('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
            q('INSERT INTO users (name, email, pass_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', now()]);
        }
        uploads_dir();
        flash('Setup complete. Sign in with the account you just created.');
        redirect('login.php');
    }
}

page_head('Setup');
echo '<div class="a-narrow"><h1>Set up the admin area</h1><p>Create the first administrator account. You can add other volunteers after signing in.</p>';
if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
echo '<form method="post" class="a-card a-form">' . csrf_field();
echo field('Your name', 'name', $name, 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'name']);
echo field('Email', 'email', $email, 'email', ['required' => true, 'maxlength' => 190, 'autocomplete' => 'email']);
echo field('Password', 'password', '', 'password', ['required' => true, 'autocomplete' => 'new-password', 'hint' => 'At least 12 characters.']);
echo field('Repeat password', 'password2', '', 'password', ['required' => true, 'autocomplete' => 'new-password']);
echo '<div class="a-actions"><button class="a-btn" type="submit">Create account and finish setup</button></div></form></div>';
page_foot();
