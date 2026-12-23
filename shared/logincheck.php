<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

#****************************************************************************
#*  Temporarily disabling security for demo since sourceforge.net
#*  seems to be using mirrored servers that do not share session info.
#****************************************************************************
if (!OBIB_DEMO_FLG) {
  $tab = $tab ?? "";
  $pages = array(
    'circulation'=>'../circ/memberForms.php',
    'cataloging'=>'../catalog/srchForms.php',
    'admin'=>'../admin/index.php',
    'tools'=>'../tools/index.php',
    'reports'=>'../reports/index.php',
  );
  $returnPage = isset($pages[$tab]);
  $_SESSION["returnPage"] = $returnPage;

  #****************************************************************************
  #*  Checking to see if session variables exist
  #****************************************************************************
  if (!isset($_SESSION["userid"]) or ($_SESSION["userid"] == "")) {
    // If siteId is given, pass it on. This allows for an easy link to be setup
    // on the desktop of a certain site
    if(isset($_REQUEST['selectSite'])){
      header("Location: ../shared/myloginform.php?selectSite=" . $_REQUEST['selectSite']);
    } else {
      header("Location: ../shared/myloginform.php");
    }
    exit();
  }

  #****************************************************************************
  #*  Checking authorization for this tab
  #*  The session authorization flags were set at login in login.php
  #*
  #*  Security fix: the tab is normalised to its base segment before the
  #*  role check.  Composite tabs such as "admin/analytics" or
  #*  "circulation/analytics" previously matched none of the branches below
  #*  and therefore skipped the role check entirely. --F.Tumulak
  #****************************************************************************
  $roleTab = strtolower(trim((string) $tab));
  if (($slashPos = strpos($roleTab, '/')) !== false) {
    $roleTab = substr($roleTab, 0, $slashPos);
  }

  $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
  $scriptName = basename($scriptPath);

  #****************************************************************************
  #*  Security fix: several pages read $tab from the request, so a caller
  #*  could pass an unknown (or a different) tab value to skip the role
  #*  check below.  Safeguards:
  #*    1. Any script under admin/ (except the "not authorized" landing
  #*       page) is always administrator-only, whatever $tab says.
  #*    2. If $tab is not one of the recognised role tabs, fall back to the
  #*       directory the script lives in.
  #*  The noauth.php landing pages are reachable by any logged-in user so
  #*  they can see the "not authorized" message — never role-check them.
  #****************************************************************************
  if ($scriptName === 'noauth.php') {
    $roleTab = '';
  } else {
    if (preg_match('#/admin/#', $scriptPath)) {
      if (empty($_SESSION["hasAdminAuth"])) {
        header("Location: ../admin/noauth.php");
        exit();
      }
    }

    $knownTabs = array('circulation', 'cataloging', 'admin', 'reports', 'tools', 'rpt', 'help');
    // Aliases used by the catalogue pages.
    $tabAliases = array('user' => 'cataloging', 'catalog' => 'cataloging', 'working' => 'cataloging');
    if (isset($tabAliases[$roleTab])) {
      $roleTab = $tabAliases[$roleTab];
    }
    if (!in_array($roleTab, $knownTabs, true)) {
      $dirRoles = array(
        'admin'   => 'admin',
        'circ'    => 'circulation',
        'catalog' => 'cataloging',
        'reports' => 'reports',
        'tools'   => 'tools',
      );
      $roleTab = '';
      if (preg_match('#/(admin|circ|catalog|reports|tools)/#', $scriptPath, $m)) {
        $roleTab = $dirRoles[$m[1]];
      }
    }

    if ($roleTab === '') {
      // Unrecognised tab on a page outside the role directories (e.g. a
      // shared/ page handed a bogus ?tab=): refuse instead of skipping the
      // role check. --F.Tumulak
      http_response_code(403);
      header('Content-Type: text/plain; charset=utf-8');
      die('Forbidden: unrecognised page tab.');
    }
  }

  if ($roleTab == "circulation"){
    if (empty($_SESSION["hasCircAuth"])) {
      header("Location: ../circ/noauth.php");
      exit();
    } elseif (isset($restrictToMbrAuth) and empty($_SESSION["hasCircMbrAuth"])) {
      header("Location: ../circ/noauth.php");
      exit();
    }
  } elseif ($roleTab == "cataloging") {
    // I would like to make a distinction, as Circulation users should be able to
    // view the catalogue as OPAC users.
    // If hasCircAuth allow biblio_search.php
    if (empty($_SESSION["hasCatalogAuth"])) {
      if(!((basename($_SERVER['PHP_SELF']) == "srchForms.php") && !empty($_SESSION["hasCircAuth"]))){
        header("Location: ../catalog/noauth.php");
        exit();
      }
    }
  } elseif ($roleTab == "admin") {
    if (empty($_SESSION["hasAdminAuth"])) {
      header("Location: ../admin/noauth.php");
      exit();
    }
  } elseif ($roleTab == "reports") {
    if (empty($_SESSION["hasReportsAuth"])) {
      header("Location: ../reports/noauth.php");
      exit();
    }
  } elseif ($roleTab == "rpt") {
    // srchForms.php?tab=rpt is the biblio view linked from report results,
    // so report users need it too (not just catalogers/circulation).
    if ($scriptName !== 'srchForms.php'
        || (empty($_SESSION["hasReportsAuth"])
            && empty($_SESSION["hasCatalogAuth"])
            && empty($_SESSION["hasCircAuth"]))) {
      header("Location: ../catalog/noauth.php");
      exit();
    }
  } elseif ($roleTab == "tools") {
    if (empty($_SESSION["hasToolsAuth"])) {
      header("Location: ../tools/noauth.php");
      exit();
    }
  }
}

#****************************************************************************
#*  Checking to see if we are in demo mode and if we should not execute this
#*  page.
#****************************************************************************
if (isset($restrictInDemo) && $restrictInDemo && OBIB_DEMO_FLG) {
  include(REL(__FILE__, "../shared/demo_msg.php"));
}