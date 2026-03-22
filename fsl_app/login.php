<?php
session_start();
if (isset($_SESSION['utente_id'])) { header('Location: aziende.php'); exit; }

$errore = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = getDB()->prepare('SELECT id, password, nome, cognome, ruolo FROM UTENTI WHERE username = ?');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password'])) {
        $_SESSION['utente_id'] = $u['id'];
        $_SESSION['nome']      = $u['nome'] . ' ' . $u['cognome'];
        header('Location: aziende.php'); exit;
    }
    $errore = 'Credenziali non valide.';
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<title>Login — FSL</title>
<style>
  body { font-family: sans-serif; max-width: 360px; margin: 80px auto; padding: 0 1rem; }
  h1   { margin-bottom: 1.2rem; }
  label { display: block; margin-bottom: .2rem; font-size: .9rem; }
  input { width: 100%; padding: .45rem; margin-bottom: .9rem; box-sizing: border-box; }
  button { padding: .5rem 1.2rem; cursor: pointer; }
  .err { color: red; margin-bottom: .8rem; }
  a { font-size: .9rem; }
</style>
</head>
<body>
<h1>Accesso FSL</h1>
<?php if ($errore): ?><p class="err"><?= htmlspecialchars($errore) ?></p><?php endif; ?>
<form method="POST">
  <label>Username</label>
  <input type="text" name="username" required autofocus>
  <label>Password</label>
  <input type="password" name="password" required>
  <button type="submit">Entra</button>
</form>
<p><a href="registrazione.php">Registrati</a></p>
</body>
</html>
