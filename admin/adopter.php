<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/adopter_form.php';
$u = require_login();

$id = (int) ($_GET['id'] ?? 0);
$a = $id ? q('SELECT * FROM adopters WHERE id = ?', [$id])->fetch() : null;
if ($id && !$a) { http_response_code(404); page_head('Not found', $u, 'adopters.php'); echo '<h1>Adopter not found</h1><p><a href="adopters.php">Back to all adopters</a></p>'; page_foot(); exit; }
$editing = !$a || isset($_GET['edit']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'delete' && $a) {
        require_admin($u);
        $n = (int) q('SELECT COUNT(*) FROM adoptions WHERE adopter_id = ?', [$a['id']])->fetchColumn();
        if ($n) { flash('This adopter is linked to ' . $n . ' adoption' . ($n > 1 ? 's' : '') . '. Remove those adoption records first.', 'error'); redirect('adopter.php?id=' . $a['id']); }
        q('DELETE FROM adopters WHERE id = ?', [$a['id']]);
        flash('Adopter deleted.');
        redirect('adopters.php');
    }
    $d = adopter_from_post($errors);
    if (!$errors) {
        $d['updated_at'] = now(); $d['updated_by'] = $u['id'];
        if ($a) {
            $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($d)));
            q("UPDATE adopters SET $sets WHERE id = ?", array_merge(array_values($d), [$a['id']]));
            flash('Adopter saved.');
            redirect('adopter.php?id=' . $a['id']);
        }
        $d['created_at'] = now();
        q('INSERT INTO adopters (' . implode(', ', array_keys($d)) . ') VALUES (' . implode(', ', array_fill(0, count($d), '?')) . ')', array_values($d));
        flash('Adopter added.');
        redirect('adopter.php?id=' . (int) db()->lastInsertId());
    }
    $a = array_merge($a ?: [], $d);
    $editing = true;
}

if ($editing) {
    $title = !empty($a['id']) ? 'Edit ' . $a['first_name'] . ' ' . $a['last_name'] : 'Add an adopter';
    page_head($title, $u, 'adopters.php');
    echo '<p class="a-back"><a href="' . (!empty($a['id']) ? 'adopter.php?id=' . (int) $a['id'] : 'adopters.php') . '">Back</a></p><h1>' . h($title) . '</h1>';
    if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
    echo '<form method="post" class="a-form">' . csrf_field() . '<fieldset class="a-card"><legend>Adopter details</legend>' . adopter_fields($a ?: []) . '</fieldset>';
    echo '<div class="a-actions"><button class="a-btn" type="submit">Save</button><a class="a-btn a-btn--ghost" href="' . (!empty($a['id']) ? 'adopter.php?id=' . (int) $a['id'] : 'adopters.php') . '">Cancel</a></div></form>';
    page_foot(); exit;
}

$cats = q('SELECT c.id, c.name, a.adoption_date, a.fee FROM adoptions a JOIN cats c ON c.id = a.cat_id WHERE a.adopter_id = ? ORDER BY a.adoption_date DESC', [$a['id']])->fetchAll();
page_head($a['first_name'] . ' ' . $a['last_name'], $u, 'adopters.php');
echo '<p class="a-back"><a href="adopters.php">All adopters</a></p>';
echo '<div class="a-title-row"><h1>' . h($a['first_name'] . ' ' . $a['last_name']) . '</h1><div class="a-actions"><a class="a-btn" href="adopter.php?id=' . (int) $a['id'] . '&amp;edit=1">Edit details</a></div></div>';
echo '<div class="a-grid2"><section class="a-card"><h2>Contact</h2><dl class="a-dl">';
echo '<div><dt>Email</dt><dd>' . ($a['email'] ? '<a href="mailto:' . h($a['email']) . '">' . h($a['email']) . '</a>' : '<span class="a-muted">Not recorded</span>') . '</dd></div>';
echo '<div><dt>Phone</dt><dd>' . ($a['phone'] ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $a['phone'])) . '">' . h($a['phone']) . '</a>' : '<span class="a-muted">Not recorded</span>') . '</dd></div>';
$addr = trim(implode(', ', array_filter([$a['address'], $a['city'], trim($a['state'] . ' ' . $a['zip'])])));
echo '<div><dt>Address</dt><dd>' . ($addr ? h($addr) : '<span class="a-muted">Not recorded</span>') . '</dd></div></dl>';
if ($a['notes']) echo '<p class="a-pre">' . h($a['notes']) . '</p>';
echo '</section><section class="a-card"><h2>Cats adopted</h2>';
if (!$cats) echo '<p class="a-muted">No adoptions linked yet. Open a cat’s page and choose “Record adoption”.</p>';
else { echo '<ul class="a-list">'; foreach ($cats as $c) echo '<li><a href="cat.php?id=' . (int) $c['id'] . '">' . h($c['name']) . '</a> <span class="a-muted">' . h(fmt_date($c['adoption_date'])) . ($c['fee'] !== null ? ', $' . h($c['fee']) : '') . '</span></li>'; echo '</ul>'; }
echo '</section></div>';
if ($u['role'] === 'admin') {
    echo '<details class="a-card a-danger-zone"><summary>Delete this adopter</summary><p>Only possible when no adoptions are linked to them.</p><form method="post" data-confirm="Delete this adopter permanently?">' . csrf_field() . '<input type="hidden" name="action" value="delete"><button class="a-btn a-btn--danger" type="submit">Delete permanently</button></form></details>';
}
echo '<script src="admin.js"></script>';
page_foot();
