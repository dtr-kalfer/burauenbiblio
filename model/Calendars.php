<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
declare(strict_types=1);

require_once(REL(__FILE__, "../classes/DmTable.php"));
require_once(REL(__FILE__, "../classes/Date.php"));

class Calendars extends DmTable {
  public function __construct() {
    parent::__construct();
    $this->setName('calendar_dm');
    $this->setFields([
      'code'=>'string',
      'description'=>'string',
      'default_flg'=>'string',
    ]);
        $this->setReq([
            'code', 'description', 'default_flg',
        ]);
    $this->setKey('code');
    $this->setSequenceField('code');
  }
  function isOpen($calendar, $day) {
    $sql = $this->mkSQL('SELECT open FROM calendar '
      . 'WHERE calendar=%N AND date = %Q ',
      $calendar, $day);
    $row = $this->select1($sql);
        if ($row !== null) {
            if ($row['open'] == 'No') {
                return false;
            }
        }
        return true;
  }
  function rename($code, $name) {
    $this->update(['code'=>$code, 'description'=>$name]);
  }
  function deleteOne() {
    // 🐛 FIXED: func_get_args() returns array — must use func_get_arg(0)
    $code = func_get_arg(0);
    if ($code == OBIB_MASTER_CALENDAR)
      Fatal::internalError(T("CannotDeleteMasterCalendar"));
    $this->lock();
    $sql = $this->mkSQL('DELETE FROM calendar_dm WHERE code=%N', $code);
    $this->act($sql);
    $sql = $this->mkSQL('DELETE FROM calendar WHERE calendar=%N', $code);
    $this->act($sql);
    $this->unlock();
  }
  function extend($calendar, $from, $to) {
    $this->lock();
    $sql = $this->mkSQL('SELECT MAX(date) max, MIN(date) min FROM calendar '
      . 'WHERE calendar=%N GROUP BY calendar ',
      $calendar);
    $row = $this->select01($sql);
    if (!$row) {
      $this->_createDays($calendar, $from, $to);
    } else {
      $min = $row['min'];
      $max = $row['max'];
      if (Date::daysLater($min, $from)) {
        $this->_createDays($calendar, $from, Date::addDays($min, -1));
      }
      if (Date::daysLater($to, $max)) {
        $this->_createDays($calendar, Date::addDays($max, 1), $to);
      }
    }
    $this->unlock();
  }
  function _createDays($calendar, $from, $to) {
    if (Date::daysLater($to, $from) < 0) {
      Fatal::internalError(T("CalendarsLaterDate"));
    }
    foreach (Date::getDays($from, $to) as $d) {
      $sql = $this->mkSQL("INSERT INTO calendar SET "
//        . "calendar=%N, date=%Q, open='Unset' ",
        . "calendar=%N, date=%Q, open='Yes' ",
        $calendar, $d);
      $this->act($sql);
    }
  }
  function getDays($calendar, $from, $to) {
    $this->extend($calendar, $from, $to);
    $sql = $this->mkSQL('SELECT date, open FROM calendar '
      . 'WHERE calendar=%N AND date >= %Q '
      . 'AND date <= %Q ',
      $calendar, $from, $to);
    //echo "sql=$sql<br />";
    return $this->select($sql);
  }
  
  // validating the data before building the SQL

  private function isValidCalendarDate($date): bool {
      if (!is_string($date) ||
          !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
          return false;
      }

      $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

      return $parsed !== false
          && $parsed->format('Y-m-d') === $date;
  }

  function setDays($calendar, $days) {

      if (empty($days)) {
          return;
      }

      if (!is_array($days)) {
          throw new InvalidArgumentException('Invalid calendar days.');
      }

      $validatedDays = [];

      foreach ($days as $d) {
          if (!is_array($d) || count($d) !== 2) {
              throw new InvalidArgumentException('Invalid calendar entry.');
          }

          [$date, $open] = $d;
          if (!$this->isValidCalendarDate($date)) {
              throw new InvalidArgumentException('Invalid calendar date.');
          }

          if (!in_array($open, ['Yes', 'No'], true)) {
              throw new InvalidArgumentException('Invalid calendar status.');
          }

          $validatedDays[] = [$date, $open];
      }

      $dates = array_column($validatedDays, 0);
      $min = min($dates);
      $max = max($dates);

      $sql = 'REPLACE INTO calendar VALUES ';

      foreach ($validatedDays as [$date, $open]) {
          $sql .= $this->mkSQL(
              '(%N, %Q, %Q), ',
              $calendar,
              $date,
              $open
          );
      }

      $sql = substr($sql, 0, -2);

      $this->extend($calendar, $min, $max);

      $this->lock();

      try {
          $this->act($sql);
      } finally {
          $this->unlock();
      }
  }

  // 🐛 FIXED: $calendarId was undefined — added as parameter
  public function getNewDueDateCal_debug($calendarId, $oldDueDate) {
    if (!$oldDueDate) {
      echo "DEBUG: oldDueDate is null or empty"; die();
    }

    echo "DEBUG: Querying with date $oldDueDate\n";

    $sql = $this->mkSQL(
      'SELECT date
       FROM calendar
       WHERE calendar = %N
         AND date >= %Q
         AND open = "Yes"
       ORDER BY date ASC
       LIMIT 1',
      $calendarId,
      $oldDueDate
    );

    echo "DEBUG: SQL = $sql\n"; // See actual query
    $result = $this->select01($sql);

    if ($result && !empty($result['date'])) {
      echo "DEBUG: Found open date: " . $result['date']; die();
      return $result['date'];
    }

    echo "DEBUG: No open date found, returning fallback."; die();
    return $oldDueDate;
  }

  public function getNewDueDateCal($oldDueDate) {
    // Query next open date after old due date
    $sql = $this->mkSQL(
      'SELECT date
       FROM calendar
       WHERE calendar=1
         AND date >= %Q
         AND open = "Yes"
       ORDER BY date ASC
       LIMIT 1',
      $oldDueDate
    );

    $result = $this->select01($sql); // select01 returns a single row

    if ($result && !empty($result['date'])) {
      return $result['date'];
    }

    // If no open date is found, return original date as fallback
    return $oldDueDate;
  }
}
