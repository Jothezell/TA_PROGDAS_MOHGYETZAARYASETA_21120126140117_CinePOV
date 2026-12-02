<?php
require_once __DIR__ . '/CinemaSession.php';
require_once __DIR__ . '/SelectionStack.php';
require_once __DIR__ . '/UserAccount.php';

$cinema = new CinemaSession();
$stack = new SelectionStack();
$account = new UserAccount();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  $action = $_POST['action'] ?? '';

  if ($action === 'register') {
    echo json_encode($account->register($_POST['name'] ?? '', $_POST['username'] ?? '', $_POST['password'] ?? ''));
    exit;
  }

  if ($action === 'login') {
    echo json_encode($account->login($_POST['username'] ?? '', $_POST['password'] ?? ''));
    exit;
  }

  if ($action === 'logout') {
    $account->logout();
    echo json_encode(['ok' => true]);
    exit;
  }

  if ($action === 'book_seats') {
    $currentUser = $account->getCurrentUser();
    if (!$currentUser) {
      echo json_encode(['ok' => false, 'requireAuth' => true, 'message' => 'Sesi login berakhir. Silakan Sign In kembali.']);
      exit;
    }

    $movieId = $_POST['movie_id'] ?? '';
    $time = $_POST['time'] ?? '';
    $seats = json_decode($_POST['seats'] ?? '[]', true);
    $seatsArr = is_array($seats) ? $seats : [];

    $res = $cinema->bookSeats($movieId, $time, $seatsArr);
    if (!empty($res['ok'])) {
      $movieTitle = $movieId;
      foreach ($cinema->movies as $m) {
        if ($m['id'] === $movieId) {
          $movieTitle = $m['title'];
          break;
        }
      }

      $allSeats = $cinema->buildSeatsData();
      $total = 0;
      $cleanSeats = [];
      foreach ($seatsArr as $sid) {
        $up = strtoupper((string) $sid);
        if (isset($allSeats[$up])) {
          $total += (int) $allSeats[$up]['price'];
          $cleanSeats[] = $up;
        }
      }
      sort($cleanSeats);

      $account->addPurchase([
        'movie_title' => $movieTitle,
        'time' => $time,
        'seats' => $cleanSeats,
        'total' => $total
      ]);
      $res['history'] = $account->getHistory();
    }

    echo json_encode($res);
    exit;
  }
}

