<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

  require_once("../shared/common.php");
  require_once("../shared/guard_doggy.php");
  /*
   * Security: Protect the circulation check-in/shelving API.
   * Mirrors the authorization requirements of checkinForms.php:
   * - Valid authenticated session
   * - Circulation authorization
   * - POST requests only
   * --F.Tumulak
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

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      http_response_code(405);
      header('Allow: POST');
      exit;
  }

  // header('Cache-Control: no-store, no-cache, must-revalidate');
  // header('Pragma: no-cache');

  switch ($_POST['mode']) {
  case 'doShelveItem':
  case "doItemCheckin":
    require_once(REL(__FILE__, "../model/MemberAccounts.php"));
      $acct = new MemberAccounts;
  case 'doShelveAll':
    require_once(REL(__FILE__, "../classes/Copy.php"));
    require_once(REL(__FILE__, "../model/Copies.php"));
    $copies = new Copies;
    break;

  case 'fetchShelvingCart':
    require_once(REL(__FILE__, "../classes/Biblio.php"));
    require_once(REL(__FILE__, "../classes/Copy.php"));
    require_once(REL(__FILE__, "../model/Copies.php"));
    $copies = new Copies;
    require_once(REL(__FILE__, "../model/History.php"));
    $history = new History;
    break;

  }
/*
    require_once(REL(__FILE__, "../model/Biblios.php"));
      $biblios = new Biblios;
  require_once(REL(__FILE__, "../model/Collections.php"));
    $collections = new Collections;
  require_once(REL(__FILE__, "../model/Holds.php"));
    $holds = new Holds;
  require_once(REL(__FILE__, "../model/Bookings.php"));
    $bookings = new Bookings;
  require_once(REL(__FILE__, "../model/MemberAccounts.php"));
    $acct = new MemberAccounts;
*/

  #****************************************************************************
  $badBarcodeText = T("No copy with that barcode");

  switch ($_POST['mode']) {
  case 'doShelveItem':
    $copyids = array();
    foreach($_POST as $key => $value) {
      if (substr($key,0,4) == "copy") {
        $copyids[] = $value;
      }
    }
    if (count($copyids) < 1) die("<h3>".T("No items have been selected.")."</h3>");
    foreach ($copyids as $copyid) {
      $cpy = new Copy($copyid);
      $copy = $cpy->getData();
      $newStatus = OBIB_STATUS_IN;
      $cpy->setShelved();
      unset($cpy); // important if many copies involved to recover resources
    }
  break;

  case 'getOpts':
    // Security fix: previously dumped the entire $_SESSION array
    // (userids, auth flags, settings) to the client. The only keys
    // the JS consumes are item_barcode_width and current_site,
    // so return just those. --F.Tumulak
    echo json_encode(array(
      'item_barcode_width' => $_SESSION['item_barcode_width'] ?? 6,
      'current_site' => $_SESSION['current_site'] ?? '1',
    ));
    break;

/*
  case "getBarcdTitle":
    $copy = $copies->getByBarcode($_GET['barcodeNmbr']);
    if (empty($copy->copyid)) { echo $badBarcodeText.; exit; }
    break;
*/
  case "doItemCheckin":
    $cpy = new Copy($_POST['barcodeNmbr'], True);
    $copy = $cpy->getData();
    if (!$copy) { echo $badBarcodeText; exit; }

    if ($copy['status'] != 'out') {echo T("This item not checked out"); exit; }
    if (!$copy['histid']) {echo "no hist id recorded"; exit; }
//echo "status & histid OK<br>/n";

    ### post to all related files
    $cpy->setCheckedIn();

    ### post over-due fees
    $owed = $copy['lateFee'] * $copy['daysLate'];
    if ($owed > 0) {
      $acct->insert(array(
        'mbrid'=>$copy['ckoutMbr'],
        'transaction_type_cd'=>'+c',
        'amount'=>$owed,
        'description'=>T("Late fee").': '.$copy['barcode'],
      ));
    }

    $msg = $copy['barcode'].' '.T("added to shelving cart");
    echo $msg;
    break;

  case 'fetchShelvingCart':
    $scart = $copies->getShelvingCart();
    $rec = array();
        foreach ($scart as $copy) {
      //$biblio = $biblios->getOne($copy['bibid']);
      $ptr = new Biblio($copy['bibid']);
      $bib = $ptr->getData();
      $status = $history->getOne($copy['histid']);
      $rec[] = array(
        'bibid'=>$copy['bibid'],
        'copyid'=>$copy['copyid'],
        'barcd'=>$copy['barcode_nmbr'],
        'beginDt'=>$status['status_begin_dt'],
        'title'=>$bib['hdr']['title'],
      );
    }
    echo json_encode($rec);
    break;

  case 'doShelveAll':
    $copies->massCheckin();
    break;

  //// ====================================////
  default:
    echo "<h5>" . T("invalid mode") . " : " . $_POST['mode'] . "</h5>";
  }

?>
