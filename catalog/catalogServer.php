<?php
/**
 * Back-end API for Existing Biblio Management
 * This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 *
 * Refactored for PHP 8.3 compatibility, safer JS, and better maintainability. -F. Tumulak
 *
 * Original openbiblio @author Luuk Jansen
 * Original openbiblio @author Fred LaPlante
 * This file is an OPAC dependent.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// 0. Security: Protect the cataloging API.
//
// Mirrors the guard pattern of adminSrvr.php:
// - Valid authenticated session
// - POST requests only
// - Write/delete modes additionally require cataloging privileges.
//   Read/search/cart modes stay available to any authenticated staff,
//   mirroring logincheck.php which lets circ users use catalog search.
// --F.Tumulak
// ---------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);

    exit;
}

// Enable below affects the borrower - book URL
// header('Content-Type: application/json; charset=utf-8');
// header('Cache-Control: no-store, no-cache, must-revalidate');
// header('Pragma: no-cache');

function requireCatalogAuthorization(): void
{
    if (empty($_SESSION['hasCatalogAuth'])) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Forbidden'
        ]);

        exit;
    }
}

function requireAdminAuthorization(): void
{
    if (empty($_SESSION["hasAdminAuth"])) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Forbidden'
        ]);

        exit;
    }
}

function requireAuthenticated(): void
{
    if (empty($_SESSION['userid'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Authentication required'
        ]);

        exit;
    }
}

// ---------------------------------------------------------------------------
// 1. Dependencies
// ---------------------------------------------------------------------------
require_once ('../shared/common.php');

// Security fix: the whole endpoint is staff-only.  Previously only the
// write/delete modes checked a role, and three read modes
// (doPhraseSearch, getCopyInfo, getPhoto) had NO check at all — a
// POST-only, unauthenticated caller could search the catalogue and read
// copy/photo data.  Require a valid staff session for every mode. --F.Tumulak
requireAuthenticated();
require_once REL(__FILE__, '../functions/inputFuncs.php');
require_once REL(__FILE__, '../functions/utilFuncs.php');
require_once REL(__FILE__, '../model/Settings.php');
require_once REL(__FILE__, '../model/Biblios.php');
require_once REL(__FILE__, '../model/BiblioImages.php');
require_once REL(__FILE__, '../model/Copies.php');
require_once REL(__FILE__, '../model/CopyStatus.php');
require_once REL(__FILE__, '../model/CopiesCustomFields.php');
require_once REL(__FILE__, '../model/BiblioCopyFields.php');
require_once REL(__FILE__, '../classes/Biblio.php');
require_once REL(__FILE__, '../classes/Copy.php');

// ---------------------------------------------------------------------------
// 2. Constants (define once at file level — was inside switch cases before!)
// ---------------------------------------------------------------------------
// Photo directory comes from the shared constant in global_constants.php
// (OBIB_UPLOAD_DIR, overridable via environment variable) so the path is
// consistent across the whole application.  --F.Tumulak
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', OBIB_UPLOAD_DIR);
}

// ---------------------------------------------------------------------------
// 2b. Photo upload helpers
//
// Security hardening for the photo write modes (updatePhoto / addNewPhoto /
// deletePhoto). Previously the client-supplied url was written to disk with
// no extension check and no content validation, allowing an authenticated
// cataloger (or a CSRF attacker) to upload arbitrary content — e.g. a
// base64-encoded PHP payload saved as shell.php inside the webroot —
// resulting in remote code execution. --F.Tumulak
// ---------------------------------------------------------------------------

/**
 * Validate a client-supplied photo filename.
 * Returns the sanitized basename, or false if it is not a plain
 * jpg/jpeg/png file name. Blocks path traversal, hidden files and
 * any extension other than an image.
 */
function sanitizePhotoFilename($rawUrl) {
    $filename = basename(str_replace(['../', './', '\\'], '', (string) $rawUrl));
    if ($filename === ''
            || $filename[0] === '.'
            || !preg_match('/\.(jpe?g|png)$/i', $filename)) {
        return false;
    }
    return $filename;
}

