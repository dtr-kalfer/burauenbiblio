<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(REL(__FILE__, "../classes/Marc.php"));

/* Not for stand-alone use. Normally 'included' in some other php block */

/* Closure class for sorting subfields */
class SubfieldOrder {
  var $order;
  function __construct($order=NULL) {
    if ($order !== NULL) {
      $this->order = strtolower($order);
    } else {
      $order = abcdefghijklmnopqrstuvwxyz0123456789;
    }
  }
  function cmp($a, $b) {
    $apos = strpos($this->order, strtolower($a->identifier));
    $bpos = strpos($this->order, strtolower($b->identifier));
    if ($apos === false and $bpos === false) {
      return strcasecmp($a->identifier, $b->identifier);
    } else if ($apos === false) {
      return -1;
    } else if ($bpos === false) {
      return 1;
    } else {
      return $apos-$bpos;
    }
  }
}

function mkSubfieldCmp($order=NULL) {
  $c = new SubfieldOrder($order);
  //return array($c, cmp);
  return $c->cmp;
}
function fieldCmp($a, $b) {
  $tagcmp = strcasecmp($a->tag, $b->tag);
  if ($tagcmp != 0) {
    return $tagcmp;
  }
  if (empty($a->tag) || empty($b->tag)) return 0;

  /* Use actual display values after we add them -- TODO */
  $dispa = implode(" ", $a->getValues());
  $dispb = implode(" ", $b->getValues());
  return strcasecmp($dispa, $dispb);
}

