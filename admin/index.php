<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$counts = [];
foreach (GA_STATUSES as $k => $l) $counts[$k] = (int) q('SELECT COUNT(*) FROM cats WHERE status = ?', [$k])->fetchColumn();
$total = array_sum($counts);
$adopters = (int) q('SELECT COUNT(*) FROM adopters')->fetchColumn();
$yearStart = date('Y') . '-01-01';
$thisYear = (int) q('SELECT COUNT(*) FROM adoptions WHERE adoption_date >= ?', [$yearStart])->fetchColumn();
$recent = q('SELECT a.adoption_date, c.id AS cat_id, c.name AS cat, d.id AS adopter_id, d.first_name, d.last_name FROM adoptions a JOIN cats c ON c.id = a.cat_id JOIN adopters d ON d.id = a.adopter_id ORDER BY a.adoption_date DESC, a.id DESC LIMIT 6')->fetchAll();
$followups = q('SELECT a.followup_date, c.id AS cat_id, c.name AS cat FROM adoptions a JOIN cats c ON c.id = a.cat_id WHERE a.followup_date IS NOT NULL AND a.followup_date <= ? ORDER BY a.followup_date LIMIT 6', [date('Y-m-d', strtotime('+14 days'))])->fetchAll();

page_head('Dashboard', $u, 'index.php');
echo '<div class="a-title-row"><h1>Hello, ' . h(explode(' ', $u['name'])[0]) . '</h1><div class="a-actions"><a class="a-btn" href="cat.php?new=1">Add a cat</a><a class="a-btn a-btn--ghost" href="adopter.php?new=1">Add an adopter</a></div></div>';
echo '<ul class="a-stats">';
echo '<li><strong>' . $counts['adopted'] . '</strong><span>Cats adopted</span></li>';
echo '<li><strong>' . $thisYear . '</strong><span>Adoptions in ' . date('Y') . '</span></li>';
echo '<li><strong>' . $counts['in_care'] . '</strong><span>In our care now</span></li>';
echo '<li><strong>' . $total . '</strong><span>Cats rescued in total</span></li>';
echo '<li><strong>' . $adopters . '</strong><span>Adopters</span></li>';
echo '</ul>';
echo '<form class="a-search a-card" method="get" action="cats.php" role="search"><label for="dash-q">Find a cat</label><div class="a-search-row"><input id="dash-q" name="q" type="search" placeholder="Name, microchip or color"><button class="a-btn" type="submit">Search</button></div></form>';
echo '<div class="a-grid2">';
echo '<section class="a-card"><h2>Recent adoptions</h2>';
if (!$recent) echo '<p class="a-muted">No adoptions recorded yet.</p>';
else {
    echo '<ul class="a-list">';
    foreach ($recent as $r) echo '<li><a href="cat.php?id=' . (int) $r['cat_id'] . '">' . h($r['cat']) . '</a> went home with <a href="adopter.php?id=' . (int) $r['adopter_id'] . '">' . h($r['first_name'] . ' ' . $r['last_name']) . '</a> <span class="a-muted">' . h(fmt_date($r['adoption_date'])) . '</span></li>';
    echo '</ul>';
}
echo '</section><section class="a-card"><h2>Follow-ups due</h2>';
if (!$followups) echo '<p class="a-muted">No follow-ups due in the next two weeks.</p>';
else {
    echo '<ul class="a-list">';
    foreach ($followups as $r) echo '<li><a href="cat.php?id=' . (int) $r['cat_id'] . '">' . h($r['cat']) . '</a> <span class="a-muted">' . h(fmt_date($r['followup_date'])) . ($r['followup_date'] < date('Y-m-d') ? ' (overdue)' : '') . '</span></li>';
    echo '</ul>';
}
echo '</section></div>';
page_foot();
