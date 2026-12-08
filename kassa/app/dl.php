<? include "../../config/core.php";
	// Кассаның Windows программасын жүктеу: соңғы BerikDuken-x.y.z.zip (config/poswin.php). Тек кірген қолданушыға.
	if (!$user_id) { header('location: /'); exit; }
	require_once __DIR__.'/../../config/poswin.php';
	$app = poswin::latest();
	if (!$app) { header('location: /kassa/app/'); exit; }
	while (ob_get_level()) ob_end_clean();
	header('Content-Type: application/zip');
	header('Content-Disposition: attachment; filename="'.$app['name'].'"');
	header('Content-Length: '.$app['size']);
	header('Cache-Control: no-store');
	readfile($app['file']);
	exit;
