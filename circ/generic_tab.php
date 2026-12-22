<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../shared/common.php");
require_once("../catalog/class/Qtest.php"); 

$tab = "admin";
$nav = "settings";

require_once(REL(__FILE__, "../shared/logincheck.php"));

Page::header(array('nav'=>$tab.'/'.$nav, 'title'=>''));
?>
<h3>PHP version info.</h3>
<?php 
//show the current php version used
preg_match("#^\d+(\.\d+)*#", PHP_VERSION, $match);
    echo 'This server is using a PHP version: <b>' . $match[0] . '</b><br>';
?>
<h3>Database info.</h3>
<?php 
	$mypass = new Qtest;
	$a_host = $mypass->getDSN2("host");
	$a_user = $mypass->getDSN2("username");
	$a_pwd = $mypass->getDSN2("pwd");
	$a_db = $mypass->getDSN2("database");
	
	$mysqli = @new mysqli($a_host, $a_user, $a_pwd);

	// Check connection
	if ($mysqli->connect_errno) {
			echo "Failed to connect to MySQL/MariaDB: " . $mysqli->connect_error;
	} else {
			echo 'Database server version: <b>' . $mysqli->server_info . '</b>';
			$mysqli->close();
	}
?>
<h3>Web Server</h3>
<?php 
if (isset($_SERVER['SERVER_SOFTWARE'])) {
    // Remove anything inside parentheses, e.g., (Win64)
    $server = preg_replace('/\s*\(.*?\)\s*/', ' ', $_SERVER['SERVER_SOFTWARE']);
    echo 'Web server software: <b>' . htmlspecialchars(trim($server)) . '</b>';
} else {
    echo 'Web server information not available.';
}
?>

<h3>Other resources</h3>
<?php 

$free = disk_free_space("/");
$total = disk_total_space("/");
echo "Disk Free: <b>" . round($free / 1024 / 1024, 2) . " MB</b><br>";
echo "Disk Total: <b>" . round($total / 1024 / 1024, 2) . " MB</b><br>";

echo "Current script memory usage: <b>" . round(memory_get_usage() / 1024, 2) . " KB</b><br>";
echo "Peak script memory usage: <b>" . round(memory_get_peak_usage() / 1024, 2) . " KB</b><br>";


?>