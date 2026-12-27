<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php?tab=login');
    exit;
}
if ($_SESSION['user_type'] !== 'passager') {
    header('Location: driver.php');
    exit;
}

$uid    = $_SESSION['user_id'];
$error  = '';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($action === 'reserve') {
        $id_trip = (int)($_POST['id_trip'] ?? 0);
        $seats   = (int)($_POST['seats'] ?? 0);

        $stmt = $conn->prepare("SELECT * FROM trips WHERE id_trip = ? AND status <> 'cancelled' AND date_trip >= CURDATE()");
        $stmt->bind_param('i', $id_trip);
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();

        if (!$trip) {
            $error = 'Trajet introuvable.';
        } elseif ($trip['id_conducteur'] == $uid) {
            $error = 'Vous ne pouvez pas réserver votre propre trajet.';
        } else {
            $stmt = $conn->prepare("SELECT COALESCE(SUM(nb_places),0) AS taken FROM reservations WHERE id_trip = ? AND status <> 'annulee'");
            $stmt->bind_param('i', $id_trip);
            $stmt->execute();
            $taken = $stmt->get_result()->fetch_assoc()['taken'];
            $left  = $trip['dispo_seats'] - $taken;

            if ($seats < 1 || $seats > $left) {
                $error = 'Pas assez de places disponibles.';
            } else {
                $stmt = $conn->prepare("INSERT INTO reservations (id_passager, id_trip, nb_places, status, date_reservation) VALUES (?, ?, ?, 'en_attente', NOW())");
                $stmt->bind_param('iii', $uid, $id_trip, $seats);
                $stmt->execute();
                header('Location: passenger.php');
                exit;
            }
        }
    }

    if ($action === 'update') {
      $id_res = (int)($_POST['id_reservation'] ?? 0);
      $seats  = (int)($_POST['seats'] ?? 1);

      $stmt = $conn->prepare(
        "SELECT r.id_trip, r.nb_places, r.status, t.dispo_seats
          FROM reservations r
          JOIN trips t ON t.id_trip = r.id_trip
          WHERE r.id_reservation = ? AND r.id_passager = ? AND r.status <> 'annulee'"
      );
      $stmt->bind_param('ii', $id_res, $uid);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();

      if ($row && $seats >= 1) {
          $stmt = $conn->prepare("SELECT COALESCE(SUM(nb_places),0) AS taken FROM reservations WHERE id_trip = ? AND status <> 'annulee' AND id_reservation <> ?");
          $stmt->bind_param('ii', $row['id_trip'], $id_res);
          $stmt->execute();
          $taken = $stmt->get_result()->fetch_assoc()['taken'];

          if ($seats <= $row['dispo_seats'] - $taken) {
              $new_status = ($seats > $row['nb_places']) ? 'en_attente' : $row['status'];
              $stmt = $conn->prepare("UPDATE reservations SET nb_places = ?, status = ? WHERE id_reservation = ? AND id_passager = ?");
              $stmt->bind_param('isii', $seats, $new_status, $id_res, $uid);
              $stmt->execute();
          }
      }
      header('Location: passenger.php');
      exit;
    }

    if ($action === 'cancel') {
        $id_res = (int)($_POST['id_reservation'] ?? 0);
        $stmt = $conn->prepare("UPDATE reservations SET status = 'annulee' WHERE id_reservation = ? AND id_passager = ?");
        $stmt->bind_param('ii', $id_res, $uid);
        $stmt->execute();
        header('Location: passenger.php');
        exit;
    }

    if ($action === 'review') {
        $id_res = (int)($_POST['id_reservation'] ?? 0);
        $note   = (int)($_POST['note'] ?? 0);
        $avis   = trim($_POST['avis'] ?? '');

        if ($note >= 1 && $note <= 5 && $avis !== '') {
            $stmt = $conn->prepare(
              "SELECT r.id_reservation
               FROM reservations r
               JOIN trips t ON t.id_trip = r.id_trip
               WHERE r.id_reservation = ? AND r.id_passager = ? AND r.status = 'confirmee' AND t.date_trip < CURDATE()"
            );
            $stmt->bind_param('ii', $id_res, $uid);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO reviews (id_reservation, note, avis, date_review) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param('iis', $id_res, $note, $avis);
                $stmt->execute();
            }
        }
        header('Location: passenger.php');
        exit;
    }
}

$stmt = $conn->prepare(
  "SELECT r.*, t.depart_city, t.arrival_city, t.date_trip, t.hour_trip, t.price, t.status AS trip_status,
          rv.note, rv.avis
   FROM reservations r
   JOIN trips t ON t.id_trip = r.id_trip
   LEFT JOIN reviews rv ON rv.id_reservation = r.id_reservation
   WHERE r.id_passager = ?
   ORDER BY t.date_trip DESC"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$mine = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mes réservations | Covoiturage</title>
<link rel="stylesheet" href="./assets/styles.css">
</head>
<body>
<header id="nav"><nav>
  <a class="brand" href="index.php">Covoiturage</a>
  <a href="index.php">Rides</a>
  <a href="account.php?tab=logout" id="logout">Log out</a>
</nav></header>
<main>
  <h1>Mes réservations</h1>
  <p class="mut">Réservez de nouveaux trajets depuis la page <a href="index.php">Rides</a>.</p>

  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <div id="mine" class="grid">
    <?php if ($mine->num_rows === 0): ?>
      <p>Aucune réservation pour le moment.</p>
    <?php else: while ($v = $mine->fetch_assoc()):
      $past = $v['date_trip'] < date('Y-m-d');
    ?>
      <article class="card">
        <ul class="route">
          <li><?= htmlspecialchars($v['depart_city']) ?></li>
          <li><?= htmlspecialchars($v['arrival_city']) ?></li>
        </ul>
        <div><?= htmlspecialchars($v['date_trip']) ?> à <?= htmlspecialchars($v['hour_trip']) ?>.
          <strong><?= htmlspecialchars($v['price']) ?> MAD</strong></div>
        <p>Réservé : <?= (int)$v['nb_places'] ?> place(s)
          <span class="badge <?= htmlspecialchars($v['status']) ?>"><?= htmlspecialchars($v['status']) ?></span></p>

        <?php if (!$past && $v['status'] !== 'annulee'): ?>
          <form class="modify" method="post" action="passenger.php">
            <input type="hidden" name="id_reservation" value="<?= $v['id_reservation'] ?>">
            <label>Places <input name="seats" type="number" min="1" value="<?= (int)$v['nb_places'] ?>" required></label>
            <button name="action" value="update">Modifier</button>
            <button name="action" value="cancel" class="danger">Annuler</button>
          </form>
        <?php elseif ($past && $v['status'] === 'confirmee'): ?>
          <?php if ($v['note'] !== null): ?>
            <p>Avis donné : <strong><?= (int)$v['note'] ?>/5</strong> — <?= htmlspecialchars($v['avis']) ?></p>
          <?php else: ?>
            <form class="review" method="post" action="passenger.php">
              <input type="hidden" name="action" value="review">
              <input type="hidden" name="id_reservation" value="<?= $v['id_reservation'] ?>">
              <label>Note
                <select name="note" required>
                  <option value="">Choisir</option>
                  <option value="5">5</option><option value="4">4</option>
                  <option value="3">3</option><option value="2">2</option><option value="1">1</option>
                </select>
              </label>
              <label>Commentaire <textarea name="avis" required></textarea></label>
              <button>Envoyer l'avis</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </article>
    <?php endwhile; endif; ?>
  </div>
</main>
</body>
</html>