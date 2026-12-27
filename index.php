<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once __DIR__ . '/config/db.php';

$logged = isset($_SESSION['user_id']);
$role   = $_SESSION['user_type'] ?? null;

$from = trim($_GET['from'] ?? '');
$to   = trim($_GET['to'] ?? '');
$date = $_GET['date'] ?? '';

$sql = "SELECT t.*, u.name AS driver_name,
               (SELECT COALESCE(SUM(nb_places),0) FROM reservations r
                WHERE r.id_trip = t.id_trip AND r.status <> 'annulee') AS taken
        FROM trips t
        JOIN users u ON u.id_user = t.id_conducteur
        WHERE t.status <> 'cancelled' AND t.date_trip >= CURDATE()";
$params = []; $types = '';
if ($from !== '') { $sql .= ' AND t.depart_city LIKE ?';  $params[] = "%$from%"; $types .= 's'; }
if ($to   !== '') { $sql .= ' AND t.arrival_city LIKE ?'; $params[] = "%$to%";   $types .= 's'; }
if ($date !== '') { $sql .= ' AND t.date_trip = ?';       $params[] = $date;     $types .= 's'; }
$sql .= ' ORDER BY t.date_trip, t.hour_trip';

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rides | Covoiturage</title>
<link rel="stylesheet" href="./assets/styles.css">
</head>
<body>
<header id="nav"><nav>
  <a class="brand" href="index.php">Covoiturage</a>
  <?php if ($logged): ?>
    <?php if ($role === 'conducteur'): ?>
      <a href="driver.php">Mes trajets</a>
    <?php else: ?>
      <a href="passenger.php">Mes réservations</a>
    <?php endif; ?>
    <a href="account.php?tab=logout" id="logout">Log out</a>
  <?php else: ?>
    <a href="account.php?tab=login">Log in</a>
    <a href="account.php?tab=register">Register</a>
  <?php endif; ?>
</nav></header>
<main>
  <div class="page-head">
    <div>
      <h1>Available rides</h1>
      <p class="mut">Filter by route or date, then reserve a seat.</p>
    </div>
  </div>

  <form method="get" class="card grid" role="search">
    <label>From <input name="from" value="<?= htmlspecialchars($from) ?>"></label>
    <label>To <input name="to" value="<?= htmlspecialchars($to) ?>"></label>
    <label>Date <input name="date" type="date" value="<?= htmlspecialchars($date) ?>"></label>
    <button>Search</button>
  </form>

  <div id="rides" class="grid">
    <?php if ($result->num_rows === 0): ?>
      <p>No rides match.</p>
    <?php else: while ($t = $result->fetch_assoc()):
      $left = $t['dispo_seats'] - $t['taken'];
    ?>
      <article class="card">
        <ul class="route">
          <li><?= htmlspecialchars($t['depart_city']) ?></li>
          <li><?= htmlspecialchars($t['arrival_city']) ?></li>
        </ul>
        <div><?= htmlspecialchars($t['date_trip']) ?> at <?= htmlspecialchars($t['hour_trip']) ?>.
          <strong><?= htmlspecialchars($t['price']) ?> MAD</strong> per seat</div>
        <div><?= $left ?>/<?= (int)$t['dispo_seats'] ?> seats left
          <span class="badge <?= htmlspecialchars($t['status']) ?>"><?= htmlspecialchars($t['status']) ?></span></div>
        <details><summary>Ride details</summary>
          <p>Driver: <?= htmlspecialchars($t['driver_name']) ?></p></details>

        <?php if ($left > 0): ?>
          <?php if (!$logged): ?>
            <p class="mut"><a href="account.php?tab=login">Log in</a> to reserve.</p>
          <?php elseif ($role === 'passager'): ?>
            <form class="reserve" method="post" action="passenger.php">
              <input type="hidden" name="action" value="reserve">
              <input type="hidden" name="id_trip" value="<?= $t['id_trip'] ?>">
              <label>Seats <input name="seats" type="number" min="1" max="<?= $left ?>" value="1" required></label>
              <button>Reserve</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </article>
    <?php endwhile; endif; ?>
  </div>
</main>
</body>
</html>