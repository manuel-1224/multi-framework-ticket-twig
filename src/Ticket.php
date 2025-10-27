<?php
namespace Emmanuel\TwigApp;

class Ticket {
  public static $file = __DIR__ . '/../data/tickets.json';

  public static function all() {
    if (!file_exists(self::$file)) return [];
    return json_decode(file_get_contents(self::$file), true);
  }

  public static function findByUser($email) {
    $tickets = self::all();
    return array_values(array_filter($tickets, fn($t) => $t['user'] === $email));
  }

  public static function save($tickets) {
    file_put_contents(self::$file, json_encode($tickets, JSON_PRETTY_PRINT));
  }

  public static function create($data) {
    $tickets = self::all();
    $data['id'] = uniqid();
    $data['status'] = 'Open';
    $data['created_at'] = date('Y-m-d H:i:s');
    $tickets[] = $data;
    self::save($tickets);
  }

  public static function update($id, $updates) {
    $tickets = self::all();
    foreach ($tickets as &$t) {
      if ($t['id'] === $id) {
        $t = array_merge($t, $updates);
        break;
      }
    }
    self::save($tickets);
  }

  public static function delete($id) {
    $tickets = self::all();
    $tickets = array_values(array_filter($tickets, fn($t) => $t['id'] !== $id));
    self::save($tickets);
  }
}
