<?php
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();
require_admin($u);
$rows = q('SELECT c.id, c.name, c.status, c.sex, c.birth_date, c.color, c.breed, c.microchip, c.intake_date, c.intake_source, c.spayed_neutered, c.fixed_date, c.fiv_felv, c.vaccines, c.medical_notes, c.personality, c.notes, a.adoption_date, a.fee, a.contract_signed, a.followup_date, a.notes AS adoption_notes, d.first_name, d.last_name, d.email, d.phone, d.address, d.city, d.state, d.zip FROM cats c LEFT JOIN adoptions a ON a.cat_id = c.id LEFT JOIN adopters d ON d.id = a.adopter_id ORDER BY c.intake_date, c.id')->fetchAll();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="garras-astrales-cats-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
$head = ['ID', 'Name', 'Status', 'Sex', 'Birth date', 'Color', 'Breed', 'Microchip', 'Intake date', 'Came from', 'Spayed/neutered', 'Spay/neuter date', 'FIV/FeLV', 'Vaccines', 'Medical notes', 'Personality', 'Notes', 'Adoption date', 'Fee', 'Contract signed', 'Follow-up date', 'Adoption notes', 'Adopter first name', 'Adopter last name', 'Adopter email', 'Adopter phone', 'Address', 'City', 'State', 'ZIP'];
fputcsv($out, $head);
$safe = fn($v) => (is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false) ? "'" . $v : $v;
foreach ($rows as $r) {
    $r['status'] = GA_STATUSES[$r['status']] ?? $r['status'];
    $r['sex'] = GA_SEXES[$r['sex']] ?? $r['sex'];
    $r['spayed_neutered'] = $r['spayed_neutered'] ? 'Yes' : 'No';
    $r['contract_signed'] = $r['adoption_date'] ? ($r['contract_signed'] ? 'Yes' : 'No') : '';
    fputcsv($out, array_map($safe, array_values($r)));
}
fclose($out);
