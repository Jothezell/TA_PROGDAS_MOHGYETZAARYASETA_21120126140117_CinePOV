<?php
class UserAccount {
  private string $usersKey = 'cinepov_users';
  private string $currentUserKey = 'cinepov_current_user';
  private string $historyKey = 'cinepov_history';

  public function __construct() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      session_start();
    }
    if (!isset($_SESSION[$this->usersKey])) {
      $_SESSION[$this->usersKey] = [
        'demo' => [
          'name' => 'Pengunjung Demo',
          'username' => 'demo',
          'password' => password_hash('123456', PASSWORD_DEFAULT)
        ]
      ];
    }
    if (!isset($_SESSION[$this->historyKey])) {
      $_SESSION[$this->historyKey] = [];
    }
  }

  public function register(string $name, string $username, string $password): array {
    $cleanName = trim($name);
    $cleanUser = strtolower(trim($username));

    if ($cleanName === '' || $cleanUser === '' || strlen($password) < 4) {
      return ['ok' => false, 'message' => 'Isi nama, username, dan password minimal 4 karakter.'];
    }
    if (isset($_SESSION[$this->usersKey][$cleanUser])) {
      return ['ok' => false, 'message' => 'Username sudah terdaftar, coba pakai yang lain.'];
    }

    $_SESSION[$this->usersKey][$cleanUser] = [
      'name' => $cleanName,
      'username' => $cleanUser,
      'password' => password_hash($password, PASSWORD_DEFAULT)
    ];
    $_SESSION[$this->currentUserKey] = [
      'name' => $cleanName,
      'username' => $cleanUser
    ];

    return ['ok' => true, 'message' => 'Akun berhasil dibuat dan langsung masuk!', 'user' => $_SESSION[$this->currentUserKey]];
  }

  public function login(string $username, string $password): array {
    $cleanUser = strtolower(trim($username));
    $user = $_SESSION[$this->usersKey][$cleanUser] ?? null;

    if (!$user || !password_verify($password, $user['password'])) {
      return ['ok' => false, 'message' => 'Username atau password salah.'];
    }

    $_SESSION[$this->currentUserKey] = [
      'name' => $user['name'],
      'username' => $user['username']
    ];

    return ['ok' => true, 'message' => 'Berhasil sign in!', 'user' => $_SESSION[$this->currentUserKey]];
  }

  public function logout(): void {
    unset($_SESSION[$this->currentUserKey]);
  }

  public function getCurrentUser(): ?array {
    return $_SESSION[$this->currentUserKey] ?? null;
  }

  public function addPurchase(array $record): void {
    $user = $this->getCurrentUser();
    $record['buyer_name'] = $user['name'] ?? 'Tamu';
    $record['buyer_username'] = $user['username'] ?? 'guest';
    $record['created_at'] = date('d/m/Y H:i');
    array_unshift($_SESSION[$this->historyKey], $record);
  }

  public function getHistory(): array {
    return $_SESSION[$this->historyKey];
  }
}