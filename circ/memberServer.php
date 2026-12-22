<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

  require_once("../shared/common.php");
  require_once("../shared/guard_doggy.php");
  require_once("../classes/ObServer.php");

  /*
   * Security: Protect the circulation member API.
   *
   * Mirrors the authorization requirements of memberForms.php:
   * - Valid authenticated session
   * - Circulation authorization
   * - Member-level circulation authorization
   */

  
  if (empty($_SESSION['userid'])) {
      http_response_code(401);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Authentication required']);
      exit;
  }

  
  if (empty($_SESSION['hasCircAuth'])) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Circulation privileges required']);
      exit;
  }

  
  if (empty($_SESSION['hasCircMbrAuth'])) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Member circulation privileges required']);
      exit;
  }

  // Validate the requested operation.
   $mode = $_POST['mode'] ?? '';

  if (!is_string($mode) || $mode === '') {
      http_response_code(400);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Invalid or missing mode']);
      exit;
  }

  // Member deletion is restricted to users with reports authorization.
  // This mirrors the Delete button visibility in memberForms.php.
  if ($mode === 'd-3-L-3-tMember' && empty($_SESSION['hasReportsAuth'])) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Reports privileges required']);
      exit;
  }

  // Prevent sensitive responses from being cached.
  header('Cache-Control: no-store, no-cache, must-revalidate');
  header('Pragma: no-cache');


  // Check that anything revealing personal data passes an HMAC check
  $sensitive_modes = Array( 'doNameFragSearch');
  if (False !== array_search($_POST['mode'], $sensitive_modes)) {
    if (!ObServer::check_hmac()) {
      $err = new ObErr('Authentication failed');
      echo $err->toStr();
      exit;
    }
  }

  // now back to work!
  switch ($_POST['mode']) {
    case 'getMbrType':
      require_once(REL(__FILE__, "../model/MemberTypes.php"));
      $mbrTypes = new MemberTypes;
      break;
    case 'getCustomFlds':
      require_once(REL(__FILE__, "../model/MemberCustomFields.php"));
      require_once(REL(__FILE__, "../model/MemberCustomFields_DM.php"));
      $customFlds = new MemberCustomFields_DM;
      break;
    case 'getAcnts':
    case 'addAcntTrans':
    case 'd-3-L-3-tAcntTrans':
      require_once(REL(__FILE__, "../model/MemberAccounts.php"));
      $acct = new MemberAccounts;
      break;
    case 'getAcntTranTypes':
      require_once(REL(__FILE__, "../model/TransactionTypes.php"));
      $transtypes = new TransactionTypes;
      break;
    case 'doGetMbr':
    case 'getNewBarCd':
    case 'doBarcdSearch':
    case 'doNameFragSearch':
    case 'addNewMember':
    case 'updateMember':
    case 'd-3-L-3-tMember':
      require_once(REL(__FILE__, "../model/Members.php"));
      $members = new Members;
      require_once(REL(__FILE__, "../model/MemberCustomFields.php"));
      require_once(REL(__FILE__, "../model/MemberCustomFields_DM.php"));
      $customFlds = new MemberCustomFields_DM;
      break;
    case 'getAcntActivity':
      require_once(REL(__FILE__, "../model/MemberAccounts.php"));
      $acct = new MemberAccounts;
      require_once(REL(__FILE__, "../model/TransactionTypes.php"));
      $transtypes = new TransactionTypes;
      break;
    case 'getChkOuts':
      ini_set('display_errors', '1');
      require_once(REL(__FILE__, "../model/Copies.php"));
      $copies = new Copies;
      require_once(REL(__FILE__, "../classes/Copy.php"));
      require_once(REL(__FILE__, "../classes/Biblio.php"));
      require_once(REL(__FILE__, "../model/Biblios.php"));
      $biblios = new Biblios;
      break;
    case 'doCheckout':
      require_once(REL(__FILE__, "../model/Bookings.php"));
      $bookings = new Bookings;
      break;
    case 'getHist':
      require_once(REL(__FILE__, "../model/History.php"));
      $history = new History;
      require_once(REL(__FILE__, "../classes/Biblio.php"));
      break;
    case 'doHold': //  Uncaught Error: Call to a member function getByBarcode() on null, fill in missing definitions --> F.Tumulak
      require_once(REL(__FILE__, "../classes/Copy.php"));
      require_once(REL(__FILE__, "../model/Copies.php"));
      $copies = new Copies;
    case 'getHolds': // Fatal error: Uncaught Error: Class 'Copy' not found memberServer.php on line 310 -- F.Tumulak
      require_once(REL(__FILE__, "../model/Holds.php"));
      $holds = new Holds;
      require_once(REL(__FILE__, "../model/Copies.php"));
      require_once(REL(__FILE__, "../classes/Copy.php"));
      require_once(REL(__FILE__, "../classes/Biblio.php"));
      require_once(REL(__FILE__, "../model/Biblios.php"));
      break;
    case 'd-3-L-3-tHold':
      require_once(REL(__FILE__, "../model/Holds.php"));
      $holds = new Holds;
      require_once(REL(__FILE__, "../model/Copies.php"));
      $copies = new Copies;
      require_once(REL(__FILE__, "../classes/Copy.php"));
      require_once(REL(__FILE__, "../classes/Biblio.php"));
      break;
  }


  require_once(REL(__FILE__, "../classes/Report.php"));

  require_once(REL(__FILE__, "../model/Collections.php"));
  $colls = new CircCollections;
  require_once(REL(__FILE__, "../model/MediaTypes.php"));
  $mediaTypes = new MediaTypes;
  require_once(REL(__FILE__, "../model/Sites.php"));
  $sites = new Sites;


  #****************************************************************************
  function mbrArray() {
    $mbr = array(
      'mbrid'=>$_POST["mbrid"],
      'siteid'=>$_POST["siteid"],
      'barcode_nmbr'=>$_POST["barcode_nmbr"],
      'qrcode'=>($_POST["qrcode"] ?? ''),
      'last_name'=>$_POST["last_name"],
      'first_name'=>$_POST["first_name"],
      'address1'=>$_POST["address1"],
      'address2'=>$_POST["address2"],
      'city'=>$_POST["city"],
      'state'=>($_POST["state"] ?? ''),
      'zip'=>$_POST["zip"],
      // 'zip_ext'=>$_POST["zip_ext"],
      'home_phone'=>$_POST["home_phone"],
      'work_phone'=>$_POST["work_phone"],
      'email'=>$_POST["email"],
      // 'password'=>$_POST["password"],
      // 'confirm-pw'=>$_POST["confirm-pw"],
      'classification'=>$_POST["classification"],
    );
    return $mbr;
  }

  #****************************************************************************
  switch ($_POST['mode']) {
    case 'getOpts':
      // Security fix: previously dumped the entire $_SESSION array
      // (userids, auth flags, secret_key) to the client. The only key
      // the JS consumes is item_barcode_width, so return just that
      // plus current_site. --F.Tumulak
      echo json_encode(array(
        'item_barcode_width' => $_SESSION['item_barcode_width'] ?? 6,
        'current_site' => $_SESSION['current_site'] ?? '1',
      ));
        break;
    case 'getMbrType':
      $type = $mbrTypes->getOne($_REQUEST['classification']);
      echo json_encode($type);
      break;
    case 'getCustomFlds':
      $flds = array(); // properly define this v8.0 support -- F.Tumulak
      $rslt = $customFlds->getAll();
      foreach ($rslt as $row){
        $flds[] = $row;
      }
      echo json_encode($flds);
      break;
    case 'getSite':
      $site = $sites->getOne($_REQUEST['siteid']);
            echo json_encode($site);
      break;
    case 'getAcnts':
      $mbr['balance'] = $acct->getBalance($mbrid);
      break;
    case 'getAcntTranTypes':
      $type = $transtypes->getSelect();
      echo json_encode($type);
      break;

    case 'doGetMbr':
      $mbrDflt = $members->maybeGetOne($_POST['mbrid']);
      if (!is_array($mbrDflt)) {
        // Return an error response or empty data
        // Fixed Warning: array_merge(): Expected parameter 1 to be an array, bool given in C:\wamp64\www\openbiblio\circ\memberServer.php on line 168 -- Ferdinand Tumulak
        echo json_encode(['error' => 'Member not found.']);
        break;
      }
      $cstmFlds = $members->getCustomfields($_POST['mbrid']);
      $mbrCstm = array();
      foreach ($cstmFlds as $fld) {
        $mbrCstm[$fld['code']] = $fld['data'];
      }
      $mbr = array_merge($mbrDflt, $mbrCstm);
      echo json_encode($mbr);
      break;
    case 'getNewBarCd':
      $barCd = $members->getNewBarCode($_POST['width']);
      echo $barCd;
      break;
    case 'doBarcdSearch':
      // FIX: search by QR code (student/faculty ID number) instead of
      // the internal library card barcode --F.
      // Falls back to the old card-barcode lookup if no QR match, so
      // members not yet encoded with a QR number remain findable.
      $mbrDflt = $members->getMbrByQrcode($_POST['barcdNmbr']);
      if (!is_array($mbrDflt)) {
        $mbrDflt = $members->getMbrByBarcode($_POST['barcdNmbr']);
      }
      $mbrDflt['mbrid'] = isset($mbrDflt['mbrid']) ? $mbrDflt['mbrid'] : '0'; // fix value of type null $mbrDflt['mbrid'] --F.Tumulak
      $cstmFlds = $members->getCustomfields($mbrDflt['mbrid']);
      $mbrCstm = array();
      foreach ($cstmFlds as $fld) {
        $mbrCstm[$fld['code']] = $fld['data'];
      }
      $mbr = array_merge($mbrDflt, $mbrCstm);
      echo json_encode($mbr);
        break;
    case 'doNameFragSearch':
      $mbrs = array();
      $rows_name = $members->getMbrByName($_POST['nameFrag']);
      foreach ($rows_name as $row) {
        $mbrs[] = $row;
      }
      $rows_legal_name = $members->getMbrByLegalName($_POST['nameFrag']);
      foreach ($rows_legal_name as $row) {
        $mbrs[] = $row;
      }
      echo json_encode($mbrs);
      break;

    case 'getAcntActivity':
      $transactions = $acct->getByMbrid($_POST['mbrid']);
      $tranList = array();
      foreach ($transactions as $tran) {
        $tranList[] = $tran;
      }
      echo json_encode($tranList);
      break;
    case 'addAcntTrans':
      list($id, $errs) = $acct->insert_el(array(
        'mbrid'=>$_POST['mbrid'],
        'transaction_type_cd'=>$_POST["transaction_type_cd"],
        'amount'=>trim($_POST["amount"]),
        'description'=>trim($_POST["description"]),
      ));
      echo json_encode($errs);
      break;
    case 'd-3-L-3-tAcntTrans':
      $acct->deleteOne($_POST['transid']);
      break;

  //// ====================================////
    case 'getChkOuts':
      $chkOutList = array();
      $cpys = $copies->getMemberCheckouts($_POST['mbrid']);
      foreach ($cpys as $row) {
        $ptr = new Copy($row['copyid']);
        $copy = $ptr->getData();

        $biblio = new Biblio($copy['bibid']);
        $bibData = $biblio->getData();
        $bibMarc = $bibData['marc'];
      /*
      $a = $bibMarc['240$a'];
      $b = $bibMarc['245$a'];
      $c = $bibMarc['245$b'];
      $d = $bibMarc['246$a'];
      $e = $bibMarc['246$b'];
      if (!empty($a) || !empty($b) || !empty($c)) $copy['title'] = $a.' '.$b.' '.$c;
      if (!empty($d) || !empty($e)) $copy['title'] = $d.' '.$e;
      */
            $copy['title'] = $bibData['hdr']['title'];
        $chkOutList[] = $copy;
      }
        echo json_encode($chkOutList);
      break;
    //// ====================================////
    case 'doCheckout':
      $errors = '';

      // Pad barcode
      if (strlen($_POST["barcodeNmbr"]) < $_SESSION['item_barcode_width']) {
        $_POST["barcodeNmbr"] = str_pad($_POST["barcodeNmbr"], $_SESSION['item_barcode_width'], '0', STR_PAD_LEFT);
      }

      // ✅ Add loan_Allotment fallback
      $loanAllotment = isset($_POST['loan_Allotment']) ? intval($_POST['loan_Allotment']) : 0;

      // ✅ Pass $loanAllotment to quickCheckout_e
      $err = $bookings->quickCheckout_e($_POST["barcodeNmbr"], array($_POST["mbrid"]), $_POST['calCd'], $loanAllotment);

      // handle errors
      if ($err) {
        if (is_array($err)) {
          $errors = "";
          $nErr = 0;
          foreach ($err as $error) {
            if ($nErr > 0) $errors .= '<br />';
            $errors .= $error->toStr();
            $nErr++;
          }
        } elseif (is_object($err)) {
          $errors = method_exists($err, "toStr") ? $err->toStr() : $err->getMessage();
        } else {
          $errors = $err;
        }
      }
      echo $errors;
      break;


  //// ====================================////
  case 'getHist':
    $rslt = $history->getMemberHistory($_POST['mbrid']);
//    if ($rslt->num_rows == 0) die(T("Nothing Found"));
    $histRcds = array();
    foreach ($rslt as $row) {
//echo"row==>";print_r($row);echo"<br/>\n";
      $biblio = new Biblio($row['bibid']);
      $bibData = $biblio->getData();
      $row['title'] = $bibData['hdr']['title'];
      $histRcds[] = $row;
//echo"row==>";print_r($row);echo"<br/>\n";
    }
    echo json_encode($histRcds);
    break;

  //// ====================================////
  case 'getHolds':
//echo "in memberSrvr, getHolds; POST[] = ";print_r($_POST);echo"<br />\n";
    $rslt = $holds->getByMember($_POST['mbrid']);
    $holdList = array();
    foreach ($rslt as $row) {
      $rcd['hold_dt'] = $row['hold_begin_dt'];
      $rcd['holdid'] = $row['holdid'];
      $copy = new Copy($row['copyid']);
      $cpyData = $copy->getData();
      $rcd['barcode'] = $cpyData['barcode'];
      $rcd['copyid'] = $cpyData['copyid'];
      $rcd['bibid'] = $cpyData['bibid'];
      $rcd['status'] = $cpyData['status'];
      $rcd['due_dt'] = $cpyData['due_dt'] ?? '';
      $biblio = new Biblio($cpyData['bibid']);
      $bibData = $biblio->getData();
      $rcd['title'] = $bibData['hdr']['title'];
      $holdList[] = $rcd;
    }
    echo json_encode($holdList);
    break;
  case "doHold":
    $copy = $copies->getByBarcode($_POST['barcodeNmbr']);
    if (is_null($copy)) die(T("Barcode does not exist").'.');
    $holds->insert(array(
      'bibid'=>$copy['bibid'],
      'copyid'=>$copy['copyid'],
      'mbrid'=>$_POST['mbrid'],
    ));
    /*
    * it is not clear that there is a good reason to track hold in status_hist.
    * If it is, it can mask the in/out condition. Also if the hold is removed,
    * what status should the biblio return to? - FL
    $status = $history->getOne($copy['histid']);
    if ($status['status_cd'] == OBIB_DEFAULT_STATUS || $status['status_cd'] == OBIB_STATUS_IN || $status['status_cd'] == OBIB_STATUS_SHELVING_CART) {
      $hist = array(
        'bibid'=>$copy['bibid'],
        'copyid'=>$copy['copyid'],
        'status_cd'=>OBIB_STATUS_ON_HOLD,
      );
      $history->insert($hist);
    }
    */
    echo T("Success");
    break;
  case 'd-3-L-3-tHold':
    $holds->deleteOne($_POST['holdid']);
    break;

  //// ====================================////
  case 'updateMember':
    $mbr = mbrArray();
      $errors = $members->update_el($mbr);
    if (!empty($errors)) {
      echo json_encode($errors);
      exit;
    }
    $cstmArray = array();
    foreach ($_POST as $key => $value) {
      if (substr($key,0,7) == 'custom_') {
        $theKey = substr($key,7);
        $cstmArray[$theKey] = $value;
      }
    }
    if (count($cstmArray) > 0) {
        $result =  $members->setCustomFields($_POST['mbrid'], $cstmArray);
      echo $result;
    } else {
      echo "1";
    }
    break;
  case 'addNewMember':
    if(empty($_POST["barcode_nmbr"])) $_POST["barcode_nmbr"] = $members->getNewBarCode(6);
    $mbr = mbrArray();
        // LJ - fields which are empty needs to be unset;
        foreach ($mbr as $key => $value) {
            if (empty($value)) {
                unset($mbr[$key]);
            }
        }
    $response = $members->insert_el($mbr);
    if ($response instanceof OBErr) {
      echo $response->toStr();
      exit;
    }
        $mbrid = $response[0];
    //echo "in memberServer, addNewMember, mbrId: $mbrid<br />\n";
    $cstmArray = array();
    foreach ($_POST as $key => $value) {
      if (substr($key,0,7) == 'custom_') {
        $theKey = substr($key,7);
        $cstmArray[$theKey] = $value;
      }
    }
    if (count($cstmArray) > 0) {
      //echo "in memberServer, addNewMember, CstmArray: ";print_r($cstmArray);echo "<br />\n";
      $result = $members->setCustomFields($mbrid, $cstmArray);
        if(!empty($result)){
          echo $result;
          } else {
            echo "1";
          }
    }
    break;
  case 'd-3-L-3-tMember':
        $members->deleteCustomFields($_POST['mbrid']);
      echo 'memberServer.php:409 -->' . $members->deleteOne($_POST['mbrid']);
    break;

  //// ====================================////
  default:
    echo "<h5>". T("invalid mode") .": ". $_POST['mode'] ."</h5>";
  }