function postBiblioChange($nav) {
  ## --------------------------------------------- ##
  ## convert new format to old for MARC processing ##
  function expand($t, $f) {
      $parts = explode('$', $t);

      $tag = isset($parts[0]) ? $parts[0] : '';
      $suf = isset($parts[1]) ? $parts[1] : '';
      $rep = isset($parts[2]) ? $parts[2] : '';

      $f['tag'] = $tag;
      $f['subfield_cd'] = $suf;

      if (isset($f['codes'])) {
          $codes = explode('&', $f['codes']);
          if (isset($codes[0])) {
              $tmp = explode('=', $codes[0]);
              if (isset($tmp[1])) {
                  $f['subfieldid'] = $tmp[1];
              }
          }
          if (isset($codes[1])) {
              $tmp = explode('=', $codes[1]);
              if (isset($tmp[1])) {
                  $f['fieldid'] = $tmp[1];
              }
          }
      }

      return $f;
  }
  ## --------------------------------------------- ##

  ## --- Construct a list of changed fields. --- ##
  /* Because of the way this list is constructed, only one
   * new field with a particular tag may be added at once.
   * Also, within a field, only one subfield with a particular
   * identifier may be added at once.  This should be quite
   * sufficient for the easy-edit interface. - LJ
   */
  $fields = array();
  foreach ($_POST['fields'] as $tf=>$f) {
    if (!isset($f['tag'])) continue;

    $f = expand($tf,$f);
//    if ((strlen($f['tag']) < 3) or (strlen($f['subfield_cd']) > 1)) {   // this is where we loose repeated fields //
    if ((strlen($f['tag']) < 3) or (strlen($f['subfield_cd']) > 2)) {
      echo "f: Encountered SHORT marc code '{$f['tag']}'<br />or too long subfield code '{$f['subfield']}'.<br/>\n";
      continue;
    }
    $fidx = $f['tag'].'-';

    ## Only do this when there is no field yet with this field value
    $fidxSuffix = null;
    foreach ($_POST['fields'] as $ts=>$s){
    $s = expand($ts,$s);
//      if (strlen($s['tag']) < 3 or strlen($s['subfield_cd']) > 1) {   // this is where we loose repeated fields //
      if (strlen($s['tag']) < 3 or strlen($s['subfield_cd']) > 2) {   // this is where we loose repeated fields //
        echo "s: Encountered SHORT marc code '{$s['tag']}'<br />or too long subfield code '{$s['subfield_cd']}'.<br/>\n";
        continue;
      }
      if($s['tag'] == $f['tag']){
        if ($s['fieldid']) {
          $fidxSuffix = $s['fieldid'];
        } elseif(!isset($fidxSuffix)) {
          $fidxSuffix = 'new';
        }
      }
    }
    $fidx .= $fidxSuffix;

    if (!is_array($fields[$fidx])) {
      $fields[$fidx] = array();
    }
    $sfidx = $f['subfield_cd'].'-';
    if ($f['subfieldid']) {
      $sfidx .= $f['subfieldid'];
    } else {
      $sfidx .= 'new';
    }

    if (!array_key_exists($sfidx,$fields[$fidx])) {
      $fields[$fidx][$sfidx] = new MarcSubfield($f['subfield_cd'], stripslashes(trim($f['data'])));
    }
  }

  ## create a new empty MARC structure
  $mrc = new MarcRecord();
  $ldr = $mrc->getLeader();
  $mrc->setLeader($ldr);

  ## copy above user changed material into it
  foreach ($_POST['fields'] as $tf=>$f) {
    $f = expand($tf,$f);
    $fidx = $f['tag'] .'-'. ($f['fieldid'] ?? ''); // This is FIXED -- F. Tumulak
    if (is_a($f, 'MarcControlField') or !array_key_exists($fidx, $fields)) {
      $mrc->addFields($f);  ## adds $f to the mrc array
      continue;
    }
    $fld = new MarcDataField($f['tag'], $f['subfield_cd']); ## new $fld has indicators & subfields
    ## Add/remove current/updated/deleted fields/subfields ##
    ## for each subfield in new structure, copy existing structure if exists
    foreach ($fld as $sf) {
      $sfidx = $sf->indicator .'-'. $f['subfieldid'];
      if (!array_key_exists($sfidx, $fields[$fidx])) {
        # key exists in both places, add user input
        array_push($fld->subfields, $sf);
      } else if (strlen($fields[$fidx][$sfdix]->data) != 0) {
        # user data & structure exists not in $fld, add it all
        array_push($fld->subfields, $fields[$fidx][$sfidx]);
        # remove copied user material so process not confused
        unset($fields[$fidx][$sfidx]);
      }
    }
    ## if user data remains in $fields, add to $fld
    //foreach($fields[$fidx] as $sf) {
    foreach($fields[$fidx] as $sf) {
      if (strlen($sf->data) != 0) {
        array_push($fld->subfields, $sf);
      }
    }
    # again, remove copied material
    unset($fields[$fidx]);
    # add additional empty structure where missing
    if (!empty($fld->subfields)) {
      $mrc->addFields($fld);
    }
  }

  /* Add new fields for any user entries not yet processed */
  foreach ($fields as $fidx => $subfields) {
    $fld = new MarcDataField(substr($fidx, 0, 3));
    foreach ($subfields as $sf) {
      if (strlen($sf->data) != 0) {
        array_push($fld->subfields, $sf);
      }
    }
    if (!empty($fld->subfields)) {
      $mrc->addFields($fld);
    }
  }
//echo"created & populated MARC structure===>";print_r($mrc);echo"<br/>\n";

// ----- following does not appear to be used ----
///* Sort subfields and apply "smart" processing for particular fields */
//  $fields = $mrc->getFields();
//  for ($i=0; $i < count($fields); $i++) {
//    //usort($mrc->fields[$i]->subfields, mkSubfieldCmp());
//    /* Special processing for 245$a -- FIXME, this should be generalized */
//    if ($fields[$i]->tag == 245) {
//      /* No title added entry. */
//      $fields[$i]->indicators{0} = 0;
//      $a = $fields[$i]->getValue(a);
//      /* Set non-filing characters */
//      if (preg_match("/^((a |an |the )?[^a-z0-9]*)/i", $a, $regs) and strlen($regs[1]) <= 9) {
//        $fields[$i]->indicators{1} = strlen($regs[1]);
//      } else {
//        $fields[$i]->indicators{1} = 0;
//      }
//    }
//  }
//
//  /* Set field display values -- TODO */

  ## Sort fields by tag and display value ##
  usort($fields, 'fieldCmp'); //fixed Warning: Use of undefined constant fieldCmp - assumed 'fieldCmp' --F.Tumulak

  ## prepare the update/insert biblio structure
  ## note: relocated from top of function to where used ##
  if (!isset ($biblios)) $biblios = new Biblios();
  if (!empty($_POST["bibid"])) {
    ## update existing, so get copy of DB data
    $biblio = $biblios->getOne($_POST["bibid"]);
  } else {
    ## create new empty structure
    $biblio = array('marc' => new MarcRecord);
  }
  assert($biblio != NULL);

  ## add to biblio the processed MARC material
  $biblio['marc'] = $mrc;

  if (isset($_POST['material_cd'])) {
    $biblio['material_cd'] = $_POST['material_cd'];
  } elseif (isset($_POST['materialCd'])) {
    $biblio['material_cd'] = $_POST['materialCd'];
  }
  if (isset($_POST['collection_cd'])) {
    $biblio['collection_cd'] = $_POST['collection_cd'];
  } elseif (isset($_POST['collectionCd'])) {
    $biblio['collection_cd'] = $_POST['collectionCd'];
  }

  $biblio['last_change_userid'] = isset($_POST["userid"]) ? $_POST["userid"] : '';

  // OPAC visibility flag ('Y' = show in OPAC, 'N' = private).
  // The item editor posts opacFlg (hidden sentinel 'N' + checkbox 'Y', so an
  // unchecked box still submits 'N'); the CSV importer posts opac_flg as
  // true/false/'Y'/'N'.  Accept both spellings.  New records default to 'Y';
  // for an edit where nothing was posted, keep whatever is already stored.
  if (isset($_POST['opacFlg'])) {
    $biblio['opac_flg'] = ($_POST['opacFlg'] === 'Y') ? 'Y' : 'N';
  } elseif (isset($_POST['opac_flg'])) {
    $v = $_POST['opac_flg'];
    $biblio['opac_flg'] = ($v === true || $v === 'true' || $v === 'Y' || $v === 'y' || $v === 1 || $v === '1') ? 'Y' : 'N';
  } elseif (empty($biblio['opac_flg'])) {
    $biblio['opac_flg'] = 'Y';
  }

  ##  Insert/Update bibliography ##
  if ($nav == "newconfirm") {
    list($bibid,$err) = $biblios->insert($biblio);
    if (!empty($err) && $err != "Success") {
      die('Error while inserting a new Biblio: ' . $err);
    }
    $msg = '{"bibid":"' . $bibid .'"}';
  } else {
    $biblios->update($biblio);
    // system assumes ANY OTHER message implies failure
    // dont change this string unless you are VERY sure
    $msg = "!!success!!";
  }
  return $msg;
}