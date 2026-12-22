<?php
require_once("../shared/common.php");
require_once("../model/Staff.php");

  class ObServer {
    public static function check_hmac() {
        $headers = array_change_key_case(ObServer::get_headers(), CASE_LOWER);
        $token = null;

        if (isset($headers['authcheck'])) {
            if (preg_match('/Token token="(.+?)"/', $headers['authcheck'], $matches)) {
                $token = $matches[1];
            } else {
                return 0;
            }
        } else {
            return 0;
        }

        // Validate configured timeout.
        $timeout = (int) Settings::get('hmac_timeout');

        // Default to 30 minutes if unset or invalid.
        if ($timeout <= 0) {
            $timeout = 30;
        }

        // Validate timestamp.
        $timestamp = $_POST['timestamp'] ?? '';

        if (!ctype_digit((string)$timestamp)) {
            return 0;
        }

        $timestamp = (int)$timestamp;

        // Reject timestamps that are too old or too far in the future.
        if (abs(time() - $timestamp) > ($timeout * 60)) {
            return 0;
        }

        // Required request fields.
        if (empty($_POST['username']) || !isset($_POST['mode'])) {
            return 0;
        }

        $requestor = new Staff;
        $rows = $requestor->getMatches([
            'username' => $_POST['username']
        ]);

        foreach ($rows as $row) {
            $expected_hash = hash_hmac(
                'md5',
                $_POST['mode'] . '-' . $row['username'] . '-' . $_POST['timestamp'],
                $row['secret_key']
            );

            return hash_equals($expected_hash, $token);
        }

        return 0; // No matching staff account
    }



  public static function get_headers() {
    if (!function_exists('getallheaders'))  {
      $headers = array();
            if (is_array($_SERVER)) {
              foreach ($_SERVER as $name => $value) {
                    if (substr($name, 0, 5) == 'HTTP_') {
                        $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
                    }
              }
            }
              return $headers;
    } else {
      return getallheaders();
    }

  }
}
?>

