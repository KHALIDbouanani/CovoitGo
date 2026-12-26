<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
require_once __DIR__ . '/config/db.php';

$tab = $_GET['tab'] ?? 'login';

// --- Déconnexion ---
if ($tab === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Si déjà connecté, on renvoie vers l'accueil ou l'espace conducteur
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_type'] === 'conducteur' ? 'driver.php' : 'index.php'));
    exit;
}

$error = '';

// --- Traitement des formulaires ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // INSCRIPTION
    if ($action === 'register') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $type  = $_POST['type'] ?? 'passager';

        if (empty($name) || empty($email) || empty($pass)) {
            $error = 'Veuillez remplir tous les champs.';
        } elseif (strlen($pass) < 6) {
            $error = 'Le mot de passe doit contenir au moins 6 caractères.';
        } else {
            // Vérifier si l'email existe déjà
            $chk = $conn->prepare('SELECT id_user FROM users WHERE email = ?');
            $chk->bind_param('s', $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = 'Cet email est déjà enregistré.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (name, email, password, type) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $name, $email, $hash, $type);
                $stmt->execute();

                $_SESSION['user_id']   = $conn->insert_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_type'] = $type;

                header('Location: ' . ($type === 'conducteur' ? 'driver.php' : 'index.php'));
                exit;
            }
        }
    }

    // CONNEXION
    if ($action === 'login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';

        if (empty($email) || empty($pass)) {
            $error = 'Veuillez remplir tous les champs.';
        } else {
            $stmt = $conn->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $u = $stmt->get_result()->fetch_assoc();

            // password_verify pour les nouveaux comptes + comparaison directe pour les comptes de base.sql
            if ($u && (password_verify($pass, $u['password']) || $u['password'] === $pass)) {
                $_SESSION['user_id']   = $u['id_user'];
                $_SESSION['user_name'] = $u['name'];
                $_SESSION['user_type'] = $u['type'];

                header('Location: ' . ($u['type'] === 'conducteur' ? 'driver.php' : 'index.php'));
                exit;
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Compte | Covoiturage</title>
<link rel="stylesheet" href="./assets/styles.css">
</head>
<body>
<main class="narrow">

<?php if ($tab === 'register'): ?>
  <h1>Create your account</h1>
  <form method="post" action="account.php?tab=register" class="card" novalidate>
    <input type="hidden" name="action" value="register">
    <label>Name <input name="name" required></label>
    <label>Email <input name="email" type="email" required></label>
    <label>Password (6+) <input name="password" type="password" minlength="6" required></label>
    <label>Role
      <select name="type">
        <option value="passager">Passenger</option>
        <option value="conducteur">Driver</option>
      </select>
    </label>
    <p class="error"><?= htmlspecialchars($error) ?></p>
    <button>Register</button>
  </form>
  <p class="mut auth-note">Already registered? <a href="account.php?tab=login">Log in</a></p>

<?php else: ?>
  <h1>Log in</h1>
  <form method="post" action="account.php?tab=login" class="card" novalidate>
    <input type="hidden" name="action" value="login">
    <label>Email <input name="email" type="email" required></label>
    <label>Password <input name="password" type="password" required></label>
    <p class="error"><?= htmlspecialchars($error) ?></p>
    <button>Log in</button>
  </form>
  <p class="mut auth-note">No account? <a href="account.php?tab=register">Register</a></p>
  <p class="mut auth-demo">Demo: yassine@demo.com / password1 or salma@demo.com / password2.</p>
<?php endif; ?>

</main>
</body>
</html>