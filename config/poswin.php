<?php
// Кассаның Windows программасы (Berik Duken, kassa-win): соңғы BerikDuken-x.y.z.zip архиві.
// Сервер: kassa/app/dist/ папкасы (архивті деплойда сол жерге саламыз).
// Жергілікті: қатар тұрған kassa-win/installer/out/ (build.ps1 сол жерге жинайды).
class poswin {

	private static function dirs() {
		return [__DIR__.'/../kassa/app/dist', __DIR__.'/../../kassa-win/installer/out'];
	}

	// GitHub-тағы соңғы релизді өзі тартады (2026-12-10): 10 минутта бір рет тексереді, жаңасы болса dist-ке жүктейді.
	// Админ мәзірі (жүктеу терезесі), dl.php және кассалардың автожаңартуы (pos app.php) сол dist папкасынан алады.
	public static function auto() {
		static $once = false;
		if ($once) return; $once = true;
		$dir = __DIR__.'/../kassa/app/dist';
		if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return;
		$stamp = $dir.'/.ghcheck';
		if (is_file($stamp) && time() - (int)@filemtime($stamp) < 600) return;
		@touch($stamp);
		// Бетті күттірмеу үшін жауап жіберілгеннен кейін тартамыз (жаңа нұсқа келесі ашқанда көрінеді)
		register_shutdown_function(function () {
			if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
			$lk = @fopen(sys_get_temp_dir().'/berik_ghrel.lock', 'c');
			if (!$lk || !flock($lk, LOCK_EX | LOCK_NB)) return; // басқа сұраныс тартып жатыр
			@set_time_limit(900); ignore_user_abort(true);
			try {
				require_once __DIR__.'/ghrel.php';
				$r = ghrel::pull();
				if (!empty($r['ok'])) error_log('ghrel auto: '.$r['ver']);
				elseif (empty($r['same'])) error_log('ghrel auto: '.(string)@$r['msg']);
			} catch (Throwable $e) { error_log('ghrel auto: '.$e->getMessage()); }
			flock($lk, LOCK_UN); fclose($lk);
		});
	}

	// ['ver' => '0.4.0', 'file' => толық жол, 'name' => файл аты, 'size' => байт] немесе null
	public static function latest() {
		static $mem = false;
		if ($mem !== false) return $mem;
		self::auto();
		$best = null;
		foreach (self::dirs() as $d) {
			foreach ((array)@glob($d.'/BerikDuken-*.zip') as $f) {
				if (!preg_match('~BerikDuken-(\d+(?:\.\d+)*)\.zip$~', $f, $m)) continue;
				if (!$best || version_compare($m[1], $best['ver'], '>')) $best = ['ver' => $m[1], 'file' => $f, 'name' => basename($f), 'size' => (int)@filesize($f)];
			}
		}
		return $mem = $best;
	}
}
