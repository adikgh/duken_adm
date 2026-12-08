<?php
// Рөлдер (2026-12-08, Berik Duken): Поставщик (10) тек өз накладнойларын көреді (/supply/). core.php шақырады.
function role_gate() {
	global $user_id, $user_right;
	$p = $user_id ? (int)@$user_right['positions_id'] : 0;
	if ($p != 10) return;
	$self = '/' . ltrim(str_replace('\\', '/', (string)@$_SERVER['SCRIPT_NAME']), '/');
	$deny = function () use ($self) { if (!empty($_POST) || basename($self) == 'get.php') { http_response_code(403); exit('none'); } header('location: /supply/'); exit(); };
	if (!preg_match('~^/supply/|^/exit\.php$|^/get\.php$~', $self)) $deny();
	if ($self == '/get.php' && array_diff(array_keys($_GET), ['sign', 'sign_code', 'sign_resend', 'reset_send', 'reset_code', 'reset_pass'])) { http_response_code(403); exit('none'); }
}
