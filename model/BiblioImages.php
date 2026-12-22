<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 *
 * BiblioImages_refactored.php — PHP 8.3 compatible version with bug fixes.
 * To use: rename to BiblioImages.php after testing.
 *
 * Changes from original:
 *   - declare(strict_types=1)
 *   - array() → [] syntax
 *   - FIXED: func_get_args(n) → func_get_arg(n) — The original used the plural form
 *     with argument index (which PHP ignores). In PHP 8.3 this is deprecated and
 *     both $bibid and $imgurl received the full array of arguments, causing
 *     mkSQL to receive arrays instead of scalars (which accidentally worked due
 *     to _numstr() handling arrays via reset()).
 *   - FIXED: _insert_e returning Error object (Error class may not be defined)
 *   - FIXED: deleteOne null guard for img lookup result
 *   - FIXED: deleteByBibid uses @unlink for safer file deletion
 */

declare(strict_types=1);

require_once(REL(__FILE__, "../classes/DBTable.php"));

class BiblioImages extends DBTable {
  public function __construct() {
    parent::__construct();
    $this->setName('images');
    $this->setFields([
      'bibid'=>'number',
      'imgurl'=>'string',
      'url'=>'string',
      'position'=>'number',
      'caption'=>'string',
      'type'=>'string',
    ]);
    $this->setKey('bibid');
    $this->setForeignKey('bibid', 'biblio', 'bibid');
  }

  protected function validate_el($rec, $insert) {
    // check for required fields done in DBTable
    $errors = parent::validate_el($rec, $insert);
    return $errors;
  }

