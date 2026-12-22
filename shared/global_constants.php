<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/****************************************************************************
 * result types:
 * OBIB_ASSOC - associative array result type
 * OBIB_NUM - numeric array result type
 * OBIB_BOTH - both assoc and numeric array result type
 ****************************************************************************
 */
//define("OBIB_ASSOC","1");
//define("OBIB_NUM","2");
//define("OBIB_BOTH","3");

/****************************************************************************
 * search types:
 * OBIB_SEARCH_TITLE
 * OBIB_SEARCH_AUTHOR
 * OBIB_SEARCH_SUBJECT
 ****************************************************************************
 */
define("OBIB_SEARCH_BARCODE","1");
define("OBIB_SEARCH_TITLE","2");
define("OBIB_SEARCH_AUTHOR","3");
define("OBIB_SEARCH_SUBJECT","4");
define("OBIB_SEARCH_NAME","5");
define("OBIB_SEARCH_KEYWORD","6");
define("OBIB_SEARCH_PUBLISHER","7");
define("OBIB_SEARCH_SERIES","8");
define("OBIB_DATABASE", ""); // added global constant OBIB_DATABASE not defined --F.T.

/****************************************************************************
 *  Misc. system constants
 ****************************************************************************
 */
define("OBIB_CODE_VERSION","5.0.8"); // added global constant BurauenBiblio verion --F.Tumulak
define("OBIB_VARIANT","BurauenBiblio"); // added global constant BurauenBiblio verion --F.Tumulak 1/24/2026
define("OBIB_LATEST_DB_VERSION","1.0b");

define("OBIB_DEFAULT_STATUS","in");
define("OBIB_STATUS_PROCESSING", "prc");
define("OBIB_STATUS_IN","in");
define("OBIB_STATUS_OUT","out");
define("OBIB_STATUS_ON_LOAN","ln");
define("OBIB_STATUS_ON_ORDER","ord");
define("OBIB_STATUS_SHELVING_CART","crt");
define("OBIB_STATUS_ON_HOLD","hld");
define("OBIB_STATUS_NOT_ON_LOAN","nol");
define("OBIB_MBR_CLASSIFICATION_JUVENILE","j");
define("OBIB_DEMO_FLG",false);
define("OBIB_HIGHLIGHT_I18N_FLG",false);
define("OBIB_SEARCH_MAXPAGES",10);

/****************************************************************************
 * Photo / cover-image upload directory.
 *
 * OBIB_UPLOAD_DIR is the filesystem path where cover images are stored.
 * It can be overridden with the OBIB_UPLOAD_DIR environment variable so the
 * directory can live outside the web root.
 *
 * OBIB_UPLOAD_URL is the web-accessible URL prefix used to build <img src>
 * attributes. It defaults to OBIB_UPLOAD_DIR; override it with the
 * OBIB_UPLOAD_URL environment variable when the upload dir is not directly
 * reachable from the browser (e.g. served through a proxy script).
 ****************************************************************************
 */
// For linux environment, set the correct path as assigned by the docker --env-file
$obibUploadDir = getenv('OBIB_UPLOAD_DIR');

// Ensure env variables are loaded! check dbParams.env

if (substr($obibUploadDir, -1) !== '/' && substr($obibUploadDir, -1) !== '\\') {
    $obibUploadDir .= '/';
}
define("OBIB_UPLOAD_DIR", $obibUploadDir);

$obibUploadUrl = getenv('OBIB_UPLOAD_URL');
if ($obibUploadUrl === false || trim($obibUploadUrl) === '') {
    $obibUploadUrl = $obibUploadDir;
}
if (substr($obibUploadUrl, -1) !== '/') {
    $obibUploadUrl .= '/';
}
define("OBIB_UPLOAD_URL", $obibUploadUrl);
unset($obibUploadDir, $obibUploadUrl);

define("OBIB_MASTER_CALENDAR",1);

# Locking
define("OBIB_LOCK_NAME", "OBIB_DATABASE" . '.OpenBiblio.BigLock');
define("OBIB_LOCK_TIMEOUT", 5);

define("OBIB_MYSQL_DATETIME_TYPE","datetime");
define("OBIB_MYSQL_DATETIME_FORMAT","Y-m-d H:i:s");
define("OBIB_MYSQL_DATE_TYPE","date");
define("OBIB_MYSQL_DATE_FORMAT","Y-m-d");

define("LOCALE_ROOT",REL(__FILE__, "../locale"));

# Not fully implemented yet.
define("DB_TABLENAME_PREFIX", "");
