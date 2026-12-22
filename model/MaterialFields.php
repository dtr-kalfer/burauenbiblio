<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
 
class MaterialFields extends DBTable {
  public function __construct() {
    parent::__construct();
    $this->setName('material_fields');
    $this->setFields(array(
      'material_field_id'=>'number',
      'material_cd'=>'number',
      'tag'=>'string',
      'subfield_cd'=>'string',
      'position'=>'number',
      'label'=>'string',
      'form_type'=>'string',
      'validation_cd'=>'string',
      'required'=>'string',
      'repeatable'=>'string',
      'search_results'=>'string',
    ));
    $this->setKey('material_field_id');
    $this->setSequenceField('material_field_id');
    $this->setForeignKey('material_cd', 'material_type_dm', 'code');
  }

  public function getMarcTagsByMedia(int $media): array {
      $sql = "SELECT `tag`, `subfield_cd`, `label`
              FROM `material_fields`
              WHERE `material_cd` = ?
              ORDER BY `tag`, `subfield_cd`";

      $rslt = $this->_actPrepared($sql, array($media));

      $tags = array();

      if ($rslt === false) {
          return $tags;
      }

      foreach ($rslt as $row) {
          $tags[$row['tag'] . '$' . $row['subfield_cd']] = $row['label'];
      }

      return $tags;
  }

  public function getDisplayInfo ($nmbr) {
    $media = array();
    $set = $this->getAll('material_cd,position');
    //while ($row = $set->fetch_assoc()) {
        foreach ($set as $row) {
            if (($nmbr == 'all') || ($row['material_cd'] == $nmbr)) {
        $media[$row['material_cd']][$row['position']] =
          array('tag'=>$row['tag'],'suf'=>$row['subfield_cd'],'lbl'=>$row['label'],'row'=>$row['position']);
      }
    }
    return $media;
  }
  public function getMediaTags ($code) {
    $tags = array();
    $set = $this->getAll('material_cd,position');
    //while ($row = $set->fetch_assoc()) {
        foreach ($set as $row) {
      if ($row['material_cd'] == $code) {
        $n = 1;
        // rows with repeatable > 0 will pass through multiple times,
        // each pass will increase the suffex on the tag.subfield
        // others only once and will get no numeric suffix
        do {
          $tag = $row['tag'].'$'.$row['subfield_cd'];
          // if ($row['repeatable'] > 0) $tag .= '$'.$n; // remove unneded '$' FL May2017
          if ($row['repeatable'] > 0) $tag .= $n;
          $tags[$tag] = array('line'=>$row['position'],
                    'lbl'=>$row['label'],
                    'required'=>$row['required'],
                    'repeatable'=>$row['repeatable'],
                    'seq' => isset($row['seq']) ? $row['seq'] : '',  // Avoid undefined index -- F .Tumulak
                    'form_type'=>$row['form_type'],
                    'validation_cd'=>$row['validation_cd']
                    );
          $n++;
        } while ($n<=$row['repeatable']);
      }
    }
    return $tags;
  }
}