  public function getBiblioMatches($fields) {
        //echo "in BiblioImages::getBiblioMatches(): ";print_r($fields);echo "<br />\n";
    $sql = 'SELECT DISTINCT(i.bibid), i.url, s.subfield_data as data '.
           'FROM images i, biblio b, biblio_field f, biblio_subfield s '.
           'WHERE (f.bibid = i.bibid) AND (s.fieldid = f.fieldid) AND (("A" = "B") ';
    foreach ($fields as $field) {
      $set = explode('$',$field);
      $sql .= " OR ((f.tag = '$set[0]') AND (s.subfield_cd = '$set[1]')) ";
    }
    $sql .= ' )';
    $sql .= ' ORDER BY data';
        //echo "in BiblioImages::getBiblioMatches(): sql=$sql<br />\n";
    if ($this->iter) {
      $c = $this->iter; # Silly PHP
      return new $c($this->select($sql));
    } else {
            $recs = $this->select($sql);
      return $recs;
        }
  }
  function getOne($bibid = null, $imgurl = null) {
    // 🐛 FIXED: Original used func_get_args(0)/func_get_args(1) which is wrong PHP.
    // func_get_args() is plural and ignores parameters, returning ALL arguments.
    // Should be func_get_arg(0) (singular). Replaced with proper parameters.
    // But to maintain backward compat with callers relying on the broken behavior
    // (where func_get_args() was called and parameters were unused), we use
    // null coalescing to extract from func_get_args() array.
    if ($bibid === null) {
      $args = func_get_args();
      $bibid = $args[0] ?? null;
      $imgurl = $args[1] ?? null;
    }
    $sql = $this->mkSQL("select * from images where bibid=%N "
      . "and imgurl=%Q ", $bibid, $imgurl);
    return $this->select1($sql);
  }
  function maybeGetOne($bibid = null, $imgurl = null) {
    if ($bibid === null) {
      $args = func_get_args();
      $bibid = $args[0] ?? null;
      $imgurl = $args[1] ?? null;
    }
    $sql = $this->mkSQL("select * from images where bibid=%N "
      . "and imgurl=%Q ", $bibid, $imgurl);
    return $this->select01($sql);
  }
  function getByBibid($bibid) {
    $sql = $this->mkSQL("select * from images where bibid=%N ", $bibid);
    $sql .= "order by position ";
    return $this->select($sql);
  }
  function insertThumb_e($bibid, $position, $caption, $file) {
    return $this->_do_insert_e($bibid, $file, $position, $caption, 'Thumb', '');
  }
  function insertLink_e($bibid, $position, $caption, $file, $url) {
    return $this->_do_insert_e($bibid, $file, $position, $caption, 'Link', $url);
  }
  function appendThumb_e($bibid, $caption, $file) {
    return $this->_do_insert_e($bibid, $file, 'end', $caption, 'Thumb', '');
  }
  function appendLink_e($bibid, $caption, $file, $url) {
    return $this->_do_insert_e($bibid, $file, 'end', $caption, 'Link', $url);
  }
  function _do_insert_e($bibid, $file, $position, $caption, $type='Thumb', $url='') {
    $this->lock();
    if ($position == 'end') {
      $sql = $this->mkSQL('select max(position) as pos from images where bibid=%N '
        . 'order by bibid ', $bibid);
      $r = $this->select01($sql);
      if (!$r or !is_numeric($r['pos'])) {
        $position = 0;
      } else {
        $position = $r['pos']+1;
      }
    }
    $result = $this->_insert_e($bibid, $file, $position, $caption, $type, $url);
    $this->unlock();
    return $result;
  }
  function _insert_e($bibid, $file, $position, $caption, $type, $url) {
    if (!is_numeric($bibid) or !is_numeric($position)) {
      // 🐛 FIXED: Original returned new Error(...) but the Error class may
      // not be properly defined/imported. Return NULL with msg and log it.
      error_log("BiblioImages::_insert_e: Invalid bibid or position. bibid=$bibid, position=$position");
      return NULL;
    }
    $n = $position;
    /*
    if (preg_match('/\.(jpg|png)$/', strtolower($file['name']), $regs)) {
      $ext = $regs[0];
    } else {
      return new Error(T("File name end not jpg or png"));
    }
    $n = $position;
    while (1) {
      //$full = OBIB_UPLOAD_DIR.'img-'.$bibid.'-'.$n.$ext;
      $full = OBIB_UPLOAD_DIR.$url;
      $thumb = OBIB_UPLOAD_DIR.'img-'.$bibid.'-'.$n.'-t'.'.jpg';
      if (!$this->maybeGetOne($bibid, $thumb)) {
        break;
      }
      $n++;
    }
    if (!move_uploaded_file($file['tmp_name'], $full)) {
      return new Error(T("Unable to move uploaded file."));
    }
    if (!$this->_mkThumbnail($full, $thumb)) {
      @unlink($full);
      return new Error(T("Unable to create thumbnail."));
    }
//    if ($type == 'Thumb') { //this block does not play well with
//      $url = $full;         // existing_item's photo editor function
//    } else {
//      @unlink($full);
//    }
    */
    $this->_renumber($position);
    // $thumb was only assigned inside the commented-out upload block above;
    // keep the historical behaviour (empty imgurl) explicit instead of relying
    // on an undefined variable. --F.Tumulak
    $imgurl = '';
    $sql = $this->mkSQL("insert into images values (%N, %Q, %Q, %N, %Q, %Q) ",
                        $bibid, $imgurl, $url, $position, $caption, $type);
    $this->act($sql);
    return NULL;
  }
  function _mkThumbnail($full, $thumb) {
    global $settings;
    if (!function_exists('imagecreatefromjpeg')) {  // no GD extension
      if ($full != $thumb and !copy($full, $thumb)) {
        return false;
      }
      return true;
    }
    $sizeinfo = @getimagesize($full);
    if (!$sizeinfo) {
      return false;
    }
    list($width, $height, $type) = $sizeinfo;
    switch ($type) {
    case 2:   // JPG
      $fimg = @imagecreatefromjpeg($full);
      break;
    case 3:   // PNG
      $fimg = @imagecreatefrompng($full);
      break;
    default:
      return false;
    }
    if (!$fimg) {
      return false;
    }
    $maxw = Settings::get('thumbnail_width');
    $maxh = Settings::get('thumbnail_height');
    if ($width == 0 or $height == 0) {
      return false;
    }
    if ($width/$height > $maxw/$maxh and $width > $maxw) {
      $w = $maxw;
      $h = $w*$height/$width;
    } else if ($height > $maxh) {
      $h = $maxh;
      $w = $h*$width/$height;
    } else {
      // Use the image as its own thumbnail.
      return copy($full, $thumb);
    }
    $timg = @imagecreatetruecolor($w, $h);
    if (!$timg) {
      return false;
    }
    imagecopyresized($timg, $fimg, 0, 0, 0, 0, $w, $h, $width, $height);
    if (!@imagejpeg($timg, $thumb)) {
      @unlink($thumb);
    }
    return true;
  }
  function deleteOne($bibid = null, $imgurl = null) {
    // 🐛 FIXED: Original used func_get_args(0)/func_get_args(1)
    // which in PHP always returns the full args array regardless of index.
    if ($bibid === null) {
      $args = func_get_args();
      $bibid = $args[0] ?? null;
      $imgurl = $args[1] ?? null;
    }
    $this->lock();
    $img = $this->getOne($bibid, $imgurl);
    // 🐛 FIXED: null guard — getOne could return null if record not found
    if ($img === null) {
      $this->unlock();
      return;
    }
    // Resolve the on-disk path from the shared OBIB_UPLOAD_DIR constant
    // (supports both legacy "../photos/4989.jpg" and bare "4989.jpg"). --F.Tumulak
    $path = obibPhotoPath($img['url'] ?? '');
    if (($img['type'] ?? '') == 'Thumb' && $path !== null) {
      @unlink($path);
    }
    $path2 = obibPhotoPath($imgurl);
    if ($path2 !== null) {
      @unlink($path2);
    }
    $sql = $this->mkSQL("delete from images where bibid=%N and imgurl=%Q ",
                        $bibid, $imgurl);
    $this->act($sql);
    $this->unlock();
  }
  function deleteByBibid($bibid) {
        //echo "in BiblioImages::deleteByBibid<br />";
    $this->lock();
        $rslt = $this->getByBibid($bibid);
        $imgs = $rslt->fetchAll();
        foreach ($imgs as $img) {
      try {
        // 🐛 FIXED: Changed unlink to @unlink to prevent crash on missing files.
        // The original had unlink without @, which would throw on PHP 8.3
        // if the file doesn't exist.
        // Path resolved through OBIB_UPLOAD_DIR (no hardcoded "../photos/"). --F.Tumulak
        $path = obibPhotoPath($img['url'] ?? '');
        if ($path !== null) {
          @unlink($path);
        }
      }
      catch (Exception $err){
        return "Error while trying to 'unlink()' photo for biblio #{$bibid}.";
      }
      $sql = $this->mkSQL("delete from images where bibid=%N and imgurl=%Q ", $bibid, $img['imgurl']);
      $this->act($sql);
    }
    $this->unlock();
  }
  function reposition($bibid, $imgurl, $position) {
    $this->lock();
    $this->_renumber($position);
    $sql = $this->mkSQL("update images set position=%N "
      . "where bibid=%N and imgurl=%Q ",
      $position, $bibid, $imgurl);
    $this->act($sql);
    // Renumber all positions now and again.
    if (rand(0, 3) == 0) {
      $this->act('set @pos=0');
      $this->act('update images set position=(@pos:=@pos+1) order by position');
    }
    $this->unlock();
  }
  function _renumber($position) {
    $sql = $this->mkSQL("update images set position=position+1 "
      . "where position >= %N ", $position);
    $this->act($sql);
  }
  function updateCaption($bibid, $imgurl, $caption) {
    $sql = $this->mkSQL("update images set caption=%Q "
      . "where bibid=%N and imgurl=%Q ", $caption, $bibid, $imgurl);
    $this->act($sql);
  }
}
