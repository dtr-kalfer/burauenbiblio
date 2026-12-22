<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

$cache = NULL;
require_once("../shared/common.php");

$nav = "request";
$tab = "cataloging";
require_once(REL(__FILE__, "../shared/logincheck.php"));
require_once(REL(__FILE__, "../model/Biblios.php"));

if (count($_REQUEST) == 0) {
	header("Location: ../shared/request.php");
	exit();
}
$pageErrors = array();
if (!$_REQUEST['name']) {
	$pageErrors['name'] = T("Please fill in your name.");
}
if (!$_REQUEST['school']) {
	$pageErrors['school'] = T("Please fill in your school.");
}
if (!$_REQUEST['grade']) {
	$pageErrors['grade'] = T("Please fill in your grade.");
}

$from = Settings::get('request_from');
$to = Settings::get('request_to');
$subject = Settings::get('request_subject');
$msg = T("Name").": ".$_REQUEST['name']."\r\n";
$msg .= T("School").": ".$_REQUEST['school']."\r\n";
$msg .= T("Grade").': '.$_REQUEST['grade']."\r\n";
$msg .= T("Patron #").": ".$_REQUEST['number']."\r\n\r\n";
if ($_REQUEST['call'] == 'Y') {
	if (!$_REQUEST['phone']) {
		$pageErrors['phone'] = T("Please enter your phone number.");
	}
	$msg .= T("requestSendPleaseCall")."\r\n";
	$msg .= T("Phone").": ".$_REQUEST['phone']."\r\n\r\n";
}
if ($_REQUEST['confirm'] == 'Y') {
	if (!$_REQUEST['email']) {
		$pageErrors['email'] = T("Please enter your e-mail address.");
	}
	$msg .= T("requestSendPleaseSend")."\r\n";
	$msg .= T("EmailAddress").$_REQUEST['email']."\r\n\r\n";
}
if ($_REQUEST['alternate'] == 'Y') {
	$msg .= T("requestSendPleaseSelect")."\r\n\r\n";
}
if ($_REQUEST['notes']) {
	$msg .= T("Other notes").':'."\r\n\r\n";
	// Bug fix: the str_replace() results were discarded (they do not
	// modify in place), so raw newlines passed through unchanged.
	$notes = str_replace("\r\n", "\n", $_REQUEST['notes']);
	$notes = str_replace("\r", "\n", $notes);
	$notes = str_replace("\n", "\r\n", $notes);
	$msg .= $notes."\r\n\r\n";
}

$biblios = new Biblios();
foreach ($_REQUEST['keys'] as $bibid) {
	if (!$_REQUEST['date'][$bibid]
			&& !($_REQUEST['soonest'][$bibid] == 'Y')) {
		$pageErrors["date[$bibid]"] = T("requestSendMustEnterDate");
		continue;
	}
	$biblio = $biblios->getOne($bibid);
	$a = $biblio['marc']->getValues('099$a');
	if (isset($a[0])) {
		$msg .= $a[0]." ";
	}
	$title = "";
	$a = $biblio['marc']->getValues('245$a');
	$b = $biblio['marc']->getValues('245$b');
	if (isset($a[0])) {
		$msg .= $a[0];
	}
	if (isset($b[0])) {
		$msg .= " ".$b[0];
	}
	$msg .= "\r\n\t";
	if ($_REQUEST['date'][$bibid]) {
		$msg .= $_REQUEST['date'][$bibid].' ';
	}
	if ($_REQUEST['soonest'][$bibid] == 'Y') {
		$msg .= T("(when available)");
	}
	$msg .= "\r\n";
}

if (count($pageErrors)) {
	$_SESSION['pageErrors'] = $pageErrors;
	$_SESSION['postVars'] = mkPostVars();
	header("Location: ../shared/request.php");
	exit();
}

$headers = 'From: '.$from;
if ($_REQUEST['email']) {
	// Security fix: email header injection — a raw $_REQUEST['email']
	// could contain \r\n and inject arbitrary headers (Bcc:, etc.) into
	// mail(), turning the OPAC form into a spam relay. Strip CR/LF and
	// control characters, then validate the shape of the address. --F.Tumulak
	$replyTo = str_replace(["\r", "\n", "%0a", "%0d"], '', (string) $_REQUEST['email']);
	$replyTo = filter_var($replyTo, FILTER_SANITIZE_EMAIL);
	if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
		$headers .= "\r\n".'Reply-To: '.$replyTo;
	}
}
$result = mail($to, $subject, $msg, $headers);

Page::header(array('nav'=>$nav, 'title'=>''));
if ($result) {
	echo '<p>'.T("Request sent successfully.").'</p>';
} else {
	$sites = new Sites;
	$site = $sites->getSelect(Settings::get('library_name'));
	echo '<p>'.T("Request failed, call %library% %phone%", array('library'=>H($site['name']), 'phone'=>H(Settings::get('library_phone')))).'</p>';
}
 ;
