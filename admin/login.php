<?php
require __DIR__ . '/inc/bootstrap.php';
start_session();
check_csrf();
if (!tables_exist()) redirect('setup.php');
if (current_user()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(post('email', 190));
    $pass = (string) ($_POST['password'] ?? '');
    $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|garras');
    $since = gmdate('Y-m-d H:i:s', time() - 15 * 60);
    q('DELETE FROM login_attempts WHERE at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
    $fails = (int) q('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND email = ? AND at >= ?', [$ip, $email, $since])->fetchColumn();
    $ipFails = (int) q('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND at >= ?', [$ip, $since])->fetchColumn();
    if ($fails >= 5 || $ipFails >= 25) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        $u = q('SELECT id, pass_hash, active FROM users WHERE email = ?', [$email])->fetch();
        if ($u && $u['active'] && password_verify($pass, $u['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            q('UPDATE users SET last_login = ? WHERE id = ?', [now(), $u['id']]);
            q('DELETE FROM login_attempts WHERE email = ?', [$email]);
            redirect('index.php');
        }
        q('INSERT INTO login_attempts (ip_hash, email, at) VALUES (?, ?, ?)', [$ip, $email, now()]);
        usleep(400000);
        $error = 'That email and password do not match an active account.';
    }
}

page_head('Sign in');
echo '<div class="a-narrow"><h1>Volunteer sign in</h1>';
if ($error) echo '<p class="a-flash a-flash--error" role="alert">' . h($error) . '</p>';
echo '<form method="post" class="a-card a-form">' . csrf_field();
echo field('Email', 'email', $email, 'email', ['required' => true, 'autocomplete' => 'username']);
echo field('Password', 'password', '', 'password', ['required' => true, 'autocomplete' => 'current-password']);
echo '<div class="a-actions"><button class="a-btn" type="submit">Sign in</button></div></form>';
echo '<p class="a-muted">Forgot your password? Ask an administrator to reset it.</p></div>';
page_foot();
