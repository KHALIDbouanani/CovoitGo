<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php?tab=login');
    exit;
}
if ($_SESSION['user_type'] !== 'conducteur') {
    header('Location: passenger.php');
    exit;
}

$uid    = $_SESSION['user_id'];
$error  = '';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($action === 'create' || $action === 'update') {
        $depart  = trim($_POST['depart_city'] ?? '');
        $arrival = trim($_POST['arrival_city'] ?? '');
        $date    = $_POST['date_trip'] ?? '';
        $hour    = $_POST['hour_trip'] ?? '';
        $seats   = (int)($_POST['dispo_seats'] ?? 0);
        $price   = (float)($_POST['price'] ?? 0);

        if (empty($depart) || empty($arrival) || empty($date) || empty($hour) || $seats < 1 || $seats > 8) {
            $error = 'Veuillez remplir correctement tous les champs (places entre 1 et 8).';
        } else {
            if ($action === 'create') {
                $stmt = $conn->prepare(
                  "INSERT INTO trips (id_conducteur, depart_city, arrival_city, hour_trip, date_trip, price, dispo_seats, status)
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'open')"
                );
                $stmt->bind_param('issssdi', $uid, $depart, $arrival, $hour, $date, $price, $seats);
                $stmt->execute();
            } else {
                $id_trip = (int)($_POST['id_trip'] ?? 0);
                $stmt = $conn->prepare(
                  "UPDATE trips
                   SET depart_city = ?, arrival_city = ?, hour_trip = ?, date_trip = ?, price = ?, dispo_seats = ?
                   WHERE id_trip = ? AND id_conducteur = ?"
                );
                $stmt->bind_param('ssssdiii', $depart, $arrival, $hour, $date, $price, $seats, $id_trip, $uid);
                $stmt->execute();
            }
            header('Location: driver.php');
            exit;
        }
    }

    if ($action === 'delete') {
        $id_trip = (int)($_POST['id_trip'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM trips WHERE id_trip = ? AND id_conducteur = ?');
        $stmt->bind_param('ii', $id_trip, $uid);
        $stmt->execute();
        header('Location: driver.php');
        exit;
    }

    if ($action === 'accept' || $action === 'deny') {
        $id_res     = (int)($_POST['id_reservation'] ?? 0);
        $new_status = ($action === 'accept') ? 'confirmee' : 'annulee';

        $stmt = $conn->prepare(
          "UPDATE reservations r
           JOIN trips t ON t.id_trip = r.id_trip
           SET r.status = ?
           WHERE r.id_reservation = ? AND t.id_conducteur = ?"
        );
        $stmt->bind_param('sii', $new_status, $id_res, $uid);
        $stmt->execute();
        header('Location: driver.php');
        exit;
    }
}

$editing = null;
if (!empty($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM trips WHERE id_trip = ? AND id_conducteur = ?');
    $stmt->bind_param('ii', $edit_id, $uid);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
}

$stmt = $conn->prepare('SELECT * FROM trips WHERE id_conducteur = ? ORDER BY date_trip DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$rides = $stmt->get_result();

$stmt = $conn->prepare(
  "SELECT r.*, u.name AS passenger_name, t.depart_city, t.arrival_city, t.date_trip
   FROM reservations r
   JOIN trips t ON t.id_trip = r.id_trip
   JOIN users u ON u.id_user = r.id_passager
   WHERE t.id_conducteur = ?
   ORDER BY r.date_reservation DESC"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$received = $stmt->get_result();

$stmt = $conn->prepare(
  "SELECT rv.*, u.name AS passenger_name, t.depart_city, t.arrival_city
   FROM reviews rv
   JOIN reservations r ON r.id_reservation = rv.id_reservation
   JOIN trips t ON t.id_trip = r.id_trip
   JOIN users u ON u.id_user = r.id_passager
   WHERE t.id_conducteur = ?
   ORDER BY rv.date_review DESC"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$reviews = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mes trajets | Covoiturage</title>
<link rel="stylesheet" href="./assets/styles.css">
</head>
<body>
<header id="nav"><nav>
  <a class="brand" href="index.php">Covoiturage</a>
  <a href="index.php">Rides</a>
  <a href="account.php?tab=logout" id="logout">Log out</a>
</nav></header>
<main>
  <h1>Mes trajets</h1>

  <form method="post" action="driver.php" class="card" novalidate>
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?>
      <input type="hidden" name="id_trip" value="<?= $editing['id_trip'] ?>">
    <?php endif; ?>

    <h2><?= $editing ? 'Modifier le trajet' : 'Publier un trajet' ?></h2>
    <div class="grid">
      <label>From <input name="depart_city" value="<?= htmlspecialchars($editing['depart_city'] ?? '') ?>" required></label>
      <label>To <input name="arrival_city" value="<?= htmlspecialchars($editing['arrival_city'] ?? '') ?>" required></label>
      <label>Date <input name="date_trip" type="date" value="<?= htmlspecialchars($editing['date_trip'] ?? '') ?>" required></label>
      <label>Time <input name="hour_trip" type="time" value="<?= htmlspecialchars($editing['hour_trip'] ?? '') ?>" required></label>
      <label>Seats <input name="dispo_seats" type="number" min="1" max="8" value="<?= htmlspecialchars($editing['dispo_seats'] ?? '') ?>" required></label>
      <label>Price <input name="price" type="number" min="0" step="0.01" value="<?= htmlspecialchars($editing['price'] ?? '') ?>" required></label>
    </div>

    <p class="error"><?= htmlspecialchars($error) ?></p>
    <button><?= $editing ? 'Enregistrer' : 'Publier' ?></button>
    <?php if ($editing): ?>
      <a class="btn alt" href="driver.php">Annuler</a>
    <?php endif; ?>
  </form>

  <h2>Liste de mes trajets</h2>
  <div id="mine" class="grid">
    <?php if ($rides->num_rows === 0): ?>
      <p>Vous n'avez publié aucun trajet.</p>
    <?php else: while ($r = $rides->fetch_assoc()): ?>
      <article class="card">
        <ul class="route">
          <li><?= htmlspecialchars($r['depart_city']) ?></li>
          <li><?= htmlspecialchars($r['arrival_city']) ?></li>
        </ul>
        <div>
          <?= htmlspecialchars($r['date_trip']) ?> à <?= htmlspecialchars($r['hour_trip']) ?>.
          <strong><?= htmlspecialchars($r['price']) ?> MAD</strong>
        </div>
        <div>
          <?= (int)$r['dispo_seats'] ?> places
          <span class="badge <?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span>
        </div>
        <div>
          <a class="btn alt" href="driver.php?edit=<?= $r['id_trip'] ?>">Modifier</a>
          <form method="post" action="driver.php" style="display:inline">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id_trip" value="<?= $r['id_trip'] ?>">
            <button class="danger">Supprimer</button>
          </form>
        </div>
      </article>
    <?php endwhile; endif; ?>
  </div>

  <h2>Réservations reçues</h2>
  <div class="grid">
    <?php if ($received->num_rows === 0): ?>
      <p>Aucune réservation reçue.</p>
    <?php else: while ($v = $received->fetch_assoc()): ?>
      <article class="card">
        <strong><?= htmlspecialchars($v['passenger_name']) ?></strong>
        — <?= htmlspecialchars($v['depart_city']) ?> → <?= htmlspecialchars($v['arrival_city']) ?> (<?= htmlspecialchars($v['date_trip']) ?>)
        <p><?= (int)$v['nb_places'] ?> place(s)
          <span class="badge <?= htmlspecialchars($v['status']) ?>"><?= htmlspecialchars($v['status']) ?></span></p>

        <?php if ($v['status'] === 'en_attente'): ?>
          <form method="post" action="driver.php" style="display:inline">
            <input type="hidden" name="id_reservation" value="<?= $v['id_reservation'] ?>">
            <button name="action" value="accept">Accepter</button>
            <button name="action" value="deny" class="danger">Refuser</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endwhile; endif; ?>
  </div>

  <h2>Avis reçus</h2>
  <div class="grid">
    <?php if ($reviews->num_rows === 0): ?>
      <p>Aucun avis pour le moment.</p>
    <?php else: while ($a = $reviews->fetch_assoc()): ?>
      <article class="card">
        <strong>Note : <?= (int)$a['note'] ?>/5</strong>
        <p><?= htmlspecialchars($a['avis']) ?></p>
        <p class="mut">Par <?= htmlspecialchars($a['passenger_name']) ?> — <?= htmlspecialchars($a['depart_city']) ?> → <?= htmlspecialchars($a['arrival_city']) ?></p>
      </article>
    <?php endwhile; endif; ?>
  </div>
</main>
</body>
</html>