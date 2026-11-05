<?php
/*
Class Audit_Trail_Writer
Mencatat siapa buka/aksi apa (mod, cmd, payload GET+POST), plus status
sukses/gagal dan hasil (kalau response-nya JSON), ke tabel SQLite terpisah
dari error log (folder audit_trail/, bukan logs/).

Prinsip desain:
- Data request (mod/cmd/payload/user) ditangkap SEKALI di awal (Modules()),
  tapi penulisan ke SQLite ditunda sampai shutdown (akhir request) — supaya
  status sukses/gagal & hasil response bisa ikut kecatat dalam SATU baris,
  tanpa perlu INSERT lalu UPDATE terpisah.
- WAL mode + busy_timeout supaya penulisan concurrent antri, tidak deadlock/gagal.
- Semua kegagalan ditangkap diam-diam (fail-safe) — audit trail TIDAK PERNAH
  boleh menjatuhkan request asli.
- Kalau SQLite gagal ditulis, entry ditampung ke pending.log dan di-resend
  bertahap (trickle) di request berikutnya, atau lewat audit_trail_resend.php.
*/
class Audit_Trail_Writer
{
	static $_recorded            = false;
	static $_entry                = null;
	static $_start_time           = null;
	static $_shutdown_registered  = false;

	const DIR_NAME     = 'audit_trail';
	const DB_FILE      = 'audit_trail.sqlite3';
	const PENDING_FILE = 'pending.log';
	const KEEP_DAYS    = 30;
	const TRICKLE_MAX  = 20; // maks baris pending yg dicoba resend per request

	static $_sensitive_keys = array(
		'password', 'pass', 'pwd', 'token', 'secret', 'nik', 'ktp',
		'no_identitas', 'kartu_kredit', 'no_kartu', 'cvv', 'otp', 'pin',
	);

	/** entry point, dipanggil dari Modules() base class (bisa dipanggil >1x per request) */
	static function record($mod, $get, $post, $userdata)/*{{{*/
	{
		if (self::$_recorded) return; // 1 request = 1 entry, hindari duplikat dari module bersarang
		self::$_recorded  = true;
		self::$_start_time = microtime(true);

		try {
			self::$_entry = self::_build_entry($mod, $get, $post, $userdata);
		} catch (Exception $e) {
			self::$_entry = null;
			return;
		}

		if (!self::$_shutdown_registered) {
			self::$_shutdown_registered = true;
			register_shutdown_function(array(__CLASS__, '_flush'));
		}
	}/*}}}*/

	/** dipanggil otomatis di akhir request lewat register_shutdown_function */
	static function _flush()/*{{{*/
	{
		if (!self::$_entry) return;

		$entry = self::$_entry;
		try {
			$dir = self::_dir();
			if (!is_dir($dir)) {
				@mkdir($dir, 0777, true);
				@chmod($dir, 0777);
			}
			if (!is_dir($dir)) return; // tidak bisa bikin folder, menyerah diam-diam
			if (!is_writable($dir)) @chmod($dir, 0777);

			$entry['duration_ms'] = self::$_start_time
				? (int) round((microtime(true) - self::$_start_time) * 1000)
				: 0;

			list($status, $result) = self::_capture_result();
			$entry['status'] = $status;
			$entry['result'] = $result;

			$pdo = self::_connect($dir);
			if ($pdo) {
				self::_trickle_resend($pdo, $dir);
				self::_insert($pdo, $entry);
				self::_ensure_permissive($dir);
			} else {
				self::_write_pending($dir, $entry);
			}
		} catch (Exception $e) {
			try {
				self::_write_pending(self::_dir(), $entry);
			} catch (Exception $e2) {
				// benar-benar menyerah, jangan sampai ikut menjatuhkan request
			}
		}
	}/*}}}*/

	/**
	 * Tentukan status ok/error + hasil response.
	 * - Fatal/parse error yang terjadi selama request -> status=error.
	 * - Kalau output buffer isinya valid JSON -> disimpan (setelah dimasking) sbg result.
	 * - Kalau output HTML biasa -> result dikosongkan, cukup status yang tercatat.
	 */
	static function _capture_result()/*{{{*/
	{
		$err = error_get_last();
		$fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR);
		if ($err && in_array($err['type'], $fatalTypes)) {
			return array('error', json_encode(array('error' => $err['message']), JSON_UNESCAPED_UNICODE));
		}

		$output  = (ob_get_level() > 0) ? ob_get_contents() : '';
		$trimmed = trim((string)$output);

		if ($trimmed !== '' && (substr($trimmed, 0, 1) === '{' || substr($trimmed, 0, 1) === '[')) {
			$decoded = json_decode($trimmed, true);
			if (json_last_error() === JSON_ERROR_NONE) {
				$masked = self::_mask_sensitive($decoded);
				return array('ok', json_encode($masked, JSON_UNESCAPED_UNICODE));
			}
		}