/**
 * Decode a data-URI base64 image and verify it is actually an image.
 * Returns the decoded bytes, or false if the payload is not a valid
 * JPEG/PNG image (blocks PHP payloads and other content types).
 */
function decodePhotoData($rawImg, $imgFmt) {
    $img = str_replace('data:image/' . $imgFmt . ';base64,', '', (string) $rawImg);
    $img = str_replace(' ', '+', $img);
    $data = base64_decode($img, true);
    if ($data === false || strlen($data) === 0) {
        return false;
    }
    // getimagesize() from string: rejects non-image content such as PHP code
    $info = getimagesizefromstring($data);
    if ($info === false) {
        return false;
    }
    // Double-check the detected type matches the expected format
    $expected = ($imgFmt === 'png') ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
    if ($info[2] !== $expected) {
        return false;
    }
    return $data;
}

// ---------------------------------------------------------------------------
// 3. Session defaults
// ---------------------------------------------------------------------------
// Use null-coalescing to avoid overwriting with Settings values when user
// already has session data.  Only load from Settings when session key is
// genuinely unset (not just empty/falsy — "0" is valid for site IDs).
if (!isset($_SESSION['show_checkout_mbr'])) {
  $_SESSION['show_checkout_mbr'] = Settings::get('show_checkout_mbr');
}
if (!isset($_SESSION['multi_site_func'])) {
  $_SESSION['multi_site_func'] = Settings::get('multi_site_func');
}
if (!isset($_SESSION['show_item_photos'])) {
  $_SESSION['show_item_photos'] = Settings::get('show_item_photos');
}
if (!isset($_SESSION['items_per_page'])) {
  $_SESSION['items_per_page'] = Settings::get('items_per_page');
}

// Current site determination
if (!isset($_SESSION['current_site'])) {
  if (isset($_COOKIE['OpenBiblioSiteID'])) {
    $_SESSION['current_site'] = $_COOKIE['OpenBiblioSiteID'];
  } elseif (($_SESSION['multi_site_func'] ?? 0) > 0) {
    $_SESSION['current_site'] = $_SESSION['multi_site_func'];
  } else {
    $_SESSION['current_site'] = '1';
  }
}

  // ## fetch opts here for general use as needed
  // $opts['lookupAvail'] = in_array('lookup2',$_SESSION);
  // $opts['current_site'] = $_SESSION['current_site'];
  // $opts['showBiblioPhotos'] = $_SESSION['show_item_photos'];
  // $opts['barcdWidth'] = $_SESSION['item_barcode_width'];

  ## --------------------- ##

  #****************************************************************************
    //echo "in catalogSrvr, at start: ";print_r($_POST);echo "<br />\n";
// ---------------------------------------------------------------------------
// 4. Dispatch
// ---------------------------------------------------------------------------
$mode = $_POST['mode'] ?? '';

