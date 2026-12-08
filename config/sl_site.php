<? // Сату тізімі (orders/sl_lib.php) үшін сайтқа тән баптау. Админде: қайтару — кассада, төленбегенді «Төледі» дегізу жоқ.
	if (!class_exists('onboard')) require_once __DIR__.'/onboard.php';
	if (!defined('SL_RETURN_URL')) define('SL_RETURN_URL', onboard::pos_url().'/orders/return.php?id=');
	if (!defined('SL_CAN_PAY')) define('SL_CAN_PAY', false);
