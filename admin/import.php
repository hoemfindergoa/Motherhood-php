<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

/**
 * Import rows copied from Excel / Google Sheets.
 * Columns: STATUS | CITY | STATE | SCHOOL NUMBER | School Address  (header row optional)
 * A school with the same name + state is updated; new ones are added.
 */
function import_schools(string $text): array
{
    $text = str_replace("\r\n", "\n", trim($text));
    $first = (string)strtok($text, "\n");
    $delim = substr_count($first, "\t") >= 2 ? "\t" : (substr_count($first, ';') > substr_count($first, ',') ? ';' : ',');
    $fh = fopen('php://memory', 'r+');
    fwrite($fh, $text);
    rewind($fh);
    $res = ['added' => 0, 'updated' => 0, 'skipped' => []];
    $line = 0;
    $order = 0;
    foreach (rec_where('centers') as $c) {
        $order = max($order, (int)$c['sort_order']);
    }
    $programs = implode("\n", array_column(programs_list(), 'title'));
    while (($row = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
        $line++;
        $row = array_map(fn($v) => trim((string)$v), $row);
        if (count($row) < 3 || implode('', $row) === '') {
            continue;
        }
        if ($line === 1 && (stripos($row[0], 'status') !== false || stripos($row[0], 'update') !== false)) {
            continue; // header
        }
        [$status, $city, $state] = $row;
        if ($city === '' || $state === '') {
            $res['skipped'][] = "Row $line (city or state missing)";
            continue;
        }
        $st = (stripos($status, 'short') !== false || stripos($status, 'soon') !== false) ? 'opening_shortly' : 'admission_open';
        $phone = implode(' || ', phone_list($row[3] ?? ''));
        $address = trim(preg_replace('/^\s*#\s*/', '', $row[4] ?? ''));
        if (strtoupper($address) === 'NA' || $address === '-') {
            $address = '';
        }
        $parts = array_map('trim', explode(',', $city));
        $town = end($parts);
        $area = count($parts) > 1 ? implode(', ', array_slice($parts, 0, -1)) : '';
        $existing = rec_first('centers', fn($r) => strcasecmp(trim($r['name']), $city) === 0 && strcasecmp(trim($r['state']), $state) === 0);
        $now = now();
        if ($existing) {
            $upd = ['status' => $st, 'updated_at' => $now];
            if ($phone !== '') {
                $upd['phone'] = $phone;
            }
            if ($address !== '') {
                $upd['address'] = $address;
                if (trim((string)$existing['map_query']) === '' || stripos($existing['map_query'], $existing['city']) === 0 || $existing['address'] === '') {
                    $upd['map_query'] = $address;
                }
            }
            rec_update('centers', (int)$existing['id'], $upd);
            $res['updated']++;
            continue;
        }
        $place = $city;
        $open = $st === 'admission_open';
        rec_insert('centers', [
            'name' => $city, 'slug' => unique_slug('centers', slugify($city)), 'city' => $town, 'area' => $area, 'state' => $state,
            'address' => $address, 'phone' => $phone, 'status' => $st,
            'short_desc' => $open ? "Admissions are open at Motherhood {$place}. Apply online in 1 minute." : "Motherhood is coming soon to {$place}. Register your interest to be the first to know.",
            'description' => $open
                ? "<p>Motherhood Preschool &amp; Daycare in {$place} brings Montessori-inspired, play-led learning and motherly care to families in {$state}.</p><p>Children learn through sensory play, music, stories, art and gentle routines that build confidence, independence and school readiness.</p>"
                : "<p>A new Motherhood Preschool &amp; Daycare is opening shortly in {$place}, {$state}. Register your interest and our team will contact you as soon as admissions open.</p>",
            'programs' => $programs, 'map_query' => $address !== '' ? $address : $place . ', ' . $state,
            'is_active' => 1, 'is_featured' => 0, 'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $res['added']++;
    }
    fclose($fh);
    return $res;
}

if (is_post()) {
    csrf_check();
    $text = (string)($_POST['rows'] ?? '');
    if (!empty($_FILES['csv']['tmp_name']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
        $text = (string)file_get_contents($_FILES['csv']['tmp_name']);
    }
    if (trim($text) === '') {
        flash('error', 'Paste some rows or choose a CSV file first.');
        redirect('admin/import.php');
    }
    $r = import_schools($text);
    flash($r['skipped'] ? 'error' : 'success', "Import finished: {$r['added']} added, {$r['updated']} updated." . ($r['skipped'] ? ' Skipped: ' . implode('; ', array_slice($r['skipped'], 0, 8)) : ''));
    redirect('admin/import.php');
}

admin_header('Import / Update Schools', 'import', ['<a class="btn btn-soft btn-sm" href="' . admin_url('manage.php?e=centers') . '">' . icon('school', 16) . ' All schools</a>']);
?>
<p class="intro-note"><?= icon('help', 18) ?> Copy rows from Excel or Google Sheets with these columns and paste them below: <b>STATUS · CITY · STATE · SCHOOL NUMBER · School Address</b>. Schools that already exist (same name and state) are updated; new ones are added. Write <b>NA</b> where a number or address is not known yet.</p>
<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?>
  <div class="af-grid">
    <div class="af af-wide"><label class="af-label">Paste rows here</label>
      <textarea name="rows" rows="12" placeholder="ADMISSION OPEN&#9;Bemina, Srinagar&#9;Jammu & Kashmir&#9;9622301892&#9;# 9 A, Usmanabad - Sector 1, Bemina, Srinagar - 190018&#10;OPENING SHORTLY&#9;Patna&#9;Bihar&#9;NA&#9;NA" style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:.85rem"></textarea></div>
    <div class="af af-wide"><label class="af-label">…or upload a CSV file</label><input type="file" name="csv" accept=".csv,text/csv,text/plain"></div>
  </div>
  <div class="save-bar"><button class="btn btn-brand" type="submit"><?= icon('upload', 18) ?> Import / Update Schools</button></div>
</form>
<?php admin_footer(); ?>
