<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

  require_once("../shared/common.php");
  require_once("../shared/guard_doggy_role.php");
  require_once(REL(__FILE__, "../shared/logincheck.php"));

  /*
   * Security note: logincheck.php only enforces the "tools" tab authorization
   * (hasToolsAuth) when $tab is set — it is set by the calling form
   * plugMgr_form.php, NOT when this endpoint is hit directly.  So enforce the
   * role explicitly here. --F.Tumulak
   */
  if (empty($_SESSION['userid'])) {
      http_response_code(401);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Authentication required']);
      exit;
  }

  guardRequireRole('hasToolsAuth', 'tools');

  if ((empty($_REQUEST['mode']))&& (!empty($_REQUEST['editMode']))) {
    $_REQUEST['mode'] = $_REQUEST['editMode'];
  }

  switch ($_REQUEST['mode']){
    #-.-.-.-.-.-.-.-.-.-.-.-.-
    case 'getPluginList':
      ## prepare list of Material Types
      clearstatcache();
      $plugSet = array();
      if (is_dir('../plugins')) {
        //echo "Plugin Dir found: <br />";
        ## find all plugin directories
        if ($dirHndl = opendir('../plugins')) {
          # look at all plugin dirs
          while (false !== ($plug = readdir($dirHndl))) {
            if (($plug == '.') || ($plug == '..')) continue;
            if (is_dir("../plugins/$plug")) {
              //echo "plugin => $plug<br />";
              $list = $_SESSION['plugin_list'];
              $aray = explode(',', $list);
              $ok = (in_array($plug, $aray)?'Y':'N');
              $plugSet[] = array('name'=>$plug,'OK'=>$ok);
            }
          }
          closedir($dirHndl);
        }
      }
      echo json_encode($plugSet);
      break;

    #-.-.-.-.-.-.-.-.-.-.-.-.-
    case 'updatePluginSetting':
      ## update the Plugins entry in Settings DB
      require_once(REL(__FILE__, "../model/Settings.php"));
      $ptr = new Settings;
      $rslt = $ptr->setOne_el('allow_plugins_flg',$_POST['allow_plugins_flg']);
      if (empty($rslt)) {
        $_SESSION['allow_plugins_flg'] = $_POST['allow_plugins_flg'];
      }
      echo $rslt;
      break;

    #-.-.-.-.-.-.-.-.-.-.-.-.-
case 'updatePluginList':
    $list = $_SESSION['plugin_list'] ?? '';
    $aray = ($list !== '') ? explode(',', $list) : [];

    $id = $_POST['id'] ?? '';
    $allowPlugin = $_POST['allowPlugin'] ?? '';

    if ($allowPlugin === 'N') {
        // Remove specified ID from the list.
        $i = array_search($id, $aray, true);

        if ($i !== false) {
            array_splice($aray, $i, 1);
        }
    }
    else if ($allowPlugin === 'Y') {
        // Add ID only if it does not already exist.
        if (!in_array($id, $aray, true)) {
            $aray[] = $id;
        }
    }
    else {
        echo "Invalid choice: " . htmlspecialchars($allowPlugin);
        break;
    }

    $list = implode(',', $aray);

    require_once(REL(__FILE__, "../model/Settings.php"));

    $ptr = new Settings;
    $rslt = $ptr->setOne_el('plugin_list', $list);

    if (empty($rslt)) {
        $_SESSION['plugin_list'] = $list;
    }

    echo $rslt;
    break;

    #-.-.-.-.-.-.-.-.-.-.-.-.-
    default:
      echo "<h4>" . T("invalid mode") . ": " . $_REQUEST['mode'] . "</h4>";
    break;
  }