		return array('ok', null); // output HTML/non-JSON: hasilnya sengaja tidak disimpan
	}/*}}}*/

	static function _dir()/*{{{*/
	{
		$base = defined('KCFG_BASEDIR') ? rtrim(KCFG_BASEDIR, '/\\') : __DIR__ . '/../..';
		return $base . '/' . self::DIR_NAME;
	}/*}}}*/

	static function _build_entry($mod, $get, $post, $userdata)/*{{{*/
	{
		$cmd     = isset($get['cmd']) ? $get['cmd'] : (isset($post['cmd']) ? $post['cmd'] : '');
		$payload = self::_mask_sensitive(array_merge((array)$get, (array)$post));

		// $mod (dari get_class($this)) bisa keliru: class "User" (pengecekan auth/session) ikut
		// extends modules dan sering jadi objek PERTAMA yang jalan tiap request, sebelum module
		// target sebenarnya. mod=xxx di URL/GET/POST jauh lebih dipercaya karena itu yang benar2
		// dipakai index.php buat routing (lihat index.php: $mod = basename($_REQUEST['mod'])).
		$modReal = isset($get['mod']) ? $get['mod'] : (isset($post['mod']) ? $post['mod'] : $mod);

		return array(
			'ts'        => date('Y-m-d H:i:s'),
			'login_id'  => isset($userdata->login_id) ? (string)$userdata->login_id : '',
			'username'  => self::_extract_username($userdata),
			'real_name' => self::_extract_realname($userdata),
			'pid'       => isset($userdata->pid) ? intval($userdata->pid) : 0,
			'ip'        => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
			'method'    => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '',
			'mod'       => (string)$modReal,
			'cmd'       => (string)$cmd,
			'url'       => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
			'payload'   => json_encode($payload, JSON_UNESCAPED_UNICODE),
		);
	}/*}}}*/

	/** properti username login; beda2 penamaannya tergantung versi/instalasi, login_name yg dikonfirmasi dipakai */
	static function _extract_username($userdata)/*{{{*/
	{
		if (!$userdata) return '';
		foreach (array('login_name', 'username', 'user_name', 'login', 'nama') as $prop) {
			if (isset($userdata->$prop) && $userdata->$prop !== '') return (string)$userdata->$prop;
		}
		return '';
	}/*}}}*/

	/** nama lengkap manusia (bukan username login) */
	static function _extract_realname($userdata)/*{{{*/
	{
		if (!$userdata) return '';
		foreach (array('real_name', 'fullname', 'full_name', 'name', 'nama_lengkap') as $prop) {
			if (isset($userdata->$prop) && $userdata->$prop !== '') return (string)$userdata->$prop;
		}
		return '';
	}/*}}}*/

	static function _mask_sensitive($data)/*{{{*/
	{
		$out = array();
		foreach ($data as $k => $v) {
			if (is_array($v)) {
				$out[$k] = self::_mask_sensitive($v);
				continue;
			}
			$masked = false;
			foreach (self::$_sensitive_keys as $needle) {
				if (stripos((string)$k, $needle) !== false) { $masked = true; break; }
			}
			$out[$k] = $masked ? '***MASKED***' : $v;
		}
		return $out;
	}/*}}}*/

	/** buka koneksi PDO SQLite (WAL + busy_timeout), bikin/migrasi schema */
	static function _connect($dir)/*{{{*/
	{
		try {
			$dbFile = $dir . '/' . self::DB_FILE;
			$isNew  = !file_exists($dbFile);
			$pdo = new PDO('sqlite:' . $dbFile);
			$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$pdo->exec('PRAGMA journal_mode = WAL');   // reader tidak nunggu writer, writer lain antri
			$pdo->exec('PRAGMA busy_timeout = 5000');  // antri maks 5 detik, bukan gagal instan
			$pdo->exec('PRAGMA synchronous = NORMAL'); // aman dipakai bareng WAL, jauh lebih cepat dari FULL
			if ($isNew) {
				self::_create_schema($pdo);
			} else {
				self::_migrate_schema($pdo); // tambah kolom baru (real_name/status/result) kalau db lama
			}

			return $pdo;
		} catch (Exception $e) {
			return null;
		}
	}/*}}}*/

	/**
	 * db file + sidecar -wal/-shm (WAL) sering dibuat pertama kali oleh user proses web
	 * (mis. www-data), sementara CLI resend/maintenance jalan sebagai user lain (mis. renaldi).
	 * chmod cuma bisa berhasil kalau proses yang menjalankan adalah pemilik file (atau root) —
	 * makanya ini dipanggil tiap request: siapa pun yang PERTAMA KALI membuat file akan langsung
	 * memaksanya 0666, jadi user lain setelahnya otomatis kebagian akses baca-tulis tanpa perlu
	 * chmod ulang (yang tidak akan berhasil kalau bukan pemiliknya).
	 */
	static function _ensure_permissive($dir)/*{{{*/
	{
		$dbFile = $dir . '/' . self::DB_FILE;
		foreach (array($dbFile, $dbFile . '-wal', $dbFile . '-shm') as $f) {
			if (file_exists($f) && (fileperms($f) & 0777) !== 0666) @chmod($f, 0666);
		}
	}/*}}}*/

	static function _create_schema($pdo)/*{{{*/
	{
		$pdo->exec("CREATE TABLE IF NOT EXISTS audit_trail (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			ts TEXT NOT NULL,
			login_id TEXT,
			username TEXT,
			real_name TEXT,
			pid INTEGER,
			ip TEXT,
			method TEXT,
			mod TEXT,
			cmd TEXT,
			url TEXT,
			payload TEXT,
			status TEXT,
			result TEXT,
			duration_ms INTEGER
		)");
		$pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_ts ON audit_trail(ts)");
		$pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_user ON audit_trail(login_id)");
		$pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_mod_cmd ON audit_trail(mod, cmd)");
	}/*}}}*/

	/** tambah kolom baru ke tabel lama yang sudah kadung dibuat sebelum kolom ini ada */
	static function _migrate_schema($pdo)/*{{{*/
	{
		$cols = array();
		foreach ($pdo->query("PRAGMA table_info(audit_trail)") as $row) {
			$cols[] = $row['name'];
		}
		$wanted = array(
			'real_name' => "ALTER TABLE audit_trail ADD COLUMN real_name TEXT",
			'status'    => "ALTER TABLE audit_trail ADD COLUMN status TEXT",
			'result'    => "ALTER TABLE audit_trail ADD COLUMN result TEXT",
		);
		foreach ($wanted as $col => $ddl) {
			if (!in_array($col, $cols)) {
				try { $pdo->exec($ddl); } catch (Exception $e) {}
			}
		}
	}/*}}}*/

	static function _insert($pdo, $entry)/*{{{*/
	{
		// default utk entry lama (pending.log sebelum kolom baru ini ada) yg direplay
		$entry += array(
			'login_id' => '', 'username' => '', 'real_name' => '', 'pid' => 0,
			'ip' => '', 'method' => '', 'mod' => '', 'cmd' => '', 'url' => '',
			'payload' => '', 'status' => 'ok', 'result' => null, 'duration_ms' => 0,
		);

		$stmt = $pdo->prepare("INSERT INTO audit_trail
			(ts, login_id, username, real_name, pid, ip, method, mod, cmd, url, payload, status, result, duration_ms)
			VALUES (:ts, :login_id, :username, :real_name, :pid, :ip, :method, :mod, :cmd, :url, :payload, :status, :result, :duration_ms)");
		$stmt->execute($entry);

		// pruning ringan probabilistik (bukan tiap request) supaya tabel tidak tumbuh tanpa batas
		if (mt_rand(1, 500) === 1) {
			$cutoff = date('Y-m-d H:i:s', strtotime('-' . self::KEEP_DAYS . ' days'));
			$pdo->prepare("DELETE FROM audit_trail WHERE ts < :cutoff")->execute(array('cutoff' => $cutoff));
		}
	}/*}}}*/

	static function _write_pending($dir, $entry)/*{{{*/
	{
		$file  = $dir . '/' . self::PENDING_FILE;
		$isNew = !file_exists($file);
		@file_put_contents($file, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
		if ($isNew) @chmod($file, 0666); // biar CLI resend (user lain) tetap bisa baca-tulis
	}/*}}}*/

	/** flush maks TRICKLE_MAX baris terlama dari pending.log tiap kali berhasil connect */
	static function _trickle_resend($pdo, $dir)/*{{{*/
	{
		$file = $dir . '/' . self::PENDING_FILE;
		if (!file_exists($file) || filesize($file) === 0) return;

		$fp = @fopen($file, 'r+');
		if (!$fp) return;
		if (!flock($fp, LOCK_EX | LOCK_NB)) { fclose($fp); return; } // lagi diproses request lain, lewati

		$lines = array();
		while (!feof($fp)) {
			$line = fgets($fp);
			if ($line !== false && trim($line) !== '') $lines[] = $line;
		}

		$toResend = array_slice($lines, 0, self::TRICKLE_MAX);
		$remain   = array_slice($lines, self::TRICKLE_MAX);

		$failed = array();
		foreach ($toResend as $line) {
			$entry = json_decode(trim($line), true);
			if (!$entry) continue;
			try {
				self::_insert($pdo, $entry);
			} catch (Exception $e) {
				$failed[] = $line; // masih gagal, taruh balik ke antrian
			}
		}

		$newContent = implode('', array_merge($failed, $remain));
		ftruncate($fp, 0);
		rewind($fp);
		fwrite($fp, $newContent);
		flock($fp, LOCK_UN);
		fclose($fp);
	}/*}}}*/
}
