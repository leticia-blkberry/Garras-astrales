<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$qstr = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$where = []; $args = [];
if ($qstr !== '') { $where[] = '(c.name LIKE ? OR c.microchip LIKE ? OR c.color LIKE ?)'; $like = '%' . $qstr . '%'; array_push($args, $like, $like, $like); }
if (isset(GA_STATUSES[$status])) { $where[] = 'c.status = ?'; $args[] = $status; }
$sql = 'SELECT c.*, a.adoption_date, d.first_name, d.last_name, d.id AS adopter_id FROM cats c LEFT JOIN adoptions a ON a.cat_id = c.id LEFT JOIN adopters d ON d.id = a.adopter_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.updated_at DESC LIMIT 500';
$rows = q($sql, $args)->fetchAll();

page_head('Cats', $u, 'cats.php');
echo '<div class="a-title-row"><h1>Cats</h1><div class="a-actions"><a class="a-btn" href="cat.php?new=1">Add a cat</a>' . ($u['role'] === 'admin' ? '<a class="a-btn a-btn--ghost" href="export.php">Download spreadsheet</a>' : '') . '</div></div>';
echo '<form class="a-card a-filters" method="get" role="search">';
echo '<div class="a-field"><label for="q">Search</label><input id="q" name="q" type="search" value="' . h($qstr) . '" placeholder="Name, microchip or color"></div>';
echo field('Status', 'status', $status, 'select', ['options' => ['' => 'All'] + GA_STATUSES]);
echo '<div class="a-actions"><button class="a-btn" type="submit">Filter</button>' . (($qstr !== '' || $status !== '') ? '<a class="a-btn a-btn--ghost" href="cats.php">Clear</a>' : '') . '</div></form>';
echo '<p class="a-muted" role="status">' . count($rows) . ' cat' . (count($rows) === 1 ? '' : 's') . ' found.</p>';
if ($rows) {
    echo '<div class="a-table-wrap"><table class="a-table"><caption class="sr-only">Cats</caption><thead><tr><th scope="col">Photo</th><th scope="col">Name</th><th scope="col">Status</th><th scope="col">Sex / age</th><th scope="col">Intake</th><th scope="col">Adopted by</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $pid = main_photo_id((int) $r['id']);
        $img = $pid ? '<img src="photo.php?id=' . $pid . '" alt="" width="56" height="56" loading="lazy">' : '<span class="a-thumb-empty" aria-hidden="true"></span>';
        echo '<tr><td>' . $img . '</td><th scope="row"><a href="cat.php?id=' . (int) $r['id'] . '">' . h($r['name']) . '</a></th>';
        echo '<td><span class="a-badge a-badge--' . h($r['status']) . '">' . h(GA_STATUSES[$r['status']] ?? $r['status']) . '</span></td>';
        echo '<td>' . h(GA_SEXES[$r['sex']] ?? '') . ($r['birth_date'] ? ', ' . h(age_text($r['birth_date'])) : '') . '</td>';
        echo '<td>' . h(fmt_date($r['intake_date'])) . '</td>';
        echo '<td>' . ($r['adopter_id'] ? '<a href="adopter.php?id=' . (int) $r['adopter_id'] . '">' . h($r['first_name'] . ' ' . $r['last_name']) . '</a><br><span class="a-muted">' . h(fmt_date($r['adoption_date'])) . '</span>' : '<span class="a-muted">Not adopted</span>') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
page_foot();
