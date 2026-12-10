<? include "../../config/core.php";

	// Штрихкод (product_barcode): қосу / өшіру / ішкі EAN-13 жасау. POST + CSRF (сессиядағы stk_csrf, склад бөліміндегідей), JSON
	if (isset($_GET['bc_add']) || isset($_GET['bc_del']) || isset($_GET['bc_gen'])) {
		require_once __DIR__.'/../../config/barcode.php';
		header('Content-Type: application/json; charset=utf-8');
		$out = function ($r) { exit(json_encode($r, JSON_UNESCAPED_UNICODE)); };
		if (!$user_id) $out(['ok' => false, 'msg' => 'Кіру керек']);
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['stk_csrf']) || !hash_equals($_SESSION['stk_csrf'], (string)@$_POST['csrf'])) $out(['ok' => false, 'msg' => 'Бетті жаңартып, қайта көріңіз']);
		if (!bc::ok()) $out(['ok' => false, 'msg' => 'Штрихкод кестесі жоқ (sql/duken/004_barcode.sql)']);
		$cmp = (int)$company; $pid = (int)@$_POST['id'];
		if (isset($_GET['bc_del'])) {
			$bp = stk::row("select product_id from product_barcode where id = ? and company_id = ?", [(int)@$_POST['bid'], $cmp]);
			stk::q("delete from product_barcode where id = ? and company_id = ?", [(int)@$_POST['bid'], $cmp]);
			if ($bp) bc::touch($bp['product_id']);
			$out(['ok' => true]);
		}
		if (isset($_GET['bc_gen'])) {
			$code = bc::gen($cmp);
			if ($code === '') $out(['ok' => false, 'msg' => 'Штрихкод жасалмады, қайта көріңіз']);
			$out(bc::add($cmp, $pid, $code));
		}
		$out(bc::add($cmp, $pid, @$_POST['code']));
	}

	// Сет құрамы (product_set_item): қосу / санын өзгерту / өшіру (тек осы компанияның сеті)
	if (isset($_GET['si_add']) || isset($_GET['si_qty']) || isset($_GET['si_del'])) {
		if (!$user_id) exit('error');
		$cmp = (int)$company;
		$has = function ($sql) { $q = db::query($sql); return $q && mysqli_num_rows($q) > 0; };
		$dec = function ($v) { $v = round((float)str_replace(',', '.', trim((string)$v)), 3); return $v > 0 ? rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.') : ''; };
		try {
			if (isset($_GET['si_add'])) {
				$sid = (int)@$_POST['id']; $it = (string)@$_POST['item']; $qty = $dec(@$_POST['quantity']);
				if ($qty === '') exit('qty');
				if (!$has("select id from product where id = '$sid' and company_id = '$cmp'")) exit('error');
				$iid = (int)substr($it, 1);
				if ($it[0] === 'p' && $iid != $sid && $has("select id from product where id = '$iid' and company_id = '$cmp'"))
					$q = db::query("insert into product_set_item (set_id, product_id, quantity) values ('$sid', '$iid', '$qty')");
				else exit('error');
			} else {
				$id = (int)@$_POST['id'];
				if (!$has("select si.id from product_set_item si join product p on p.id = si.set_id where si.id = '$id' and p.company_id = '$cmp'")) exit('error');
				if (isset($_GET['si_qty'])) {
					$qty = $dec(@$_POST['quantity']);
					if ($qty === '') exit('qty');
					$q = db::query("update product_set_item set quantity = '$qty' where id = '$id'");
				} else $q = db::query("delete from product_set_item where id = '$id'");
			}
			exit($q ? 'yes' : 'error');
		} catch (Throwable $e) { exit('error'); }
	}

	// Жиынтық белгісі (product.is_set): 1 = сет (сатылғанда ішіндегі тауарлар қоймадан шығады), 0 = жеке тауар
	if (isset($_GET['set_flag'])) {
		if (!$user_id || !fun::has_col('product', 'is_set')) exit('error');
		$id = (int)@$_POST['id']; $v = (int)!empty($_POST['v']); $cmp = (int)$company;
		exit(db::query("update product set is_set = '$v' where id = '$id' and company_id = '$cmp'") ? 'yes' : 'error');
	}

   // pitem_delete
	if(isset($_GET['pitem_delete'])) {
		$id = strip_tags($_POST['id']);
      $del = db::query("DELETE FROM `product_item` WHERE `id`='$id'");
      if ($del) echo 'yes'; else echo 'error';
      exit();
   }



	if(isset($_GET['pitem_qn'])) {
		$id = strip_tags($_POST['id']);
		$quantity = strip_tags($_POST['quantity']);
		if ($quantity >= 0) {
			$ubd = db::query("UPDATE `product_item` SET quantity = '$quantity' WHERE id = '$id'");
			echo 'yes';
		} else echo 'null';
      exit();
	}



   // pitem_upd 
	if(isset($_GET['pitem_upd'])) {
		$id = strip_tags($_POST['id']);
      $article = strip_tags($_POST['article']);
		$barcode = strip_tags($_POST['barcode']);
		$quantity = strip_tags($_POST['quantity']);
		$price = strip_tags($_POST['price']);
		$purchase_price = strip_tags($_POST['purchase_price']);
		$discount_price = strip_tags($_POST['discount_price']);
      $color = strip_tags($_POST['color']);
		$size = strip_tags($_POST['size']);
		$img = strip_tags($_POST['img']);
		$img2 = strip_tags($_POST['img2']);

		$pitem_d = product::pr_item($id);
		$product_id = $pitem_d['product_id'];
      $product_d = product::product($product_id);

      if ($article) $upd = db::query("UPDATE `product_item` SET `article` = '$article' WHERE id = '$id'");
      if ($barcode) $upd = db::query("UPDATE `product_item` SET `barcode` = '$barcode' WHERE id = '$id'");
      if ($quantity) $upd = db::query("UPDATE `product_item` SET `quantity` = '$quantity' WHERE id = '$id'");
      if ($price) $upd = db::query("UPDATE `product_item` SET `price` = '$price' WHERE id = '$id'");
      if ($purchase_price) $upd = db::query("UPDATE `product_item` SET `purchase_price` = '$purchase_price' WHERE id = '$id'");
      if ($discount_price) $upd = db::query("UPDATE `product_item` SET `discount_price` = '$discount_price' WHERE id = '$id'");
      if ($img) $upd = db::query("UPDATE `product_item` SET `img` = '$img' WHERE id = '$id'");
      if ($img2) $upd = db::query("UPDATE `product_item` SET `img_room` = '$img2' WHERE id = '$id'");

      if ($color) {
         $color_id = product::pr_color_name($color);
         if ($color_id == 0) {
            $color_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_item_color`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_item_color`(`id`, `name_ru`) VALUES ('$color_id', '$color')");
         }
         $upd = db::query("UPDATE `product_item` SET `color_id` = '$color_id' WHERE id = '$id'");
      }
      if ($size) {
         $size_id = product::pr_size_name($size);
         if ($size_id == 0) {
            $size_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_item_size`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_item_size`(`id`, `name`) VALUES ('$size_id', '$size')");
         }
         $upd = db::query("UPDATE `product_item` SET `size_id` = '$size_id' WHERE id = '$id'");
      }

      echo 'yes';
      exit();
	}
   


   // pr_upd
	if(isset($_GET['pr_upd'])) {
		// тағам карточкасынан сақтау (атау kz/ru, каталог, баға)
		if (isset($_POST['card'])) {
			$id = intval(@$_POST['id']); $cmp = (int)$company;
			$esc = function ($v) {
				$h = fun::addon_hl(fun::name_save($v)); // «+ кола» бірден БАС ӘРІП, қызыл
				if (fun::name_text($h) === '') return '';
				if (mb_strlen($h) > 255) $h = fun::name_save(mb_substr($h, 0, 255));
				return mysqli_real_escape_string(db::$connect, $h);
			};
			$nkz = $esc(@$_POST['name_kz']); $nru = $esc(@$_POST['name_ru']);
			if ($nkz === '' && $nru === '') exit('empty');
			if ($nkz === '') $nkz = $nru;
			if ($nru === '') $nru = $nkz;
			$price = (int)preg_replace('/\D+/', '', (string)@$_POST['price']);
			try {
				$cat = intval(@$_POST['catalog']);
				if ($cat && !mysqli_num_rows(db::query("select id from product_catalog where id = '$cat' and company_id = '$cmp'"))) $cat = 0;
				// сипаттама: тек мәтін (тегтерсіз), 1000 таңбаға дейін, бос болса NULL
				$desc_sql = '';
				if (isset($_POST['description']) && fun::has_col('product', 'description')) {
					$d = trim(preg_replace("/[ 	]+/u", ' ', strip_tags((string)$_POST['description'])));
					$d = mb_substr($d, 0, 1000);
					$desc_sql = ", `description` = ".($d === '' ? "NULL" : "'".mysqli_real_escape_string(db::$connect, $d)."'");
				}
				if (isset($_POST['article']) && fun::has_col('product', 'article')) { // артикул: мәтін, 64 таңбаға дейін, бос болса NULL
					$a = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$_POST['article']))), 0, 64);
					$desc_sql .= ", `article` = ".($a === '' ? "NULL" : "'".mysqli_real_escape_string(db::$connect, $a)."'");
				}
				// көтерме баға (Оптом точкасы): бос не 0 болса NULL — бөлшек бағамен сатылады
				if (isset($_POST['opt_price']) && fun::has_col('product', 'opt_price')) { $op = (int)preg_replace('/\D+/', '', (string)$_POST['opt_price']); $desc_sql .= ", `opt_price` = ".($op > 0 ? "'$op'" : "NULL"); }
				if (isset($_POST['unit']) && fun::has_col('product', 'unit')) $desc_sql .= ", `unit` = ".(@$_POST['unit'] === 'kg' ? "'kg'" : "NULL"); // Опт: кг-мен сату
				// точка (company.branch_menu): тағам міндетті түрде бір точкада
				require_once __DIR__.'/../../config/pbranch.php';
				if (isset($_POST['branch']) && pbr::load($cmp)) { $pb = (int)$_POST['branch']; if (!pbr::ok($pb)) exit('branch'); $desc_sql .= ", `branch_id` = '$pb'"; }
				$upd = db::query("UPDATE `product` SET `name_kz` = '$nkz', `name_ru` = '$nru', `catalog_id` = ".($cat ? "'$cat'" : "NULL").", `price` = '$price'$desc_sql, `upd_dt` = '$datetime' WHERE id = '$id' and company_id = '$cmp'");
				// Әр точканың өз бағасы (037): бос не 0 — жол өшеді (точка әдепкі бағасымен сатады). Тек осы компанияның тауары мен точкасы
				if ($upd && is_array(@$_POST['bp']) && mysqli_num_rows(db::query("SHOW TABLES LIKE 'product_branch_price'"))
					&& mysqli_num_rows(db::query("select id from product where id = '$id' and company_id = '$cmp'"))) {
					foreach ($_POST['bp'] as $bid => $bv) {
						$bid = (int)$bid; $bv = (int)preg_replace('/\D+/', '', (string)$bv);
						if (!$bid || !mysqli_num_rows(db::query("select id from company_branch where id = '$bid' and company_id = '$cmp'"))) continue;
						if ($bv > 0) db::query("INSERT INTO `product_branch_price` (`product_id`, `branch_id`, `price`) VALUES ('$id', '$bid', '$bv') ON DUPLICATE KEY UPDATE `price` = '$bv'");
						else db::query("DELETE FROM `product_branch_price` WHERE product_id = '$id' and branch_id = '$bid'");
					}
				}
				exit($upd ? 'yes' : 'error');
			} catch (Throwable $e) { exit('error'); }
		}
		$id = strip_tags($_POST['id']);
      $name = strip_tags($_POST['name']);
		$catalog_id = strip_tags($_POST['catalog']);
		$brand = strip_tags($_POST['brand']);
		$country = strip_tags($_POST['country']);
		$collection = strip_tags($_POST['collection']);
		$style = strip_tags($_POST['style']);

      if ($name) $upd = db::query("UPDATE `product` SET `name_kz` = '$name', `name_ru` = '$name', `upd_dt` = '$datetime' WHERE id = '$id'");
      if ($catalog_id) $upd = db::query("UPDATE `product` SET `catalog_id` = '$catalog_id', `upd_dt` = '$datetime' WHERE id = '$id'");
      if ($brand) {
         $brand_id = product::pr_brand_name($brand);
         if ($brand_id == 0) {
            $brand_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_ch_brand`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_ch_brand`(`id`, `name`) VALUES ('$brand_id', '$brand')");
         }
         $upd = db::query("UPDATE `product` SET `brand_id`='$brand_id', `upd_dt` = '$datetime' WHERE id = '$id'");
      }
      if ($country) {
         $country_id = product::pr_country_name($country);
         if ($country_id == 0) {
            $country_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_ch_country`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_ch_country`(`id`, `name_kz`, `name_ru`) VALUES ('$country_id', '$country', '$country')");
         }
         $upd = db::query("UPDATE `product` SET `brand_country_id`='$country_id', `upd_dt` = '$datetime' WHERE id = '$id'");
      }
      if ($collection) {
         $collection_id = product::pr_collection_name($collection);
         if ($collection_id == 0) {
            $collection_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_ch_collection`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_ch_collection`(`id`, `name_kz`, `name_ru`) VALUES ('$collection_id', '$collection', '$collection')");
         }
         $upd = db::query("UPDATE `product` SET `collection_id`='$collection_id', `upd_dt` = '$datetime' WHERE id = '$id'");
      }
      if ($style) {
         $style_id = product::pr_style_name($style);
         if ($style_id == 0) {
            $style_id = (mysqli_fetch_assoc(db::query("SELECT max(id) FROM `product_ch_style`")))['max(id)'] + 1;
            $ins = db::query("INSERT INTO `product_ch_style`(`id`, `name_kz`, `name_ru`) VALUES ('$style_id', '$style', '$style')");
         }
         $upd = db::query("UPDATE `product` SET `style_id`='$style_id', `upd_dt` = '$datetime' WHERE id = '$id'");
      }

      echo 'yes';
      exit();
	}













   // 
	if(isset($_GET['product_img_add'])) {
		$path = '../../assets/uploads/products/';
		$allow = array();
		$deny = array(
			'phtml', 'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'phps', 'cgi', 'pl', 'asp', 
			'aspx', 'shtml', 'shtm', 'htaccess', 'htpasswd', 'ini', 'log', 'sh', 'js', 'html', 
			'htm', 'css', 'sql', 'spl', 'scgi', 'fcgi', 'exe'
		);
		$error = $success = '';
		$datetime = date('Ymd-His', time());

		if (!isset($_FILES['file'])) $error = 'Файлды жүктей алмады';
		else {
			$file = $_FILES['file'];
			if (!empty($file['error']) || empty($file['tmp_name'])) $error = 'Файлды жүктей алмады';
			elseif ($file['tmp_name'] == 'none' || !is_uploaded_file($file['tmp_name'])) $error = 'Файлды жүктей алмады';
			else {
				$pattern = "[^a-zа-яё0-9,~!@#%^-_\$\?\(\)\{\}\[\]\.]";
				$name = mb_eregi_replace($pattern, '-', $file['name']);
				$name = mb_ereg_replace('[-]+', '-', $name);
				$parts = pathinfo($name);
				$name = $datetime.'-'.$name;

				if (empty($name) || empty($parts['extension'])) $error = 'Файлды жүктей алмады';
				elseif (!empty($allow) && !in_array(strtolower($parts['extension']), $allow)) $error = 'Файлды жүктей алмады';
				elseif (!empty($deny) && in_array(strtolower($parts['extension']), $deny)) $error = 'Файлды жүктей алмады';
				else {
					if (move_uploaded_file($file['tmp_name'], $path . $name)) $success = '<p style="color: green">Файл «' . $name . '» успешно загружен.</p>';
					else $error = 'Файлды жүктей алмады';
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
		// header("Access-Control-Allow-Origin: *");
		echo json_encode($data, JSON_UNESCAPED_UNICODE);
		exit();
	}





	// 
	if(isset($_GET['del_imgs'])) {
		$id = strip_tags($_POST['id']);
		$upd = db::query("DELETE FROM `product_img` WHERE id = '$id'");
      if ($upd) echo 'yes'; else echo 'error';
      exit();
	}


	// 
	if(isset($_GET['add_sess'])) {
		$_SESSION['product_id'] = strip_tags($_POST['id']);
		$_SESSION['item_id'] = strip_tags($_POST['item_id']);
		exit();
	}


	// 
	if(isset($_GET['add_item_photo2'])) {
		$id = $_SESSION['product_id'];
		$item_id = $_SESSION['item_id'];

		$input_name = 'file';
		$path = '../../assets/uploads/products/';
		$allow = array();
		$deny = array(
			'phtml', 'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'phps', 'cgi', 'pl', 'asp', 
			'aspx', 'shtml', 'shtm', 'htaccess', 'htpasswd', 'ini', 'log', 'sh', 'js', 'html', 
			'htm', 'css', 'sql', 'spl', 'scgi', 'fcgi', 'exe'
		);
		$data = array();
		$datetime = date('Y-m-d-H-i-s', time());
		$filem = array();

		if (!isset($_FILES[$input_name])) { $error = 'Файлы не загружены.'; }
		else {
			$files = array();
			$diff = count($_FILES[$input_name]) - count($_FILES[$input_name], COUNT_RECURSIVE);
			if ($diff == 0) $files = array($_FILES[$input_name]);
			else {
				foreach($_FILES[$input_name] as $k => $l) {
					foreach($l as $i => $v) {
						$files[$i][$k] = $v;
					}
				}
			}

			foreach ($files as $key=>$file) {
				$error = $success = '';
				if (!empty($file['error']) || empty($file['tmp_name'])) {
					$error = 'Не удалось загрузить файл.';
				} elseif ($file['tmp_name'] == 'none' || !is_uploaded_file($file['tmp_name'])) {
					$error = 'Не удалось загрузить файл.';
				} else {
					$pattern = "[^a-zа-яё0-9,~!@#%^-_\$\?\(\)\{\}\[\]\.]";
					$name = mb_eregi_replace($pattern, '-', $file['name']);
					$name = mb_ereg_replace('[-]+', '-', $name);
					$parts = pathinfo($name);
					$name = $datetime.'-'.$name;
					array_push($filem, $name);
					
					if (empty($name) || empty($parts['extension'])) {
						$error = 'Недопустимый тип файла';
					} elseif (!empty($allow) && !in_array(strtolower($parts['extension']), $allow)) {
						$error = 'Недопустимый тип файла';
					} elseif (!empty($deny) && in_array(strtolower($parts['extension']), $deny)) {
						$error = 'Недопустимый тип файла';
					} else {
						if (move_uploaded_file($file['tmp_name'], $path . $name)) {
							$sql = db::query("INSERT INTO `product_img`(`product_id`, `product_item_id`, `number`, `img`) VALUES ('$id', '$item_id', '$key', '$name')");
							$success = 'Файл «' . $name . '» успешно загружен.';
						} else $error = 'Не удалось загрузить файл.';
					}
				}
			}

			if (!empty($success)) $data[] = '<p style="color: green">' . $success . '</p>';  
			if (!empty($error)) $data[] = '<p style="color: red">' . $error . '</p>';  
		}
				
		$data = array(
			'error'   => $error,
			'success' => $success,
			'file' => $filem,
		);
		
		header('Content-Type: application/json');
		echo json_encode($data, JSON_UNESCAPED_UNICODE);
		exit();
	}

