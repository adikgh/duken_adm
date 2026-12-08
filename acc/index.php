<? // Аккаунт бөлек бет емес, мәзірдегі поп-ап (block/acc_pop.php). Ескі сілтеме басты бетке барып, поп-апты ашады.
	$h = (string)@$_SERVER['HTTP_HOST'];
	$acc_home = '/stats/';
	header('location: '.$acc_home.'?acc=1');
	exit;
