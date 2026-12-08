<?php
// Кассаның Windows программасы (Berik Duken, kassa-win): соңғы BerikDuken-x.y.z.zip архиві.
// Сервер: kassa/app/dist/ папкасы (архивті деплойда сол жерге саламыз).
// Жергілікті: қатар тұрған kassa-win/installer/out/ (build.ps1 сол жерге жинайды).
class poswin {

	private static function dirs() {
		return [__DIR__.'/../kassa/app/dist', __DIR__.'/../../kassa-win/installer/out'];
	}

	// ['ver' => '0.4.0', 'file' => толық жол, 'name' => файл аты, 'size' => байт] немесе null
	public static function latest() {
		static $mem = false;
		if ($mem !== false) return $mem;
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
