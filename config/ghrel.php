<?php
// Windows касса нұсқасын GitHub Releases-тен тарту (2026-12-09).
// ghrel::pull() — соңғы релиздің BerikDuken-x.y.z.zip файлын kassa/app/dist/ ішіне жүктейді, релиз мәтінін қасына .txt етіп жазады.
// Сонда «Касса программасы» беті (config/poswin.php) мен кассалардың автожаңартуы (pos api/sync/app.php) оны өзгеріссіз береді.
// Баптау: config/github.php (git-ке кірмейді, үлгісі github.example.php): ['repo' => 'adikgh/duken_kaswin', 'token' => '']. Репо ашық болса токен керек емес.
// Токен тек серверде: кассаға да, браузерге де жіберілмейді, сілтеме бұрылғанда (S3) жіберілмейді.

if (!class_exists('ghrel', false)) {

class ghrel {
	const RX = '~^BerikDuken-(\d{1,4}\.\d{1,4}\.\d{1,4})\.zip$~';
	const MAXB = 209715200; // 200 МБ

	public static function conf() {
		$c = ['repo' => 'adikgh/duken_kaswin', 'token' => '', 'api' => 'https://api.github.com'];
		$f = __DIR__.'/github.php';
		if (is_file($f)) { $x = include $f; if (is_array($x)) $c = array_merge($c, array_intersect_key($x, $c)); }
		return $c;
	}
	public static function dist() { return __DIR__.'/../kassa/app/dist'; }

	// dist ішіндегі ең жаңа нұсқа ('' — жоқ)
	public static function have($dir) {
		$best = '';
		foreach ((array)@glob($dir.'/BerikDuken-*.zip') as $f)
			if (preg_match(self::RX, basename($f), $m) && ($best === '' || version_compare($m[1], $best, '>'))) $best = $m[1];
		return $best;
	}

	// Бір сұраныс. $sink — файл ресурсы (жүктеу). Сілтемеге өзіміз барамыз: бұрылған хостқа токен жіберілмейді.
	private static function req($url, $accept, $token, $sink = null, $hops = 0) {
		$h = ['Accept: '.$accept, 'User-Agent: BerikDuken-adm', 'X-GitHub-Api-Version: 2022-11-28'];
		if ($token !== '') $h[] = 'Authorization: Bearer '.$token;
		$hd = [];
		$ch = curl_init($url);
		curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $h, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => $sink ? 600 : 30,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
			CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$hd) { $p = strpos($l, ':'); if ($p) $hd[strtolower(trim(substr($l, 0, $p)))] = trim(substr($l, $p + 1)); return strlen($l); }]);
		$body = '';
		if ($sink) curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($c, $d) use ($sink, &$body, &$hd) {
			$code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
			if ($code >= 200 && $code < 300) return fwrite($sink, $d); $body .= $d; return strlen($d); });
		else curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$r = curl_exec($ch);
		$code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $err = curl_errno($ch) ? curl_error($ch) : '';
		curl_close($ch);
		if ($err !== '') return ['code' => 0, 'err' => $err, 'hd' => $hd, 'body' => ''];
		if (!$sink) $body = (string)$r;
		if ($code >= 300 && $code < 400 && !empty($hd['location']) && $hops < 5) {
			$loc = $hd['location'];
			if (!preg_match('~^https?://~i', $loc)) { $u = parse_url($url); $loc = $u['scheme'].'://'.$u['host'].(isset($u['port']) ? ':'.$u['port'] : '').'/'.ltrim($loc, '/'); }
			$same = parse_url($loc, PHP_URL_HOST) === parse_url($url, PHP_URL_HOST) && parse_url($loc, PHP_URL_PORT) === parse_url($url, PHP_URL_PORT);
			return self::req($loc, $accept, $same ? $token : '', $sink, $hops + 1);
		}
		return ['code' => $code, 'err' => '', 'hd' => $hd, 'body' => $body];
	}

	private static function fail($r, $token) {
		if ($r['code'] === 0) return 'Интернет жоқ не GitHub жауап бермеді. Кейінірек қайталаңыз.';
		if ($r['code'] === 401) return 'GitHub токені қате не мерзімі өткен (config/github.php).';
		if (($r['code'] === 403 || $r['code'] === 429) && (@$r['hd']['x-ratelimit-remaining'] === '0' || $r['code'] === 429))
			return 'GitHub сұраныс шегі бітті. '.($token === '' ? 'Бір сағаттан кейін қайталаңыз не config/github.php-ге токен қосыңыз.' : 'Бір сағаттан кейін қайталаңыз.');
		if ($r['code'] === 403) return 'GitHub рұқсат бермеді: токенде бұл репозиторийге құқық жоқ.';
		if ($r['code'] === 404) return 'Релиз табылмады. Репозиторийде шыққан релиз жоқ'.($token === '' ? ' не ол жабық (онда config/github.php-ге токен керек)' : '').'.';
		return 'GitHub қатесі: HTTP '.$r['code'].'.';
	}

	// ['ok' => bool, 'msg' => мәтін, 'ver' => нұсқа, 'same' => бұрыннан бар]
	public static function pull($opt = []) {
		$c = array_merge(self::conf(), $opt); $dir = $opt['dir'] ?? self::dist(); $tok = (string)$c['token'];
		if (!function_exists('curl_init')) return ['ok' => false, 'msg' => 'Серверде curl кеңейтімі жоқ.'];
		if (!preg_match('~^[\w.-]+/[\w.-]+$~', (string)$c['repo'])) return ['ok' => false, 'msg' => 'config/github.php: repo дұрыс емес.'];
		$r = self::req(rtrim($c['api'], '/').'/repos/'.$c['repo'].'/releases/latest', 'application/vnd.github+json', $tok);
		if ($r['code'] !== 200) return ['ok' => false, 'msg' => self::fail($r, $tok)];
		$rel = json_decode($r['body'], true);
		$a = null;
		foreach ((array)@$rel['assets'] as $x) if (preg_match(self::RX, (string)@$x['name'], $m)) { $a = $x; $ver = $m[1]; break; }
		if (!$a) return ['ok' => false, 'msg' => 'Соңғы релизде BerikDuken-x.y.z.zip файлы жоқ.'];
		$size = (int)@$a['size'];
		if ($size <= 0 || $size > self::MAXB) return ['ok' => false, 'msg' => 'Релиз файлының көлемі дұрыс емес.'];
		if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return ['ok' => false, 'msg' => 'kassa/app/dist папкасын ашу мүмкін болмады.'];
		$have = self::have($dir);
		if ($have !== '' && version_compare($ver, $have, '<=')) return ['ok' => false, 'same' => true, 'ver' => $ver, 'msg' => 'Бұл нұсқа бұрыннан бар ('.$have.').'];

		$tmp = $dir.'/.BerikDuken-'.$ver.'.zip.'.bin2hex(random_bytes(4)).'.part';
		$fh = @fopen($tmp, 'wb');
		if (!$fh) return ['ok' => false, 'msg' => 'dist папкасына жазу мүмкін емес (құқықтарын тексеріңіз).'];
		$d = self::req((string)$a['url'], 'application/octet-stream', $tok, $fh);
		fclose($fh);
		$bad = function ($m) use ($tmp) { @unlink($tmp); return ['ok' => false, 'msg' => $m]; };
		if ($d['code'] !== 200) return $bad(self::fail($d, $tok));
		clearstatcache(true, $tmp);
		if (filesize($tmp) !== $size) return $bad('Файл толық жүктелмеді ('.filesize($tmp).' / '.$size.' байт). Қайталаңыз.');
		if (!self::zip_ok($tmp)) return $bad('Жүктелген файл zip емес не бүлінген.');
		$final = $dir.'/BerikDuken-'.$ver.'.zip';
		$notes = trim(str_replace("\r", '', (string)@$rel['body']));
		if ($notes !== '') @file_put_contents($dir.'/BerikDuken-'.$ver.'.txt', mb_substr($notes, 0, 4000));
		if (!@rename($tmp, $final)) return $bad('Файлды орнына қою мүмкін болмады.');
		return ['ok' => true, 'ver' => $ver, 'size' => $size, 'msg' => 'Жаңа нұсқа '.$ver.' жүктелді. Кассалар оны өздері алады.'];
	}

	private static function zip_ok($f) {
		if (class_exists('ZipArchive')) { $z = new ZipArchive(); $ok = $z->open($f, ZipArchive::CHECKCONS) === true && $z->numFiles > 0; if ($ok) $z->close(); return $ok; }
		$h = @fopen($f, 'rb'); $s = $h ? fread($h, 4) : ''; if ($h) fclose($h);
		return $s === "PK\x03\x04";
	}
}

}
