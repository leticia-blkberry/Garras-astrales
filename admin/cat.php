<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$cat = $id ? q('SELECT * FROM cats WHERE id = ?', [$id])->fetch() : null;
if ($id && !$cat) { http_response_code(404); page_head('Not found', $u, 'cats.php'); echo '<h1>Cat not found</h1><p><a href="cats.php">Back to all cats</a></p>'; page_foot(); exit; }
$editing = !$cat || isset($_GET['edit']);
$errors = [];

function delete_photo_file(array $p): void {
    $f = uploads_dir() . '/' . basename($p['file']);
    if (is_file($f)) @unlink($f);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'save') {
        $data = [
            'name' => post('name', 100),
            'status' => isset(GA_STATUSES[$_POST['status'] ?? '']) ? $_POST['status'] : 'in_care',
            'sex' => isset(GA_SEXES[$_POST['sex'] ?? '']) ? $_POST['sex'] : 'unknown',
            'birth_date' => post_date('birth_date'),
            'color' => post('color', 100),
            'breed' => post('breed', 100),
            'microchip' => post('microchip', 50),
            'intake_date' => post_date('intake_date'),
            'intake_source' => post('intake_source', 255),
            'spayed_neutered' => empty($_POST['spayed_neutered']) ? 0 : 1,
            'fixed_date' => post_date('fixed_date'),
            'vaccines' => post('vaccines', 5000),
            'fiv_felv' => post('fiv_felv', 100),
            'medical_notes' => post('medical_notes', 10000),
            'personality' => post('personality', 5000),
            'notes' => post('notes', 10000),
        ];
        if ($data['name'] === '') $errors[] = 'Enter the cat’s name.';
        foreach (['birth_date' => 'birth date', 'intake_date' => 'intake date', 'fixed_date' => 'spay/neuter date'] as $k => $l) {
            if (trim((string) ($_POST[$k] ?? '')) !== '' && $data[$k] === null) $errors[] = 'Check the ' . $l . '.';
        }
        if (!$errors) {
            $data['updated_at'] = now();
            $data['updated_by'] = $u['id'];
            if ($cat) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
                q("UPDATE cats SET $sets WHERE id = ?", array_merge(array_values($data), [$cat['id']]));
                flash($data['name'] . ' was saved.');
                redirect('cat.php?id=' . $cat['id']);
            }
            $data['created_at'] = now();
            $cols = implode(', ', array_keys($data));
            $marks = implode(', ', array_fill(0, count($data), '?'));
            q("INSERT INTO cats ($cols) VALUES ($marks)", array_values($data));
            $newId = (int) db()->lastInsertId();
            flash($data['name'] . ' was added. You can add photos below.');
            redirect('cat.php?id=' . $newId);
        }
        $cat = array_merge($cat ?: [], $data);
        $editing = true;
    }

    if ($cat && $action === 'photos') {
        $files = $_FILES['photos'] ?? null;
        $added = 0; $skipped = [];
        if ($files && is_array($files['name'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $hasMain = (bool) q('SELECT COUNT(*) FROM photos WHERE cat_id = ? AND is_main = 1', [$cat['id']])->fetchColumn();
            foreach ($files['name'] as $i => $orig) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $label = mb_substr(basename((string) $orig), 0, 60);
                if ($files['error'][$i] !== UPLOAD_ERR_OK || $files['size'][$i] > GA_MAX_PHOTO) { $skipped[] = $label . ' (too large or failed)'; continue; }
                $mime = $finfo->file($files['tmp_name'][$i]);
                if (!isset(GA_PHOTO_TYPES[$mime]) || !@getimagesize($files['tmp_name'][$i])) { $skipped[] = $label . ' (not a JPG, PNG or WebP photo)'; continue; }
                $name = bin2hex(random_bytes(16)) . '.' . GA_PHOTO_TYPES[$mime];
                if (!move_uploaded_file($files['tmp_name'][$i], uploads_dir() . '/' . $name)) { $skipped[] = $label . ' (could not be saved)'; continue; }
                q('INSERT INTO photos (cat_id, file, mime, caption, is_main, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cat['id'], $name, $mime, post('caption', 255) ?: null, $hasMain ? 0 : 1, now()]);
                $hasMain = true; $added++;
            }
        }
        q('UPDATE cats SET updated_at = ?, updated_by = ? WHERE id = ?', [now(), $u['id'], $cat['id']]);
        $msg = $added ? $added . ' photo' . ($added > 1 ? 's' : '') . ' added.' : 'No photos were added.';
        if ($skipped) $msg .= ' Skipped: ' . implode('; ', $skipped) . '.';
        flash($msg, $skipped && !$added ? 'error' : 'ok');
        redirect('cat.php?id=' . $cat['id'] . '#photos');
    }

    if ($cat && in_array($action, ['photo_main', 'photo_delete'], true)) {
        $p = q('SELECT * FROM photos WHERE id = ? AND cat_id = ?', [(int) ($_POST['photo'] ?? 0), $cat['id']])->fetch();
        if ($p && $action === 'photo_main') {
            q('UPDATE photos SET is_main = 0 WHERE cat_id = ?', [$cat['id']]);
            q('UPDATE photos SET is_main = 1 WHERE id = ?', [$p['id']]);
            flash('Main photo updated.');
        }
        if ($p && $action === 'photo_delete') {
            delete_photo_file($p);
            q('DELETE FROM photos WHERE id = ?', [$p['id']]);
            $next = $p['is_main'] ? q('SELECT MIN(id) FROM photos WHERE cat_id = ?', [$cat['id']])->fetchColumn() : null;
            if ($next) q('UPDATE photos SET is_main = 1 WHERE id = ?', [$next]);
            flash('Photo deleted.');
        }
        redirect('cat.php?id=' . $cat['id'] . '#photos');
    }

    if ($cat && $action === 'delete') {
        require_admin($u);
        if (post('confirm_name', 100) !== $cat['name']) { flash('To delete, type the cat’s name exactly as shown.', 'error'); redirect('cat.php?id=' . $cat['id'] . '#delete'); }
        foreach (q('SELECT * FROM photos WHERE cat_id = ?', [$cat['id']])->fetchAll() as $p) delete_photo_file($p);
        q('DELETE FROM photos WHERE cat_id = ?', [$cat['id']]);
        q('DELETE FROM adoptions WHERE cat_id = ?', [$cat['id']]);
        q('DELETE FROM cats WHERE id = ?', [$cat['id']]);
        flash($cat['name'] . ' was deleted.');
        redirect('cats.php');
    }
}

if ($editing) {
    $c = $cat ?: ['status' => 'in_care', 'sex' => 'unknown', 'intake_date' => date('Y-m-d')];
    $title = $cat && !empty($cat['id']) ? 'Edit ' . $cat['name'] : 'Add a cat';
    page_head($title, $u, 'cats.php');
    echo '<p class="a-back"><a href="' . (!empty($cat['id']) ? 'cat.php?id=' . (int) $cat['id'] : 'cats.php') . '">Back</a></p><h1>' . h($title) . '</h1>';
    if ($errors) echo '<div class="a-flash a-flash--error" role="alert"><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>';
    echo '<form method="post" class="a-form" action="cat.php' . (!empty($cat['id']) ? '?id=' . (int) $cat['id'] . '&amp;edit=1' : '') . '">' . csrf_field() . '<input type="hidden" name="action" value="save">';
    echo '<fieldset class="a-card"><legend>About</legend><div class="a-fields">';
    echo field('Name', 'name', $c['name'] ?? '', 'text', ['required' => true, 'maxlength' => 100]);
    echo field('Status', 'status', $c['status'] ?? 'in_care', 'select', ['options' => GA_STATUSES]);
    echo field('Sex', 'sex', $c['sex'] ?? 'unknown', 'select', ['options' => GA_SEXES]);
    echo field('Birth date', 'birth_date', $c['birth_date'] ?? '', 'date', ['hint' => 'An estimate is fine.']);
    echo field('Color / markings', 'color', $c['color'] ?? '', 'text', ['maxlength' => 100]);
    echo field('Breed', 'breed', $c['breed'] ?? '', 'text', ['maxlength' => 100, 'placeholder' => 'Domestic shorthair']);
    echo field('Microchip number', 'microchip', $c['microchip'] ?? '', 'text', ['maxlength' => 50, 'inputmode' => 'numeric']);
    echo '</div></fieldset>';
    echo '<fieldset class="a-card"><legend>Rescue</legend><div class="a-fields">';
    echo field('Intake date', 'intake_date', $c['intake_date'] ?? '', 'date');
    echo field('Where they came from', 'intake_source', $c['intake_source'] ?? '', 'text', ['maxlength' => 255, 'placeholder' => 'Found on Main St., owner surrender, transfer…']);
    echo '</div></fieldset>';
    echo '<fieldset class="a-card"><legend>Health</legend><div class="a-fields">';
    echo field('Spayed / neutered', 'spayed_neutered', !empty($c['spayed_neutered']), 'checkbox');
    echo field('Spay / neuter date', 'fixed_date', $c['fixed_date'] ?? '', 'date');
    echo field('FIV / FeLV test', 'fiv_felv', $c['fiv_felv'] ?? '', 'text', ['maxlength' => 100, 'placeholder' => 'Negative, tested Mar 2026']);
    echo field('Vaccines', 'vaccines', $c['vaccines'] ?? '', 'textarea', ['rows' => 3, 'hint' => 'Vaccine names and dates.']);
    echo field('Medical notes', 'medical_notes', $c['medical_notes'] ?? '', 'textarea', ['rows' => 4]);
    echo '</div></fieldset>';
    echo '<fieldset class="a-card"><legend>Personality and notes</legend><div class="a-fields">';
    echo field('Personality', 'personality', $c['personality'] ?? '', 'textarea', ['rows' => 3]);
    echo field('Internal notes', 'notes', $c['notes'] ?? '', 'textarea', ['rows' => 4]);
    echo '</div></fieldset>';
    echo '<div class="a-actions"><button class="a-btn" type="submit">Save</button><a class="a-btn a-btn--ghost" href="' . (!empty($cat['id']) ? 'cat.php?id=' . (int) $cat['id'] : 'cats.php') . '">Cancel</a></div></form>';
    page_foot();
    exit;
}

$photos = q('SELECT * FROM photos WHERE cat_id = ? ORDER BY is_main DESC, id ASC', [$cat['id']])->fetchAll();
$adoption = q('SELECT a.*, d.first_name, d.last_name, d.email, d.phone FROM adoptions a JOIN adopters d ON d.id = a.adopter_id WHERE a.cat_id = ? ORDER BY a.adoption_date DESC LIMIT 1', [$cat['id']])->fetch();
$editor = $cat['updated_by'] ? q('SELECT name FROM users WHERE id = ?', [$cat['updated_by']])->fetchColumn() : null;

page_head($cat['name'], $u, 'cats.php');
echo '<p class="a-back"><a href="cats.php">All cats</a></p>';
echo '<div class="a-title-row"><div><h1>' . h($cat['name']) . '</h1><span class="a-badge a-badge--' . h($cat['status']) . '">' . h(GA_STATUSES[$cat['status']] ?? $cat['status']) . '</span></div>';
echo '<div class="a-actions"><a class="a-btn" href="cat.php?id=' . (int) $cat['id'] . '&amp;edit=1">Edit details</a><a class="a-btn a-btn--ghost" href="adoption.php?cat=' . (int) $cat['id'] . '">' . ($adoption ? 'Edit adoption' : 'Record adoption') . '</a></div></div>';

echo '<div class="a-grid2 a-grid2--profile">';
echo '<section class="a-card"><h2>Details</h2><dl class="a-dl">';
$rows = [
    'Sex' => GA_SEXES[$cat['sex']] ?? '',
    'Birth date' => $cat['birth_date'] ? fmt_date($cat['birth_date']) . ' (' . age_text($cat['birth_date']) . ')' : '',
    'Color / markings' => $cat['color'], 'Breed' => $cat['breed'], 'Microchip' => $cat['microchip'],
    'Intake date' => fmt_date($cat['intake_date']), 'Came from' => $cat['intake_source'],
    'Spayed / neutered' => $cat['spayed_neutered'] ? 'Yes' . ($cat['fixed_date'] ? ', ' . fmt_date($cat['fixed_date']) : '') : 'No',
    'FIV / FeLV' => $cat['fiv_felv'],
];
foreach ($rows as $k => $v) echo '<div><dt>' . h($k) . '</dt><dd>' . ($v !== null && $v !== '' ? h($v) : '<span class="a-muted">Not recorded</span>') . '</dd></div>';
echo '</dl></section>';

echo '<section class="a-card"><h2>Adoption</h2>';
if ($adoption) {
    echo '<dl class="a-dl"><div><dt>Adopted by</dt><dd><a href="adopter.php?id=' . (int) $adoption['adopter_id'] . '">' . h($adoption['first_name'] . ' ' . $adoption['last_name']) . '</a></dd></div>';
    echo '<div><dt>Date</dt><dd>' . h(fmt_date($adoption['adoption_date'])) . '</dd></div>';
    echo '<div><dt>Fee</dt><dd>' . ($adoption['fee'] !== null ? '$' . h($adoption['fee']) : '<span class="a-muted">Not recorded</span>') . '</dd></div>';
    echo '<div><dt>Contract signed</dt><dd>' . ($adoption['contract_signed'] ? 'Yes' : 'No') . '</dd></div>';
    if ($adoption['followup_date']) echo '<div><dt>Follow-up</dt><dd>' . h(fmt_date($adoption['followup_date'])) . '</dd></div>';
    if ($adoption['email']) echo '<div><dt>Email</dt><dd><a href="mailto:' . h($adoption['email']) . '">' . h($adoption['email']) . '</a></dd></div>';
    if ($adoption['phone']) echo '<div><dt>Phone</dt><dd><a href="tel:' . h(preg_replace('/[^0-9+]/', '', $adoption['phone'])) . '">' . h($adoption['phone']) . '</a></dd></div>';
    echo '</dl>';
    if ($adoption['notes']) echo '<p class="a-pre">' . h($adoption['notes']) . '</p>';
} else {
    echo '<p class="a-muted">No adoption recorded yet.</p><p><a class="a-btn" href="adoption.php?cat=' . (int) $cat['id'] . '">Record adoption</a></p>';
}
echo '</section></div>';

foreach (['vaccines' => 'Vaccines', 'medical_notes' => 'Medical notes', 'personality' => 'Personality', 'notes' => 'Internal notes'] as $k => $l) {
    if (!empty($cat[$k])) echo '<section class="a-card"><h2>' . $l . '</h2><p class="a-pre">' . h($cat[$k]) . '</p></section>';
}

echo '<section class="a-card" id="photos"><h2>Photos</h2>';
if ($photos) {
    echo '<ul class="a-photos">';
    foreach ($photos as $p) {
        echo '<li><a href="photo.php?id=' . (int) $p['id'] . '" target="_blank" rel="noopener"><img src="photo.php?id=' . (int) $p['id'] . '" alt="' . h($p['caption'] ?: 'Photo of ' . $cat['name']) . '" loading="lazy"><span class="sr-only"> (opens full size in a new tab)</span></a>';
        if ($p['caption']) echo '<p class="a-caption">' . h($p['caption']) . '</p>';
        echo '<div class="a-photo-actions">';
        if ($p['is_main']) echo '<span class="a-badge">Main photo</span>';
        else echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="photo_main"><input type="hidden" name="photo" value="' . (int) $p['id'] . '"><button class="a-link-btn" type="submit">Make main photo</button></form>';
        echo '<form method="post" data-confirm="Delete this photo?">' . csrf_field() . '<input type="hidden" name="action" value="photo_delete"><input type="hidden" name="photo" value="' . (int) $p['id'] . '"><button class="a-link-btn a-danger" type="submit">Delete<span class="sr-only"> photo</span></button></form>';
        echo '</div></li>';
    }
    echo '</ul>';
} else {
    echo '<p class="a-muted">No photos yet.</p>';
}
echo '<form method="post" enctype="multipart/form-data" class="a-upload">' . csrf_field() . '<input type="hidden" name="action" value="photos">';
echo '<div class="a-field"><label for="f-photos">Add photos</label><span class="a-hint" id="f-photos-hint">JPG, PNG or WebP, up to 8 MB each. You can choose several at once.</span><input id="f-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required aria-describedby="f-photos-hint"></div>';
echo field('Caption (optional)', 'caption', '', 'text', ['maxlength' => 255]);
echo '<div class="a-actions"><button class="a-btn" type="submit">Upload</button></div></form></section>';

echo '<p class="a-muted">Last updated ' . h(fmt_date($cat['updated_at'])) . ($editor ? ' by ' . h($editor) : '') . '.</p>';

if ($u['role'] === 'admin') {
    echo '<details class="a-card a-danger-zone" id="delete"><summary>Delete this cat</summary><p>This permanently removes ' . h($cat['name']) . ', their photos and adoption record. It cannot be undone.</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="delete">';
    echo field('Type the name “' . $cat['name'] . '” to confirm', 'confirm_name', '', 'text', ['maxlength' => 100, 'autocomplete' => 'off']);
    echo '<div class="a-actions"><button class="a-btn a-btn--danger" type="submit">Delete permanently</button></div></form></details>';
}
echo '<script src="admin.js"></script>';
page_foot();
