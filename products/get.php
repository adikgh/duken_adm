<? include "../config/core.php";
	require_once __DIR__.'/../config/pbranch.php';

	// Точка бойынша мәзір: тағамды не бүкіл санатты басқа точкаға көшіру (бағасы, граммовкасы, фотосы бірге)
	if (isset($_GET['br_copy'])) {
		if (!$user_id || !$company || !pbr::load($company)) exit('error');
		$br = (int)@$_POST['br'];
		if (!pbr::ok($br)) exit('branch');
		if (!empty($_POST['cat'])) { $r = pbr::copy_catalog($company, (int)$_POST['cat'], $br); exit($r ? 'yes' : 'error'); }
		$cat = null;
		// тағам санаты басқа точкада болса, сол точкадағы аттас санатқа салады, жоқ болса каталогсыз
		$p = mysqli_fetch_assoc(db::query("select catalog_id from product where id = '".(int)@$_POST['id']."' and company_id = '".(int)$company."'"));
		if ($p && $p['catalog_id']) {
			$k = mysqli_fetch_assoc(db::query("select branch_id, name_ru, name_kz from product_catalog where id = '".(int)$p['catalog_id']."'"));
			if ($k && $k['branch_id'] !== null && (int)$k['branch_id'] !== $br) {
				$nm = mysqli_real_escape_string(db::$connect, (string)$k['name_ru']);
				$t = mysqli_fetch_row(db::query("select id from product_catalog where company_id = '".(int)$company."' and (arh is null or arh = 0) and name_ru = '$nm' and (branch_id is null or branch_id = '$br') order by branch_id is null, id limit 1"));
				$cat = $t ? (int)$t[0] : 0;
			}
		}
		exit(pbr::copy_product($company, (int)@$_POST['id'], $br, $cat) ? 'yes' : 'error');
	}
	// Точкасы жоқ (NULL) барлық тағамды бір точкаға бекіту
	if (isset($_GET['br_bind'])) {
		if (!$user_id || !$company || !pbr::load($company)) exit('error');
		$br = (int)@$_POST['br'];
		if (!pbr::ok($br)) exit('branch');
		$q = db::query("update product set branch_id = '$br' where company_id = '".(int)$company."' and branch_id is null");
		exit($q ? 'yes' : 'error');
	}

	// QR мәзірдегі «Ұсыныс» жұлдызшасы: тағамды белгілеу / алу (product.recommend)
	if (isset($_GET['rec'])) {
		if (!$user_id || !$company) exit('error');
		$id = (int)@$_POST['id']; $on = (int)!empty($_POST['on']); $cmp = (int)$company;
		$q = db::query("update product set recommend = '$on' where id = '$id' and company_id = '$cmp'");
		exit($q ? 'yes' : 'error');
	}
	// Атаудағы «+ кола / сок / компот…» бөлігін бас әріппен қызыл ету (fun::addon_hl), бүкіл компания бір басуда.
	// dry=1 — тек санап, мысал қайтарады. Өзгертпес бұрын ескі атаулар product_name_bak кестесіне сақталады.
	if (isset($_GET['addon_hl'])) {
		header('Content-Type: application/json; charset=utf-8');
		if (!$user_id || !$company) exit('{"ok":0}');
		$cmp = (int)$company; $dry = !empty($_POST['dry']); $ch = [];
		$q = db::query("select id, name_kz, name_ru from product where company_id = '$cmp'");
		while ($q && $r = mysqli_fetch_assoc($q)) {
			$kz = fun::addon_hl($r['name_kz']); $ru = fun::addon_hl($r['name_ru']);
			if ($kz !== (string)$r['name_kz'] || $ru !== (string)$r['name_ru']) $ch[] = $r + ['kz' => $kz, 'ru' => $ru];
		}
		if ($dry || !$ch) exit(json_encode(['ok' => 1, 'n' => count($ch), 'ex' => array_map(function ($r) { return fun::name_text($r['name_kz'] ?: $r['name_ru']); }, array_slice($ch, 0, 5))], JSON_UNESCAPED_UNICODE));
		db::query("create table if not exists product_name_bak (id int unsigned not null auto_increment primary key, product_id int not null, name_kz varchar(255) null, name_ru varchar(255) null, ins_dt datetime not null default current_timestamp, key (product_id)) default charset = utf8mb4");
		$e = function ($s) { return $s === null ? 'NULL' : "'".mysqli_real_escape_string(db::$connect, $s)."'"; };
		$n = 0;
		foreach ($ch as $r) {
			$id = (int)$r['id'];
			db::query("insert into product_name_bak (product_id, name_kz, name_ru) values ('$id', ".$e($r['name_kz']).", ".$e($r['name_ru']).")");
			if (db::query("update product set name_kz = ".$e($r['name_kz'] === null ? null : $r['kz']).", name_ru = ".$e($r['name_ru'] === null ? null : $r['ru'])." where id = '$id' and company_id = '$cmp'")) $n++;
		}
		exit(json_encode(['ok' => 1, 'n' => $n], JSON_UNESCAPED_UNICODE));
	}


	// 
	if(isset($_GET['product_img_add'])) {
		$path = '../assets/uploads/products/';
		$allow = array();
		$deny = array(
			'phtml', 'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'phps', 'cgi', 'pl', 'asp', 
			'aspx', 'shtml', 'shtm', 'htaccess', 'htpasswd', 'ini', 'log', 'sh', 'js', 'html', 
			'htm', 'css', 'sql', 'spl', 'scgi', 'fcgi', 'exe'
		);
		$error = $success = '';
		$datetime = date('Ymd-His', time());

		if (!isset($_FILES['file'])) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
		else {
			$file = $_FILES['file'];
			if (!empty($file['error']) || empty($file['tmp_name'])) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
			elseif ($file['tmp_name'] == 'none' || !is_uploaded_file($file['tmp_name'])) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
			else {
				$pattern = "[^a-zа-яё0-9,~!@#%^-_\$\?\(\)\{\}\[\]\.]";
				$name = mb_eregi_replace($pattern, '-', $file['name']);
				$name = mb_ereg_replace('[-]+', '-', $name);
				$parts = pathinfo($name);
				$name = $datetime.'-'.$name;

				if (empty($name) || empty($parts['extension'])) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
				elseif (!empty($allow) && !in_array(strtolower($parts['extension']), $allow)) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
				elseif (!empty($deny) && in_array(strtolower($parts['extension']), $deny)) $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
				else {
					if (move_uploaded_file($file['tmp_name'], $path . $name)) $success = t::w('k:<p style="color: green">Файл «', '<p style="color: green">Файл «') . $name . t::w('k:» успешно загружен.</p>', '» успешно загружен.</p>');
					else $error = t::w('k:Файлды жүктей алмады', 'Файлды жүктей алмады');
				}
			}
		}
		
		if (!empty($error)) $error = '<p style="color:red">'.$error.'</p>';
		$data = array(
			'error'   => $error,
			'success' => $success,
			'file' => $name,
		);
		
		header('Content-Type: application/json');
		echo json_encode($data, JSON_UNESCAPED_UNICODE);
		exit();
	}
   
   
   // product_add
	if(isset($_GET['product_add'])) {
		$name = mysqli_real_escape_string(db::$connect, fun::addon_hl(trim(strip_tags((string)@$_POST['name'])))); // «+ кола» бірден қызыл
		$catalog = strip_tags($_POST['catalog']);
		$price = strip_tags($_POST['price']);
		// артикул мен штрихкод (міндетті емес): штрихкод қате не бос емес болса, тағам қосылмайды
		require_once __DIR__.'/../config/barcode.php';
		$art = fun::has_col('product', 'article') ? bc::art(@$_POST['article']) : '';
		$bcode = trim((string)@$_POST['barcode']);
		if ($bcode !== '') {
			if (!bc::ok() || bc::clean($bcode) === '') exit('bc:'.t::w('k:Штрихкод дұрыс емес: тек әріп пен сан, ең көбі 64 таңба', 'Штрихкод дұрыс емес: тек әріп пен сан, ең көбі 64 таңба'));
			if ($o = bc::owner($company, $bcode)) exit('bc:'.t::w('k:Бұл штрихкод «', 'Бұл штрихкод «').$o['name'].t::w('k:» тауарында бар', '» тауарында бар'));
		}
		// точка бойынша мәзір қосулы болса, жаңа тағамның точкасы міндетті
		$pbr_id = 0;
		if (pbr::load($company)) { $pbr_id = (int)@$_POST['branch']; if (!pbr::ok($pbr_id)) exit('branch'); }
		// тариф лимиті: тағам саны (config/plan.php, жабу қосулы болса)
		if (class_exists('plan', false) && plan::lim_full('dish', (int)mysqli_fetch_row(db::query("select count(*) from product where company_id = '".(int)$company."' and coalesce(arh, 0) = 0"))[0])) exit('limit:'.t::w('k:Тариф лимиті: ', 'Тариф лимиті: ').plan::lim('dish').t::w('k: тағам. Тарифті ауыстырыңыз', ' тағам. Тарифті ауыстырыңыз'));
		
		$id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product`")))['max(id)'] + 1;
		$ins = db::query("INSERT INTO `product`(`id`, `company_id`) VALUES ('$id', '$company')");
		if ($ins) {
         	if ($name) $sql = db::query("UPDATE `product` SET `name_kz` = '$name', `name_ru` = '$name' WHERE `id`='$id'");
         	if ($catalog) $sql = db::query("UPDATE `product` SET `catalog_id`='$catalog' WHERE `id`='$id'");
         	if ($price) $sql = db::query("UPDATE `product` SET `price`='$price' WHERE `id`='$id'");
         	if ($pbr_id) db::query("UPDATE `product` SET `branch_id`='$pbr_id' WHERE `id`='$id'");
         	if ($art !== '') stk::q("UPDATE `product` SET `article` = ? WHERE `id` = ? AND `company_id` = ?", [$art, (int)$id, (int)$company]);
         	if ($bcode !== '') bc::add($company, $id, $bcode);

			echo 'yes';
		} else echo 'error';

      	exit();
	}
   
   // product arh
	if(isset($_GET['form_prd_online'])) {
		$id = strip_tags($_POST['id']);
		$val = strip_tags($_POST['val']);
		$upd = db::query("UPDATE `product` SET sale_online = '$val' WHERE id = '$id'");

      if ($upd) echo 'yes'; else echo 'error';
      exit();
	}


   // product arh
	if(isset($_GET['product_delete'])) {
		// толық өшірілмейді: тек архивке түседі (arh = 1)
		$id = intval(@$_POST['id']);
		$upd = db::query("UPDATE `product` SET arh = 1 WHERE id = '$id' and company_id = '$company'");

      if ($upd) echo 'yes'; else echo 'error';
      exit();
	}

	// архивтен шығару (arh = 0)
	if (isset($_GET['product_restore'])) {
		if (!$user_id || !$company) exit('error');
		$id = intval(@$_POST['id']); $cmp = (int)$company;
		$upd = db::query("UPDATE `product` SET arh = 0 WHERE id = '$id' and company_id = '$cmp'");
		exit($upd ? 'yes' : 'error');
	}

   // product_delete
	// if(isset($_GET['product_delete'])) {
	// 	$id = strip_tags($_POST['id']);

   //    $upd = db::query("DELETE FROM `product_item_quantity` WHERE product_id = '$id'");
   //    $upd = db::query("DELETE FROM `product_item` WHERE product_id = '$id'");
   //    $del = db::query("DELETE FROM `product` WHERE id = '$id'");

   //    if ($del) echo 'yes'; else echo 'error';
   //    exit();
	// }




	// product_barcode search
	if(isset($_GET['product_barcode'])) {
		$search = strip_tags($_POST['result']);

		$barcode = db::query("select * from product_item where (barcode = '$search' and barcode is not null) or (article = '$search' and article is not null) limit 1");
		if (mysqli_num_rows($barcode)) {
			$barcode_d = mysqli_fetch_array($barcode);
			echo $barcode_d['product_id'];
		} else echo 'none';

      exit();
	}