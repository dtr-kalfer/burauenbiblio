<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

  require_once("../shared/common.php");
  require_once("../shared/guard_doggy.php");
  require_once("../classes/Calendar.php");
  require_once("../model/Calendars.php");
  /*
   * Security: Protect the calendar admin API.
   * deleteCalendar / saveCalendar / setDays mutate library calendars,
   * so the whole endpoint requires an authenticated administrator.
   * (Verified: only admin/calendarJs.php calls this endpoint; the
   * read-only isOpen mode has no external callers.) --F.Tumulak
   */

  if (empty($_SESSION['userid'])) {
      http_response_code(401);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Authentication required']);
      exit;
  }

  if (empty($_SESSION['hasAdminAuth'])) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => 'Administrator privileges required']);
      exit;
  }

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      http_response_code(405);
      header('Allow: POST');
      exit;
  }

  header('Cache-Control: no-store, no-cache, must-revalidate');
  header('Pragma: no-cache');

  //print_r($_REQUEST);echo "<br />";

  function doSetDays($ptr, $cal) {
    $days = array();
    foreach ($_POST as $k => $v) {
      if (preg_match('/^IN-[0-9]-([0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9])$/', $k, $m)) {
        $days[] = array($m[1], $v);
      }
    }
    $ptr->setDays($cal, $days);
  }

  $ptr = new Calendars;
  switch ($_REQUEST['mode']) {
  case "isOpen":
    if($ptr->isOpen($_GET['date'])){
        echo T("Yes");
        } else {
            echo T("No");
        }
    break;

  case "deleteCalendar":
    if ($_REQUEST["calendar"] != OBIB_MASTER_CALENDAR) {
      $ptr->deleteOne($_REQUEST["calendar"]);
      $msg = T("CalendarDeleted");
    } else {
      $msg = T("CannotDeleteMasterCalendar");
    }
    echo $msg;
    break;

  case 'makeNewCalendar':
    $calendar = $ptr->insert(array('description'=>$_POST['name']));
    doSetDays($ptr, $calendar);
    echo "Created New Calendar '".$_POST['name']."'";
    break;

  case 'saveCalendar':
    $calendar = $_POST['calendar'];
    $ptr->rename($calendar, $_POST['name']);
    doSetDays($ptr, $calendar);
    echo "Successfully updated Calendar '".$_POST['name']."'";
    break;

  case 'getCalendar': //  Fixed: Deprecated: Non-static method Date::addMonths() should not be called statically in C:\wamp64\www\burauenbiblio\admin\calendarSrvr.php on line 71 --F.T.
    $template = isset($_REQUEST['calendar']) ? $_REQUEST['calendar'] : '';

    $d = getdate(time());
    if (isset($_REQUEST['month']) && $_REQUEST['month'] !== "") {
        $d['mon'] = $_REQUEST['month'];
    } else {
        $d['mon'] = 1; // default to January if not set
    }

    if ($d['mon'] >= 7) {
        $d['mon'] = 7;
    } else {
        $d['mon'] = 1;
    }

    if (isset($_REQUEST['year']) && $_REQUEST['year'] !== "") {
        $d['year'] = $_REQUEST['year'];
    }

    list($start, $err) = Date::read_e($d['year'].'-'.$d['mon'].'-01');
    assert(!$err);

    $end = Date::addMonths($start, 12);
    $cal = new EditingCalendar($template, $start, $end);
    echo '<div style="padding: 4px;" >';
    echo $cal->setStartMonth($d['mon']);
    echo $cal->getYearView($d['year']);
    echo '</div>';
    break;

  default:
      echo '<h4 class="error">'.T("invalid mode")."@calendarSrvr.php: &gt;".$_REQUEST['mode']."&lt;</h4><br />";
    break;
  }
