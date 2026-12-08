<? // Аккаунт бөлек бет емес, мәзірдегі поп-ап (block/acc_pop.php). Ескі сілтеме басты бетке барып, поп-апты ашады.
	// Раздача хостында — өз Аккаунт беті (orders/dist/acc.php)
	$h = (string)@$_SERVER['HTTP_HOST'];
	if (preg_match('~^(dist|dst|dstb)\.~i', $h)) { header('location: /orders/dist/acc.php'); exit; }
	$acc_home = '/stats/';
	header('location: '.$acc_home.'?acc=1');
	exit;
