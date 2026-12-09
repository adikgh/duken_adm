<? include "../../config/core.php";
	// «GitHub-тан соңғы нұсқаны тарту» (2026-12-09): POST, тек Директор (және Создатель). JSON жауап. Логика: config/ghrel.php
	header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
	$out = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; };
	if (!$user_id) $out(['ok' => false, 'msg' => t::w('Please sign in.', 'Кіріңіз.')], 401);
	if (!in_array((int)@$user_right['positions_id'], [1, 2], true)) $out(['ok' => false, 'msg' => t::w('Director only.', 'Тек директорға рұқсат.')], 403);
	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['ka_csrf']) || !hash_equals($_SESSION['ka_csrf'], (string)@$_POST['csrf'])) $out(['ok' => false, 'msg' => t::w('Reload the page and try again', 'Бетті жаңартып, қайта көріңіз')], 400);
	require_once "../../config/ghrel.php";
	// бір мезгілде бір жүктеу
	$lk = @fopen(sys_get_temp_dir().'/berik_ghrel.lock', 'c');
	if (!$lk || !flock($lk, LOCK_EX | LOCK_NB)) $out(['ok' => false, 'msg' => t::w('A download is in progress, please wait.', 'Жүктеу жүріп жатыр, күте тұрыңыз.')], 409);
	@set_time_limit(900);
	$r = ghrel::pull();
	flock($lk, LOCK_UN); fclose($lk);
	if ($r['ok']) error_log('ghrel: user '.(int)$user_id.' pulled '.$r['ver']);
	$out($r);
