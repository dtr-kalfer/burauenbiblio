<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
ini_set('display_errors', 1);

  include(REL(__FILE__,"../../model/OpenHours.php"));
  include(REL(__FILE__,"../../shared/header_top.php"));
  $open_hours = new OpenHours;

  ## ---------------------------------------------------------------------
  ## --- added plugin support -- Fred -----------------------
  if (file_exists('custom_head.php')) {
    include ('custom_head.php');
  }
  ## ---------------------------------------------------------------------


?>
  </head>
  <body>

    <!--[if lt IE 10]>
      <p class="browserupgrade">You are using an <strong>outdated</strong> browser. Please <a href="http://browsehappy.com/">upgrade your browser</a> to improve your experience.</p>
    <![endif]-->

<?php
  /**************************************************************************************
   * Left navigation area
   **************************************************************************************/

if ($tab != 'help') {
?>

<aside id="sidebar">
    <div id="skiptocontent"><a href="#content" class="warning"><?php echo T("Skip to main content") ?></a></div>

  <header class="notForInstall">

    <h3 class="theHead">
    <?php
        if (Settings::get('library_image_url') != "") {
          echo '<img id="logo"'.' src="'.Settings::get("library_image_url").'" />';
        }
    ?>

    <!-- Libname is defined in header_top.php -->
    <div id="library_name" class="mylibname" ><?php echo $libName; ?></div>

    <?php
        if (Settings::get('show_lib_info') == 'Y') {
          echo "<hr class=\"hdrSpacer\"> \n";
          echo $open_hours->displayOpenHours();
          echo "<hr class=\"hdrSpacer\"> \n";
          echo "<div id=\"library_phone\">". Settings::get('library_phone') ."</div> \n";
        }
    ?>
    </h3>
    
    <form role="form" id="logoutForm" class="notForInstall" method="get" action="../shared/logout.php">
      <input type="submit" id="logoutBtn" value="<?php echo T("Logout") ?>" />
    </form>
  </header>

    <hr class="notForInstall hdrSpacer" />

    <nav class="notForInstall">
      <?php Nav::display($params['nav']); ?>
    </nav>

    <footer>
      <div id="obLogo">
          <img id="imglogo" src="../images/burauen_biblio_sm.webp" border="0" alt="BurauenBiblio" />
      </div>

      <p class="version_bib"><?php echo H(OBIB_VARIANT) . " " . H(OBIB_CODE_VERSION);?></p>
      <h3><a class="copyright" href="../COPYRIGHT.html" target="_blank">COPYRIGHT</a></h3>
    </footer>
</aside>
<?php } ?>

<!-- **************************************************************************************
   * beginning of main body
   **************************************************************************************-->

<main id="content" role="main" aria-role="main">
    <!--[if lt IE 10]>
      <p class="chromeframe">You are using an <strong>outdated</strong> browser.<br /> 
      Please <a href="http://browsehappy.com/">upgrade your browser</a> 
      or <a href="http://www.google.com/chromeframe/?redirect=true">
      activate Google Chrome Frame</a> to improve your experience.</p>
    <![endif]-->
<?php
if (isset($params['title']) && $params['title'] != '') {
  # $params['title'] should be coming from the translation system, allow HTML
  echo '<h3 id="libcatalog">'.$params['title'].'</h3>';
}
if (isset($_REQUEST['msg'])) {
  echo '<p class="error">'.H($_REQUEST['msg']).'</p>';
}
