<?php
require_once __DIR__ . '/Seat.php';

class CinemaSession {
  public array $movies;
  public array $rows = ['A', 'B', 'C', 'D', 'E', 'F'];
  public int $cols = 10;
  public array $defaultOccupied = ['C4', 'C5', 'D6', 'D7', 'E5', 'B3'];
  private string $sessionKey = 'cinepov_occupied';

  public function __construct() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      session_start();
    }
    if (!isset($_SESSION[$this->sessionKey])) {
      $_SESSION[$this->sessionKey] = [];
    }

    $this->movies = [
      ['id' => 'm1', 'title' => 'Interstellar', 'genre' => 'Sci-Fi • 169 Menit', 'poster' => 'poster interstellar.jpg', 'times' => ['13:30', '16:15', '19:45']],
      ['id' => 'm2', 'title' => 'Dune: Part Two', 'genre' => 'Action / Adventure • 166 Menit', 'poster' => 'poster dune.jpg', 'times' => ['14:00', '17:20', '20:30']],
      ['id' => 'm3', 'title' => 'Spider-Man: Beyond the Spider-Verse', 'genre' => 'Animation / Action • 140 Menit', 'poster' => 'poster spiderman.jpg', 'times' => ['12:45', '15:50', '19:00']]
    ];
  }

  public function buildSeatsData(): array {
    $data = [];
    foreach ($this->rows as $rIdx => $rChar) {
      for ($c = 1; $c <= $this->cols; $c++) {
        $seat = new Seat($rChar, $rIdx, $c);
        $data[$seat->id] = $seat->toArray();
      }
    }
    return $data;
  }

  public function bookSeats(string $movieId, string $time, array $seats): array {
    $cleanMovie = preg_replace('/[^a-zA-Z0-9_-]/', '', $movieId);
    $cleanTime = preg_replace('/[^0-9:]/', '', $time);
    if ($cleanMovie === '' || $cleanTime === '' || empty($seats)) {
      return ['ok' => false, 'message' => 'Data pemesanan tidak valid.'];
    }

    $key = $cleanMovie . '_' . $cleanTime;
    if (!isset($_SESSION[$this->sessionKey][$key])) {
      $_SESSION[$this->sessionKey][$key] = $this->defaultOccupied;
    }

    foreach ($seats as $seatId) {
      $cleanSeat = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) $seatId));
      if ($cleanSeat !== '' && !in_array($cleanSeat, $_SESSION[$this->sessionKey][$key], true)) {
        $_SESSION[$this->sessionKey][$key][] = $cleanSeat;
      }
    }

    return [
      'ok' => true,
      'sessionKey' => $key,
      'occupied' => $_SESSION[$this->sessionKey][$key]
    ];
  }

  public function getAllOccupied(): array {
    return $_SESSION[$this->sessionKey];
  }
}