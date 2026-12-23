<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();
$qstr = trim((string) ($_GET['q'] ?? ''));
$args = []; $where = '';
if ($qstr !== '') { $like = '%' . $qstr . '%'; $where = ' WHERE d.first_name LIKE ? OR d.last_name LIKE ? OR d.email LIKE ? OR d.phone LIKE ? OR d.city LIKE ?'; $args = [$like, $like, $like, $like, $like]; }
$rows = q('SELECT d.*, (SELECT COUNT(*) FROM adoptions a WHERE a.adopter_id = d.id) AS n, (SELECT MAX(adoption_date) FROM adoptions a WHERE a.adopter_id = d.id) AS last_date FROM adopters d' . $where . ' ORDER BY d.last_name, d.first_name LIMIT 500', $args)->fetchAll();

page_head('Adopters', $u, 'adopters.php');
echo '<div class="a-title-row"><h1>Adopters</h1><div class="a-actions"><a class="a-btn" href="adopter.php?new=1">Add an adopter</a></div></div>';
echo '<form class="a-card a-filters" method="get" role="search"><div class="a-field"><label for="q">Search</label><input id="q" name="q" type="search" value="' . h($qstr) . '" placeholder="Name, email, phone or city"></div><div class="a-actions"><button class="a-btn" type="submit">Search</button>' . ($qstr !== '' ? '<a class="a-btn a-btn--ghost" href="adopters.php">Clear</a>' : '') . '</div></form>';
echo '<p class="a-muted" role="status">' . count($rows) . ' adopter' . (count($rows) === 1 ? '' : 's') . ' found.</p>';
if ($rows) {
    echo '<div class="a-table-wrap"><table class="a-table"><caption class="sr-only">Adopters</caption><thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">City</th><th scope="col">Cats adopted</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><th scope="row"><a href="adopter.php?id=' . (int) $r['id'] . '">' . h($r['first_name'] . ' ' . $r['last_name']) . '</a></th>';
        echo '<td>' . h($r['email']) . ($r['email'] && $r['phone'] ? '<br>' : '') . h($r['phone']) . '</td><td>' . h(trim($r['city'] . ($r['state'] ? ', ' . $r['state'] : ''), ', ')) . '</td>';
        echo '<td>' . (int) $r['n'] . ($r['last_date'] ? ' <span class="a-muted">(last ' . h(fmt_date($r['last_date'])) . ')</span>' : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
page_foot();
