<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/adopter_form.php';
$u = require_login();

$cat = q('SELECT * FROM cats WHERE id = ?', [(int) ($_GET['cat'] ?? 0)])->fetch();
if (!$cat) { http_response_code(404); page_head('Not found', $u, 'cats.php'); echo '<h1>Cat not found</h1><p><a href="cats.php">Back to all cats</a></p>'; page_foot(); exit; }
$ad = q('SELECT * FROM adoptions WHERE cat_id = ? ORDER BY adoption_date DESC LIMIT 1', [$cat['id']])->fetch() ?: null;
$adopters = q('SELECT id, first_name, last_name, email FROM adopters ORDER BY last_name, first_name')->fetchAll();
$errors = [];
$who = $ad ? 'existing' : ($adopters ? 'existing' : 'new');
$form = $ad ?: ['adoption_date' => date('Y-m-d'), 'adopter_id' => (int) ($_GET['adopter'] ?? 0)];
$newA = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'remove' && $ad) {
        q('DELETE FROM adoptions WHERE id = ?', [$ad['id']]);
        q('UPDATE cats SET status = ?, updated_at = ?, updated_by = ? WHERE id = ?', ['in_care', now(), $u['id'], $cat['id']]);
        flash('Adoption record removed. ' . $cat['name'] . ' is marked as in care.');
        redirect('cat.php?id=' . $cat['id']);
    }
    $who = ($_POST['who'] ?? '') === 'new' ? 'new' : 'existing';
    $form = [
        'adopter_id' => (int) ($_POST['adopter_id'] ?? 0),
        'adoption_date' => post_date('adoption_date'),
        'fee' => post_money('fee'),
        'contract_signed' => empty($_POST['contract_signed']) ? 0 : 1,
        'followup_date' => post_date('followup_date'),
        'notes' => post('notes', 10000),
    ];
    if (!$form['adoption_date']) $errors[] = 'Enter the adoption date.';
    if (trim((string) ($_POST['fee'] ?? '')) !== '' && $form['fee'] === null) $errors[] = 'Enter the fee as a number, like 150.';
    if (trim((string) ($_POST['followup_date'] ?? '')) !== '' && !$form['followup_date']) $errors[] = 'Check the follow-up date.';
    if ($who === 'new') {
        $newA = adopter_from_post($errors, 'n_');
    } elseif (!$form['adopter_id'] || !q('SELECT 1 FROM adopters WHERE id = ?', [$form['adopter_id']])->fetchColumn()) {
        $errors[] = 'Choose the adopter, or add a new one.';
    }
    if (!$errors) {
        db()->beginTransaction();
        if ($who === 'new') {
            $newA['created_at'] = $newA['updated_at'] = now(); $newA['updated_by'] = $u['id'];
            q('INSERT INTO adopters (' . implode(', ', array_keys($newA)) . ') VALUES (' . implode(', ', array_fill(0, count($newA), '?')) . ')', array_values($newA));
            $form['adopter_id'] = (int) db()->lastInsertId();
        }
        $form['updated_at'] = now(); $form['updated_by'] = $u['id'];
        if ($ad) {
            $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($form)));
            q("UPDATE adoptions SET $sets WHERE id = ?", array_merge(array_values($form), [$ad['id']]));
        } else {
            $form['cat_id'] = $cat['id']; $form['created_at'] = now();
            q('INSERT INTO adoptions (' . implode(', ', array_keys($form)) . ') VALUES (' . implode(', ', array_fill(0, count($form), '?')) . ')', array_values($form));
        }
        q('UPDATE cats SET status = ?, updated_at = ?, updated_by = ? WHERE id = ?', ['adopted', now(), $u['id'], $cat['id']]);
        db()->commit();
        flash('Adoption saved. ' . $cat['name'] . ' is marked as adopted.');
        redirect('cat.php?id=' . $cat['id']);
    }
}

$title = ($ad ? 'Edit adoption: ' : 'Record adoption: ') . $cat['name'];
page_head($title, $u, 'cats.php');
echo '<p class="a-back"><a href="cat.php?id=' . (int) $cat['id'] . '">Back to ' . h($cat['name']) . '</a></p><h1>' . h($title) . '</h1>';
if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
echo '<form method="post" class="a-form" novalidate>' . csrf_field();
echo '<fieldset class="a-card"><legend>Adopter</legend>';
if ($adopters) {
    echo '<div class="a-radios"><div class="a-field--check"><input type="radio" id="who-existing" name="who" value="existing"' . ($who === 'existing' ? ' checked' : '') . ' aria-controls="who-existing-box"><label for="who-existing">Someone already in the database</label></div>';
    echo '<div class="a-field--check"><input type="radio" id="who-new" name="who" value="new"' . ($who === 'new' ? ' checked' : '') . ' aria-controls="who-new-box"><label for="who-new">A new adopter</label></div></div>';
    $opts = ['' => 'Choose an adopter'];
    foreach ($adopters as $p) $opts[$p['id']] = $p['last_name'] . ', ' . $p['first_name'] . ($p['email'] ? ' (' . $p['email'] . ')' : '');
    echo '<div id="who-existing-box" class="a-who" data-who="existing">' . field('Adopter', 'adopter_id', $form['adopter_id'] ?? '', 'select', ['options' => $opts]) . '</div>';
} else {
    echo '<input type="hidden" name="who" value="new">';
}
echo '<div id="who-new-box" class="a-who" data-who="new">' . ($adopters ? '<p class="a-muted">New adopter details</p>' : '') . adopter_fields($newA, 'n_') . '</div>';
echo '</fieldset>';
echo '<fieldset class="a-card"><legend>Adoption</legend><div class="a-fields">';
echo field('Adoption date', 'adoption_date', $form['adoption_date'] ?? '', 'date', ['required' => true]);
echo field('Adoption fee ($)', 'fee', $form['fee'] ?? '', 'text', ['inputmode' => 'decimal', 'maxlength' => 10]);
echo field('Follow-up date', 'followup_date', $form['followup_date'] ?? '', 'date', ['hint' => 'Optional check-in reminder. It shows on the dashboard.']);
echo field('Adoption contract signed', 'contract_signed', !empty($form['contract_signed']), 'checkbox');
echo field('Notes', 'notes', $form['notes'] ?? '', 'textarea', ['rows' => 3]);
echo '</div></fieldset>';
echo '<div class="a-actions"><button class="a-btn" type="submit">Save adoption</button><a class="a-btn a-btn--ghost" href="cat.php?id=' . (int) $cat['id'] . '">Cancel</a></div></form>';
if ($ad) {
    echo '<details class="a-card a-danger-zone"><summary>Remove this adoption record</summary><p>Use this if the adoption was entered by mistake or the cat was returned. ' . h($cat['name']) . ' will be marked as in care. The adopter stays in the database.</p>';
    echo '<form method="post" data-confirm="Remove this adoption record?">' . csrf_field() . '<input type="hidden" name="action" value="remove"><button class="a-btn a-btn--danger" type="submit">Remove adoption record</button></form></details>';
}
echo '<script src="admin.js"></script>';
page_foot();