switch ($mode) {

  // ======================================================================
  case 'setCurrentSite':
    requireCatalogAuthorization();
    $crntSite = $_POST['siteid'] ?? '';
    $_SESSION['current_site'] = $crntSite;
    echo json_encode('crntSite set to ' . $crntSite);
    break;

  // ======================================================================
  case 'doBibidSearch':
    requireCatalogAuthorization();
    $bibid = (int) ($_POST['bibid'] ?? 0);
    $bib = new Biblio($bibid);
    echo json_encode($bib->getData());
    break;

  // ======================================================================
  case 'doBarcdSearch':
    requireCatalogAuthorization();
    $searchBarcd = $_POST['searchBarcd'] ?? '';
    $ptr = new Copies();
    $copy = $ptr->getByBarcode($searchBarcd);
    if ($copy !== null) {
      $bib = new Biblio($copy['bibid']);
      echo json_encode($bib->getData());
    } else {
      echo json_encode(['message' => T('No copy with that barcode')]);
    }
    break;

  // ======================================================================
  case 'doPhraseSearch':
    $criteria = $_POST;
    $theDb = new Biblios();
    $biblioLst = $theDb->getBiblioByPhrase($criteria);

    if (count($biblioLst) > 0) {
      $firstItem = (int) ($_POST['firstItem'] ?? 0);
      $itemsPerPage = (int) ($_SESSION['items_per_page'] ?? 20);
      $total = count($biblioLst);

      if ($itemsPerPage <= $total - $firstItem) {
        $lastItem = $firstItem + $itemsPerPage;
      } else {
        $lastItem = $total;
      }

      // Multi-page record header
      $srchRslt = [];
      $srchRslt[] = json_encode([
        'totalNum'  => $total,
        'firstItem' => $firstItem,
        'lastItem'  => $lastItem,
        'itemsPage' => $itemsPerPage,
      ]);

      $iterCounter = 0;
      foreach ($biblioLst as $bibid) {
        $iterCounter++;
        if ($iterCounter - 1 < $firstItem) {
          continue;
        }
        if ($iterCounter > $lastItem) {
          break;
        }
        $bib = new Biblio($bibid);
        $srchRslt[] = json_encode($bib->getData());
        unset($bib);
      }
      echo json_encode($srchRslt);
    } else {
      echo '[]';
    }
    break;

  // ======================================================================
  // ======================================================================
  // ======================================================================
  // ======================================================================
  case 'getCrntMbrInfo':
    requireCatalogAuthorization();
    require_once REL(__FILE__, '../functions/info_boxes.php');
    echo currentMbrBox();
    break;

  // ======================================================================
  case 'getMediaDisplayInfo':
    requireCatalogAuthorization();
    require_once REL(__FILE__, '../model/MaterialFields.php');
    $db = new MaterialFields();
    $media = $db->getDisplayInfo($_GET['howMany'] ?? '');
    echo json_encode($media);
    break;

  // ======================================================================
  case 'getMediaLineCnt':
    // requireCatalogAuthorization();
    require_once REL(__FILE__, '../model/MediaTypes.php');
    $db = new MediaTypes();
    $set = $db->getAll('code');
    $media = [];
    foreach ($set as $row) {
      $media[$row['code']] = $row['srch_disp_lines'];
    }
    echo json_encode($media);
    break;

  // ======================================================================
  case 'addToCart':
    requireCatalogAuthorization();
    require_once REL(__FILE__, '../model/Cart.php');
    $name = $_POST['name'] ?? 'bibid';
    $cart = getCart($name);
    if (isset($_POST['id'])) {
      foreach ($_POST['id'] as $id) {
        $exists = $cart->contains($id);
        if (!$exists) {
          $cart->add($id);
        }
      }
    }
    break;

  // ======================================================================
  case 'delToCart':
    requireCatalogAuthorization();
    require_once REL(__FILE__, '../model/Cart.php');
    $name = $_POST['name'] ?? 'bibid';
    $cart = getCart($name);
    if (isset($_POST['id'])) {
      foreach ($_POST['id'] as $id) {
        $exists = $cart->contains($id);
        if ($exists) {
          $cart->del($id);
        }
      }
    }
    break;

  // ======================================================================
  case 'getNewBarcd':
    // Security fix: barcode generation is a server-side cataloging
    // action — must not be publicly callable. --F.Tumulak
    requireCatalogAuthorization();
    $copies = new Copies();
    $temp = ['barcdNmbr' => $copies->getNewBarCode($_SESSION['item_barcode_width'])];
    echo json_encode($temp);
    break;

  // ======================================================================
  case 'chkBarcdForDupe':
    requireCatalogAuthorization();
    $copies = new Copies();
    if ($copies->isDuplicateBarcd($_POST['barcode_nmbr'] ?? '', $_POST['copyid'] ?? '')) {
      echo 'Barcode ' . ($_POST['barcode_nmbr'] ?? '') . ': ' . T('Barcode number already in use.');
    }
    break;

  // ======================================================================
  case 'getBiblioFields':
    // Security fix: field-spec lookup is a cataloging UI helper. --F.Tumulak
    requireCatalogAuthorization();
    require_once REL(__FILE__, '../model/MaterialFields.php');
    $db = new Biblios();
    $db->getBiblioFields();
    break;

  // ======================================================================
  case 'getCopyInfo':
    $bibid  = (int) ($_POST['bibid'] ?? 0);

    $bib     = new Biblio($bibid);
    $cpyList = $bib->fetch_copyList();
    $cpys    = [];

    foreach ($cpyList as $cid) {
      $cpy  = new Copy($cid);
      $data = $cpy->getData();
      $cpys[] = $data;
      unset($cpy);
    }

    echo json_encode($cpys);
    break;

  // ======================================================================
  case 'updateBiblio':
    requireCatalogAuthorization();
    $bibid = (int) ($_POST['bibid'] ?? 0);
    $bib = new Biblio($bibid);

    // Overwrite header
    // opac_flg is pinned to 'N' — the OPAC toggle was removed (the in-app
    // OPAC is gone, and the standalone new_opac/ reader treats 'N' as
    // "visible").  setHdr() still expects the key. --F.Tumulak
    $hdr = [
      'bibid'         => $bibid,
      'material_cd'   => $_POST['materialCd'] ?? '',
      'collection_cd' => $_POST['collectionCd'] ?? '',
      'opac_flg'      => 'N',
    ];
    $msg = $bib->setHdr($hdr);
    if ($msg !== null) {
      die($msg);
    }

    // Overwrite MARC fields
    $marc = [];
    foreach (($_POST['fields'] ?? []) as $key => $val) {
      $marc[$key] = ['data' => $val['data'], 'codes' => $val['codes']];
    }
    $msg = $bib->setMarc($marc);
    if ($msg !== null) {
      die($msg);
    }

    $msg = $bib->updateDB();
    echo $msg;
    break;

  // ======================================================================
  case 'deleteBiblio_ok':
    requireCatalogAuthorization();
    $bibid = (int) ($_POST['bibid'] ?? 0);
    $bibs = new Biblios();
    $bibs->deleteOne_new($bibid);
    echo T('Delete completed');
    break;

  // ======================================================================
  case 'deleteMultiBiblios':
    requireAdminAuthorization();
    $bibList = $_POST['bibList'] ?? [];
    $bibs = new Biblios();
    foreach ($bibList as $bibid) {
      $bibs->deleteOne_new($bibid);
    }
    echo T('Delete completed');
    break;

  // ======================================================================
  case 'newCopy':
    requireCatalogAuthorization();
    $barcode   = $_POST['barcode_nmbr'] ?? '';
    $copyBibid = (int) ($_POST['bibid'] ?? 0);
    $copies    = new Copies();

    if ($copies->isDuplicateBarcd($barcode, '')) {
      echo 'Barcode ' . $barcode . ': ' . T('Barcode number already in use.');
      break;
    }
    $db = new Copies();
    echo $db->insertCopy($copyBibid, '');
    break;

  // ======================================================================
  case 'updateCopy':
    requireCatalogAuthorization();
    $db = new Copies();
    echo $db->updateCopy(
      (int) ($_POST['bibid'] ?? 0),
      (string) ($_POST['copyid'] ?? '')
    );
    break;

  // ======================================================================
  case 'getBibsFrmCopies':
    //requireCatalogAuthorization();
    $db = new Copies();
    $rslt = $db->getBibsForCpys($_GET['cpyList'] ?? '');
    echo json_encode($rslt);
    break;

  // ======================================================================
  case 'deleteCopy':
    requireCatalogAuthorization();
    $db = new Copies();
    echo $db->deleteCopy($_POST['copyid'] ?? '');
    break;

  // ======================================================================
  case 'deleteMultiCopies':
    requireAdminAuthorization();
    $cpyList = $_POST['cpyList'] ?? [];
    $db = new Copies();
    foreach ($cpyList as $copyid) {
      echo $db->deleteCopy($copyid);
    }
    break;

  //// ====================================////
  // ======================================================================
  case 'getPhoto':
    $ptr = new BiblioImages();
    $set = $ptr->getByBibid((int) ($_POST['bibid'] ?? 0));
    $imgs = [];
    foreach ($set as $row) {
      $imgs[] = obibPhotoRow($row);
    }
    echo json_encode($imgs !== [] ? $imgs : '');
    break;

case 'updatePhoto': // this is currently not working but manually deleting, and adding works --F.Tumulak
    requireCatalogAuthorization();
    $ptr = new BiblioImages;
    $rslt = $ptr->deleteByBibid((int) ($_POST['bibid'] ?? 0));
    // NOTE: do not echo $rslt here — null would corrupt the JSON response. --F.Tumulak

    // Security hardening: validate filename and image content before
    // writing to disk (was: arbitrary file write). --F.Tumulak
    $filename = sanitizePhotoFilename($_POST['url'] ?? '');
    if ($filename === false) {
        echo json_encode(['error' => 'Invalid photo filename — only jpg/jpeg/png allowed']);
        break;
    }
    // Cache-busting: append a fresh epoch timestamp (e.g. "4989_1797768360.jpg")
    // so the browser fetches the new image instead of a cached copy of the old
    // one.  Any previous timestamp suffix is replaced, not stacked. --F.Tumulak
    $filename = obibTimestampedPhotoName($filename, null, UPLOAD_DIR);
    $file = UPLOAD_DIR . $filename;

    // Step 2: Sanitize and decode the base64 image string
    $imgFmt = (strtolower(substr($filename, -3)) === 'png') ? 'png' : 'jpeg';
    $data = decodePhotoData($_POST['img'] ?? '', $imgFmt);
    if ($data === false) {
        echo json_encode(['error' => 'Invalid image data — not a valid ' . $imgFmt . ' image']);
        break;
    }

    // Step 3: Save the new image
    $success = file_put_contents($file, $data);
    if ($success === false) {
        echo json_encode([
            'error' => "Unable to save file to $file",
            'postData' => $_POST
        ]);
        break;
    }

    // Step 4: Add image record to the database.
    // Store the bare file name (e.g. "4989.jpg") — the directory is resolved
    // from OBIB_UPLOAD_DIR / OBIB_UPLOAD_URL on read. --F.Tumulak
    $err = $ptr->appendLink_e((int) ($_POST['bibid'] ?? 0), $_POST['caption'], $data, $filename);
    if ($err) {
        echo json_encode(['error' => $err]);
        break;
    }

    // Step 5: Return all image records for that bibid
    $set = $ptr->getByBibid((int) ($_POST['bibid'] ?? 0));
    $imgs = [];
    foreach ($set as $row) {
        $imgs[] = obibPhotoRow($row);
    }
    echo json_encode($imgs);
    break;



  case 'addNewPhoto':
    requireCatalogAuthorization();
    $ptr = new BiblioImages;
    $rslt = $ptr->deleteByBibid((int) ($_POST['bibid'] ?? 0));
    // NOTE: do not echo $rslt here — it is null and would prepend "null" to the
    // JSON array below, producing invalid JSON (null[...]) so the client's
    // success callback never fires. --F.Tumulak

    // Security hardening: validate filename and image content before
    // writing to disk (was: arbitrary file write). --F.Tumulak
    $filename = sanitizePhotoFilename($_POST['url'] ?? '');
    if ($filename === false) {
        echo json_encode(['error' => 'Invalid photo filename — only jpg/jpeg/png allowed']);
        break;
    }
    // Cache-busting: fresh epoch timestamp in the file name (e.g.
    // "4989_1797768360.jpg") so browsers don't serve a cached old image.
    // Any previous timestamp suffix is replaced, not stacked. --F.Tumulak
    $filename = obibTimestampedPhotoName($filename, null, UPLOAD_DIR);
    $file = UPLOAD_DIR . $filename;

    // 🔐 Check if file exists before attempting to delete
    if (file_exists($file)) {
        unlink($file);
    } else {
        // Optional: Log or silently ignore
        // error_log("File not found: $file");
    }

    $imgFmt = (strtolower(substr($filename, -3)) === 'png') ? 'png' : 'jpeg';
    $data = decodePhotoData($_POST['img'] ?? '', $imgFmt);
    if ($data === false) {
        echo json_encode(['error' => 'Invalid image data — not a valid ' . $imgFmt . ' image']);
        break;
    }
    $success = file_put_contents($file, $data);
    if ($success) {
        $ptr = new BiblioImages;
      // Store the bare file name — the directory comes from OBIB_UPLOAD_DIR. --F.Tumulak
      $err = $ptr->appendLink_e((int) ($_POST['bibid'] ?? 0), $_POST['caption'], $data, $filename);
      if(isset($err)) {
        print_r($err);
        break;
      }
        $set = $ptr->getByBibid((int) ($_POST['bibid'] ?? 0));
              foreach ($set as $row) {
        $imgs[] = obibPhotoRow($row);
      }
      echo json_encode($imgs);
    } else {
      echo "Unable to save the file < $file >.\n";
      print_r($_POST);
    }
    break;

  case 'addNewRemotePhoto':
    requireCatalogAuthorization();
    $ptr = new BiblioImages;
    $caption = $_POST['caption'] ? $_POST['caption'] : 'Cover';
    // Security fix: stored XSS — url was stored raw and rendered
    // unescaped into HTML by imageBrowseJs.php / itemDisplayJs.php /
    // photoEditorJs.php. Validate it is a plain local image filename
    // (or a well-formed http(s) URL) before storing. --F.Tumulak
    $remoteUrl = trim((string) ($_POST['url'] ?? ''));
    if (preg_match('/^https?:\/\/[^\s"\'<>]+$/i', $remoteUrl)) {
        // Remote link: allow only http(s) URLs with no quote/angle chars
        $safeUrl = $remoteUrl;
    } else {
        // Local file: reuse the photo filename whitelist
        $safeUrl = sanitizePhotoFilename($remoteUrl);
        if ($safeUrl === false) {
            echo json_encode(['error' => 'Invalid photo URL — use a plain jpg/jpeg/png filename or an http(s) URL']);
            break;
        }
    }
    $err = $ptr->insert_el(['bibid' => (int) ($_POST['bibid'] ?? 0), 'caption' => $caption, 'url' => $safeUrl, 'imgurl' => $safeUrl]);
      if(isset($err)) {
        print_r($err);
        break;
      }
      $set = $ptr->getByBibid((int) ($_POST['bibid'] ?? 0));
      foreach ($set as $row) {
        $imgs[] = obibPhotoRow($row);
      }
      echo json_encode($imgs);
    break;

  case 'deletePhoto':
      requireCatalogAuthorization();
      $ptr = new BiblioImages;
      $rslt = $ptr->deleteByBibid((int) ($_POST['bibid'] ?? 0));
      echo json_encode($rslt);

      // Security hardening: same filename validation as the write
      // modes — only allow deletion of plain image files inside
      // UPLOAD_DIR. --F.Tumulak
      $filename = sanitizePhotoFilename($_POST['url'] ?? '');
      if ($filename === false) {
          echo json_encode(['error' => 'Invalid photo filename — only jpg/jpeg/png allowed']);
          break;
      }
      $file = UPLOAD_DIR . $filename;

      // 🔐 Check if file exists before attempting to delete
      if (file_exists($file)) {
          unlink($file);
      } else {
          // Optional: Log or silently ignore
          // error_log("File not found: $file");
      }
      break;

  //// ====================================////
  default:
    echo "<h5>Invalid mode: " . H((string) $_POST['mode']) . "</h5>";
  }