$seatsJson = json_encode($cinema->buildSeatsData(), JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CinePOV — Pemesanan Tiket Bioskop &amp; Simulasi POV</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <div class="brand">Cine<span>POV</span></div>
    <div class="header-right">
      <div id="header-info" class="header-status">Halaman 1 dari 3 • Masuk Akun</div>
      <div id="user-badge-wrap" class="user-badge-wrap hidden">
        <span id="user-pill" class="user-pill">@demo</span>
        <button type="button" class="btn-logout-sm" id="btn-logout">Sign Out</button>
      </div>
    </div>
  </header>

  <main class="container">
    <!-- HALAMAN 1: GERBANG SIGN IN & SIGN UP -->
    <section id="page-auth" class="auth-gate">
      <div class="auth-shell">
        <div class="auth-showcase">
          <span class="hero-badge">CinePOV Studio Experience</span>
          <h1>Pesan Kursi Bioskop Tanpa Salah Pilih Posisi.</h1>
          <p class="showcase-desc">
            Masuk terlebih dahulu untuk memilih film, melihat simulasi sudut pandang mata (POV) tiap kursi secara langsung,
            dan menyimpan riwayat pemesanan tiket Anda.
          </p>
          <ul class="showcase-list">
            <li><strong>Simulasi Sudut Pandang (POV):</strong> Cek jarak layar, kemiringan sudut, dan ketinggian lantai menanjak sebelum membeli.</li>
            <li><strong>Undo Cepat (LIFO Stack):</strong> Batalkan pilihan kursi terakhir dengan satu klik.</li>
            <li><strong>Riwayat Terverifikasi:</strong> Semua tiket terkonfirmasi tercatat otomatis pada akun sesi Anda.</li>
          </ul>
          <div class="demo-box">
            <div>
              <div class="demo-title">Akun Uji Coba Instan</div>
              <div class="demo-cred">Username: <code>demo</code> • Password: <code>123456</code></div>
            </div>
            <button type="button" class="btn-demo-fill" id="btn-fill-demo">Isi Otomatis</button>
          </div>
        </div>

        <div class="auth-panel">
          <div class="auth-switcher">
            <button type="button" class="switch-btn active" id="tab-signin">Sign In</button>
            <button type="button" class="switch-btn" id="tab-signup">Sign Up</button>
          </div>

          <div class="auth-panel-head">
            <h2 id="auth-title">Selamat Datang Kembali</h2>
            <p id="auth-sub">Masukkan username dan password untuk lanjut ke pemilihan film.</p>
          </div>

          <form id="auth-form" class="auth-form-stack">
            <div class="field hidden" id="field-name">
              <label for="inp-name">Nama Lengkap</label>
              <input type="text" id="inp-name" placeholder="Contoh: Budi Santoso" autocomplete="name">
            </div>
            <div class="field">
              <label for="inp-user">Username</label>
              <input type="text" id="inp-user" placeholder="Masukkan username" autocomplete="username" required>
            </div>
            <div class="field">
              <label for="inp-pass">Password</label>
              <input type="password" id="inp-pass" placeholder="Minimal 4 karakter" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn-auth-primary" id="btn-auth-submit">Sign In &amp; Lanjut Pilih Film &#8594;</button>
          </form>

          <div id="auth-msg" class="auth-msg hidden"></div>
        </div>
      </div>
    </section>

    <!-- HALAMAN 2: PILIH FILM & JAM TAYANG -->
    <section id="page-movies" class="hidden">
      <div class="welcome-banner">
        <div>
          <span class="hero-badge">Halaman 2 dari 3 • Katalog Film</span>
          <h2 id="welcome-user-title">Halo, Pengunjung! Mau nonton apa hari ini?</h2>
          <p>Pilih film di bawah untuk melihat jadwal tayang di Studio 1.</p>
        </div>
      </div>

      <div class="step-heading">
        <h3>Sedang Tayang</h3>
        <span>3 Film • Studio 1</span>
      </div>
      <div class="movie-grid" id="movie-grid"></div>

      <div class="showtime-panel hidden" id="showtime-panel">
        <div class="showtime-title" id="showtime-movie-title">Pilih Jam Tayang</div>
        <div class="showtime-sub">Klik jam tayang untuk masuk ke Halaman 3 (Pemilihan Kursi &amp; Simulasi POV).</div>
        <div class="time-list" id="time-list"></div>
      </div>
    </section>

    <!-- HALAMAN 3: PILIH KURSI, SIMULASI POV & CHECKOUT -->
    <section id="page-booking" class="hidden">
      <div class="booking-bar">
        <div class="selected-show">Film &amp; Jadwal: <span id="active-session-label">-</span></div>
        <button type="button" class="btn-back" id="btn-back">&#8592; Ganti Film / Jam</button>
      </div>
      <div class="main-grid">
        <section class="card">
          <div class="card-title">Pilih Kursi Studio 1 (Lantai Menanjak)</div>
          <div class="card-sub">Baris depan lebih rendah, semakin ke belakang lantai makin naik seperti bioskop pada umumnya.</div>
          <div class="screen-arch"><div class="screen-glow"></div><div class="screen-label">LAYAR UTAMA STUDIO</div></div>
          <div class="slope-indicator">
            <span>Depan (Baris A): Paling Rendah</span>
            <span>Arah Lantai Menanjak &#8595;</span>
            <span>Belakang (Baris F): Paling Tinggi</span>
          </div>
          <div class="seat-map" id="seat-map"></div>
          <div class="legend">
            <div class="legend-item"><span class="dot dot-available"></span> Tersedia</div>
            <div class="legend-item"><span class="dot dot-sweet"></span> Sweet Spot</div>
            <div class="legend-item"><span class="dot dot-selected"></span> Dipilih</div>
            <div class="legend-item"><span class="dot dot-occupied"></span> Terisi</div>
          </div>
        </section>

        <aside class="card">
          <div class="card-title">Simulasi Pandangan Mata (POV)</div>
          <div class="card-sub">Menghitung arah horizontal (kiri/kanan) dan vertikal (mendongak/menukik) sesuai ketinggian kursi.</div>
          <div class="pov-stage">
            <div class="pov-hud">
              <span id="pov-seat-label">POV Kursi: D5</span>
              <span class="badge-comfort comfort-sweet" id="pov-badge">Sweet Spot</span>
            </div>
            <div class="pov-screen" id="pov-screen">
              <div class="pov-movie-title" id="pov-movie-name">Interstellar</div>
              <div class="pov-sub" id="pov-time-sub">Jam Tayang: 13:30</div>
            </div>
            <div class="front-heads" id="front-heads">
              <div class="head-silhouette"></div><div class="head-silhouette"></div><div class="head-silhouette"></div>
            </div>
          </div>
          <div class="pov-metrics">
            <div class="metric-box"><div class="metric-label">Jarak Layar</div><div class="metric-val" id="m-dist">11.5 m</div></div>
            <div class="metric-box"><div class="metric-label">Sudut Pandang</div><div class="metric-val" id="m-angle">0° H • 0° V</div></div>
            <div class="metric-box"><div class="metric-label">Harga Kursi</div><div class="metric-val" id="m-price">Rp 50.000</div></div>
          </div>
          <div class="pov-note" id="pov-note">
            Posisi terbaik di studio! Lantai menanjak memberi garis pandang bersih, jarak pas, dan sudut lurus.
          </div>
          <div class="checkout-box">
            <div class="summary-row"><span>Pemesan Aktif:</span><strong id="buyer-status">-</strong></div>
            <div class="summary-row"><span>Kursi Dipilih:</span><strong id="selected-list">Belum ada</strong></div>
            <div class="summary-row"><span>Riwayat Stack (Undo):</span><strong id="stack-info">Kosong</strong></div>
            <div class="summary-row total"><span>Total Bayar:</span><span id="total-price">Rp 0</span></div>
            <div class="action-row">
              <button type="button" class="btn-undo" id="btn-undo">Undo (Stack)</button>
              <button type="button" class="btn-book" id="btn-book">Konfirmasi Pemesanan Tiket</button>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <!-- RIWAYAT PEMBELIAN (TAMPIL SETELAH SIGN IN) -->
    <section class="history-card hidden" id="history-section">
      <div class="step-heading">
        <h3>Riwayat Pembelian Tiket</h3>
        <span id="history-count">0 Transaksi</span>
      </div>
      <div id="history-list" class="history-list"></div>
    </section>
  </main>

  <script>
    const MOVIES = <?= json_encode($cinema->movies, JSON_UNESCAPED_UNICODE) ?>;
    const ROWS = <?= json_encode($cinema->rows) ?>, COLS = <?= (int) $cinema->cols ?>;
    const DEFAULT_OCCUPIED = <?= json_encode($cinema->defaultOccupied) ?>;
    const SEATS_DATA = <?= $seatsJson ?>;
    const INITIAL_SESSION_OCCUPIED = <?= json_encode($cinema->getAllOccupied()) ?>;
    let currentUser = <?= json_encode($account->getCurrentUser(), JSON_UNESCAPED_UNICODE) ?>;
    let purchaseHistory = <?= json_encode($account->getHistory(), JSON_UNESCAPED_UNICODE) ?>;

    class SelectionStack {
      constructor() { this.items = []; }
      push(item) { this.items.push(item); }
      pop() { return this.items.pop() || null; }
      peek() { return this.items[this.items.length - 1] || null; }
      size() { return this.items.length; }
      clear() { this.items = []; }
    }

    const sessionOccupiedMap = new Map();
    Object.entries(INITIAL_SESSION_OCCUPIED || {}).forEach(([k, v]) => {
      if (Array.isArray(v)) sessionOccupiedMap.set(k, new Set(v));
    });
    const getOccupiedForSession = (mId, t) => {
      const key = `${mId}_${t}`;
      if (!sessionOccupiedMap.has(key)) sessionOccupiedMap.set(key, new Set(DEFAULT_OCCUPIED));
      return sessionOccupiedMap.get(key);
    };

    let authMode = 'login';
    let chosenMovie = null, chosenTime = '';
    let occupiedSeats = new Set(DEFAULT_OCCUPIED);
    let selectedSeats = new Set();
    let activePreviewSeat = SEATS_DATA['D5'];
    const undoStack = new SelectionStack();

    const pageAuth = document.getElementById('page-auth');
    const pageMovies = document.getElementById('page-movies');
    const pageBooking = document.getElementById('page-booking');
    const historySection = document.getElementById('history-section');
    const headerInfo = document.getElementById('header-info');
    const movieGrid = document.getElementById('movie-grid');
    const showtimePanel = document.getElementById('showtime-panel');
    const showtimeMovieTitle = document.getElementById('showtime-movie-title');
    const timeList = document.getElementById('time-list');
    const seatMapEl = document.getElementById('seat-map');
    const btnUndo = document.getElementById('btn-undo');
    const btnBook = document.getElementById('btn-book');
    const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

    function showPage(pageName) {
      pageAuth.classList.toggle('hidden', pageName !== 'auth');
      pageMovies.classList.toggle('hidden', pageName !== 'movies');
      pageBooking.classList.toggle('hidden', pageName !== 'booking');
      historySection.classList.toggle('hidden', pageName === 'auth');

      if (pageName === 'auth') {
        headerInfo.textContent = 'Halaman 1 dari 3 • Masuk Akun';
      } else if (pageName === 'movies') {
        headerInfo.textContent = 'Halaman 2 dari 3 • Pilih Film & Jam';
      } else {
        headerInfo.textContent = 'Halaman 3 dari 3 • Pilih Kursi & Simulasi POV';
      }
    }

    function setAuthMode(mode) {
      authMode = mode;
      const isSignup = mode === 'register';
      document.getElementById('tab-signin').classList.toggle('active', !isSignup);
      document.getElementById('tab-signup').classList.toggle('active', isSignup);
      document.getElementById('field-name').classList.toggle('hidden', !isSignup);
      document.getElementById('inp-name').required = isSignup;
      document.getElementById('auth-title').textContent = isSignup ? 'Buat Akun Baru' : 'Selamat Datang Kembali';
      document.getElementById('auth-sub').textContent = isSignup
        ? 'Daftar sekali untuk langsung masuk dan memesan tiket bioskop.'
        : 'Masukkan username dan password untuk lanjut ke pemilihan film.';
      document.getElementById('btn-auth-submit').innerHTML = isSignup
        ? 'Daftar &amp; Masuk &#8594;'
        : 'Sign In &amp; Lanjut Pilih Film &#8594;';
      document.getElementById('auth-msg').classList.add('hidden');
    }

    function showAuthMsg(text, ok) {
      const box = document.getElementById('auth-msg');
      box.textContent = text;
      box.className = `auth-msg ${ok ? 'ok' : 'err'}`;
    }

    function syncAuthUI() {
      const badgeWrap = document.getElementById('user-badge-wrap');
      if (currentUser) {
        badgeWrap.classList.remove('hidden');
        document.getElementById('user-pill').textContent = `${currentUser.name} (@${currentUser.username})`;
        document.getElementById('welcome-user-title').textContent = `Halo, ${currentUser.name}! Mau nonton apa hari ini?`;
        document.getElementById('buyer-status').textContent = `${currentUser.name} (@${currentUser.username})`;
        showPage('movies');
      } else {
        badgeWrap.classList.add('hidden');
        chosenMovie = null;
        chosenTime = '';
        showtimePanel.classList.add('hidden');
        showPage('auth');
      }
    }

    document.getElementById('tab-signin').addEventListener('click', () => setAuthMode('login'));
    document.getElementById('tab-signup').addEventListener('click', () => setAuthMode('register'));

    document.getElementById('btn-fill-demo').addEventListener('click', () => {
      setAuthMode('login');
      document.getElementById('inp-user').value = 'demo';
      document.getElementById('inp-pass').value = '123456';
      document.getElementById('inp-user').focus();
    });

    document.getElementById('auth-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const body = new URLSearchParams({
        action: authMode,
        name: document.getElementById('inp-name').value,
        username: document.getElementById('inp-user').value,
        password: document.getElementById('inp-pass').value
      });
      const res = await fetch('index.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() });
      const data = await res.json();
      if (data.ok && data.user) {
        currentUser = data.user;
        document.getElementById('inp-pass').value = '';
        syncAuthUI();
        renderMovies();
        renderHistory();
      } else {
        showAuthMsg(data.message || 'Gagal memproses akun.', false);
      }
    });

    document.getElementById('btn-logout').addEventListener('click', async () => {
      const body = new URLSearchParams({ action: 'logout' });
      await fetch('index.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() });
      currentUser = null;
      setAuthMode('login');
      syncAuthUI();
      showAuthMsg('Anda telah keluar dari akun.', true);
    });

    function renderHistory() {
      const listEl = document.getElementById('history-list');
      document.getElementById('history-count').textContent = `${purchaseHistory.length} Transaksi`;
      if (!purchaseHistory.length) {
        listEl.innerHTML = '<div class="history-empty">Belum ada transaksi pembelian tiket pada sesi ini.</div>';
        return;
      }
      listEl.innerHTML = '';
      purchaseHistory.forEach((item) => {
        const row = document.createElement('div');
        row.className = 'history-item';
        row.innerHTML = `
          <div>
            <div class="history-movie">${item.movie_title} • ${item.time} WIB</div>
            <div class="history-meta">Pembeli: <strong>${item.buyer_name}</strong> (@${item.buyer_username}) • Kursi: <strong>${(item.seats || []).join(', ')}</strong></div>
            <div class="history-time">Dicatat pada ${item.created_at}</div>
          </div>
          <div class="history-price">${rupiah(item.total)}</div>`;
        listEl.appendChild(row);
      });
    }

    function renderMovies() {
      movieGrid.innerHTML = '';
      MOVIES.forEach((m) => {
        const card = document.createElement('div');
        card.className = `movie-card${chosenMovie && chosenMovie.id === m.id ? ' active' : ''}`;
        card.innerHTML = `
          <div class="poster"><img src="${m.poster}" alt="${m.title}" class="poster-img"><span class="poster-tag">STUDIO 1</span></div>
          <div class="movie-body"><div class="movie-title">${m.title}</div><div class="movie-meta">${m.genre}</div></div>`;
        card.addEventListener('click', () => selectMovie(m));
        movieGrid.appendChild(card);
      });
    }

    function selectMovie(movie) {
      chosenMovie = movie;
      renderMovies();
      showtimePanel.classList.remove('hidden');
      showtimeMovieTitle.textContent = `Pilih Jam Tayang — ${movie.title}`;
      timeList.innerHTML = '';
      movie.times.forEach((t) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-time';
        btn.textContent = `${t} WIB`;
        btn.addEventListener('click', () => openBookingPage(movie, t));
        timeList.appendChild(btn);
      });
    }

    function openBookingPage(movie, time) {
      if (!currentUser) { syncAuthUI(); return; }
      chosenMovie = movie; chosenTime = time;
      occupiedSeats = getOccupiedForSession(movie.id, time);
      selectedSeats = new Set(); undoStack.clear(); activePreviewSeat = SEATS_DATA['D5'];
      showPage('booking');
      document.getElementById('active-session-label').textContent = `${movie.title} • ${time} WIB`;
      document.getElementById('pov-movie-name').textContent = movie.title;
      document.getElementById('pov-time-sub').textContent = `Jam Tayang: ${time} WIB • Studio 1`;
      updatePOV(activePreviewSeat); updateSummary(); renderSeats();
    }

    document.getElementById('btn-back').addEventListener('click', () => {
      showPage('movies');
    });

    function updatePOV(seat) {
      activePreviewSeat = seat;
      const scale = (1.30 - seat.rowIdx * 0.105).toFixed(2);
      const tx = (-seat.offsetX * 16).toFixed(0);
      const ty = ((seat.rowIdx - 2.5) * -7).toFixed(0);
      const ry = (-seat.offsetX * 5.2).toFixed(1);
      const rx = (seat.vAngle * 1.3).toFixed(1);
      document.getElementById('pov-screen').style.transform = `translate(${tx}px,${ty}px) scale(${scale}) rotateY(${ry}deg) rotateX(${rx}deg)`;

      const heads = document.getElementById('front-heads');
      heads.style.display = seat.rowIdx === 0 ? 'none' : 'flex';
      if (seat.rowIdx > 0) {
        heads.style.transform = `translateY(${Math.max(-18, 6 - seat.rowIdx * 4.5)}px) scale(${Math.max(0.75, 1.08 - seat.rowIdx * 0.055).toFixed(2)})`;
      }

      document.getElementById('pov-seat-label').textContent = `POV Kursi: ${seat.id} (Naik +${seat.elevation}m)`;
      document.getElementById('m-dist').textContent = `${seat.distance} m`;
      document.getElementById('m-price').textContent = rupiah(seat.price);
      const hText = seat.hAngle === 0 ? '0° H' : seat.hAngle < 0 ? `${Math.abs(seat.hAngle)}° Ki` : `${seat.hAngle}° Ka`;
      const vText = seat.vAngle === 0 ? '0° V' : seat.vAngle > 0 ? `+${seat.vAngle}° Dongak` : `${seat.vAngle}° Tukik`;
      document.getElementById('m-angle').textContent = `${hText} • ${vText}`;
      const badge = document.getElementById('pov-badge');
      badge.className = `badge-comfort ${seat.pov.cls}`;
      badge.textContent = seat.pov.label;
      document.getElementById('pov-note').textContent = seat.pov.note;
    }

    function updateSummary() {
      const list = Array.from(selectedSeats).sort();
      const top = undoStack.peek();
      btnUndo.disabled = undoStack.size() === 0;
      document.getElementById('stack-info').textContent = top ? `${undoStack.size()} aksi (Top: ${top.seatId})` : 'Kosong';
      const total = list.reduce((sum, id) => sum + (SEATS_DATA[id]?.price || 0), 0);
      document.getElementById('selected-list').textContent = list.length ? list.join(', ') : 'Belum ada';
      document.getElementById('total-price').textContent = rupiah(total);
      btnBook.disabled = list.length === 0;
    }

    function renderSeats() {
      seatMapEl.innerHTML = '';
      ROWS.forEach((rChar) => {
        const rowDiv = document.createElement('div');
        rowDiv.className = 'seat-row';
        const makeLabel = () => { const lbl = document.createElement('div'); lbl.className = 'row-label'; lbl.textContent = rChar; return lbl; };
        rowDiv.appendChild(makeLabel());
        for (let col = 1; col <= COLS; col++) {
          if (col === 6) { const aisle = document.createElement('div'); aisle.className = 'aisle'; rowDiv.appendChild(aisle); }
          const seatId = `${rChar}${col}`, seatObj = SEATS_DATA[seatId];
          const btn = document.createElement('button');
          btn.type = 'button'; btn.className = 'seat'; btn.textContent = col;
          if (seatObj.isSweetSpot) btn.classList.add('sweet-zone');
          if (occupiedSeats.has(seatId)) btn.classList.add('occupied');
          if (selectedSeats.has(seatId)) btn.classList.add('selected');
          if (activePreviewSeat.id === seatId) btn.classList.add('previewing');
          btn.addEventListener('click', () => {
            if (occupiedSeats.has(seatId)) return;
            if (selectedSeats.has(seatId)) { selectedSeats.delete(seatId); undoStack.push({ type: 'deselect', seatId }); }
            else { selectedSeats.add(seatId); undoStack.push({ type: 'select', seatId }); }
            updatePOV(seatObj); updateSummary(); renderSeats();
          });
          rowDiv.appendChild(btn);
        }
        rowDiv.appendChild(makeLabel());
        seatMapEl.appendChild(rowDiv);
      });
    }

    btnUndo.addEventListener('click', () => {
      const last = undoStack.pop(); if (!last) return;
      if (last.type === 'select') selectedSeats.delete(last.seatId); else selectedSeats.add(last.seatId);
      if (SEATS_DATA[last.seatId]) updatePOV(SEATS_DATA[last.seatId]);
      updateSummary(); renderSeats();
    });

    btnBook.addEventListener('click', async () => {
      const booked = Array.from(selectedSeats).sort();
      if (!booked.length || !chosenMovie || !chosenTime) return;

      const body = new URLSearchParams({ action: 'book_seats', movie_id: chosenMovie.id, time: chosenTime, seats: JSON.stringify(booked) });
      const res = await fetch('index.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() });
      const data = await res.json();

      if (!data.ok) {
        alert(data.message || 'Gagal memesan tiket.');
        if (data.requireAuth) { currentUser = null; syncAuthUI(); }
        return;
      }

      booked.forEach((id) => occupiedSeats.add(id));
      selectedSeats.clear(); undoStack.clear();
      if (Array.isArray(data.occupied)) {
        sessionOccupiedMap.set(`${chosenMovie.id}_${chosenTime}`, new Set(data.occupied));
        occupiedSeats = getOccupiedForSession(chosenMovie.id, chosenTime);
      }
      if (Array.isArray(data.history)) {
        purchaseHistory = data.history;
        renderHistory();
      }

      alert(`Tiket untuk ${chosenMovie.title} (${chosenTime} WIB)\nKursi: ${booked.join(', ')}\nBerhasil dipesan atas nama ${currentUser.name}!`);
      updateSummary(); renderSeats();
      historySection.scrollIntoView({ behavior: 'smooth' });
    });

    syncAuthUI();
    renderMovies();
    renderHistory();
  </script>
</body>
</html>