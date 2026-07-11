<?php
/*
CLI: php classes/audit/audit_trail_resend.php
Proses seluruh pending.log audit trail sekaligus (dipakai kalau downtime lama
dan trickle-resend otomatis di Audit_Trail_Writer::record() belum sempat habis).
*/
if (php_sapi_name() !== 'cli') {
	die("Script ini hanya untuk dijalankan lewat CLI.\n");
}

require_once __DIR__ . '/audit_trail.inc.php';

$dir  = dirname(dirname(__DIR__)) . '/audit_trail';
$file = $dir . '/pending.log';

if (!file_exists($file) || filesize($file) === 0) {
	echo "Tidak ada entry pending.\n";
	exit(0);
}

$pdo = Audit_Trail_Writer::_connect($dir);
if (!$pdo) {
	echo "Gagal connect ke SQLite audit trail. Coba lagi nanti.\n";
	exit(1);
}

$fp = fopen($file, 'r+');
flock($fp, LOCK_EX);

$lines = array();
while (!feof($fp)) {
	$line = fgets($fp);
	if ($line !== false && trim($line) !== '') $lines[] = $line;
}

$success = 0;
$failed  = array();

foreach ($lines as $line) {
	$entry = json_decode(trim($line), true);
	if (!$entry) continue;
	try {
		Audit_Trail_Writer::_insert($pdo, $entry);
		$success++;
	} catch (Exception $e) {
		$failed[] = $line;
	}
}

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, implode('', $failed));
flock($fp, LOCK_UN);
fclose($fp);

echo "Berhasil resend: $success\n";
echo "Masih gagal (tetap di pending.log): " . count($failed) . "\n";
