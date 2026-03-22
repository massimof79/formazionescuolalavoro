<?php
session_start();
if (isset($_SESSION['utente_id'])) { header('Location: aziende.php'); exit; }

$errore = $successo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config.php';
    $username = trim($_POST['username'] ?? '');
    $nome     = trim($_POST['nome']     ?? '');
    $cognome  = trim($_POST['cognome']  ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']  ?? '';
    $password2= $_POST['password2'] ?? '';

    if (!$username || !$nome || !$cognome || !$email || !$password)
        $errore = 'Tutti i campi sono obbligatori.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errore = 'Email non valida.';
    elseif (strlen($password) < 8)
        $errore = 'Password di almeno 8 caratteri.';
    elseif ($password !== $password2)
        $errore = 'Le password non coincidono.';
    else {
        $pdo = getDB();
        $chk = $pdo->prepare('SELECT id FROM UTENTI WHERE username=? OR email=?');
        $chk->execute([$username, $email]);
        if ($chk->fetch()) {
            $errore = 'Username o email già in uso.';
        } else {
            $pdo->prepare('INSERT INTO UTENTI (username,password,nome,cognome,email,ruolo) VALUES (?,?,?,?,?,\'standard\')')
                ->execute([$username, password_hash($password, PASSWORD_BCRYPT), $nome, $cognome, $email]);
            $successo = 'Registrazione completata. Puoi ora effettuare il login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<title>Registrazione — FSL</title>
<style>
  body { font-family: sans-serif; max-width: 400px; margin: 60px auto; padding: 0 1rem; }
  h1   { margin-bottom: 1.2rem; }
  label { display: block; margin-bottom: .2rem; font-size: .9rem; }
  input { width: 100%; padding: .45rem; margin-bottom: .9rem; box-sizing: border-box; }
  button { padding: .5rem 1.2rem; cursor: pointer; }
  .err { color: red; margin-bottom: .8rem; }
  .ok  { color: green; margin-bottom: .8rem; }
  a { font-size: .9rem; }
</style>
</head>
<body>
<h1>Registrazione</h1>
<?php if ($errore):  ?><p class="err"><?= htmlspecialchars($errore)  ?></p><?php endif; ?>
<?php if ($successo): ?><p class="ok"><?= htmlspecialchars($successo) ?></p><?php endif; ?>
<?php if (!$successo): ?>
<form method="POST">
  <label>Nome</label>
  <input type="text" name="nome" required>
  <label>Cognome</label>
  <input type="text" name="cognome" required>
  <label>Username</label>
  <input type="text" name="username" required>
  <label>Email</label>
  <input type="email" name="email" required>
  <label>Password (min. 8 caratteri)</label>
  <input type="password" name="password" required>
  <label>Conferma Password</label>
  <input type="password" name="password2" required>
  <button type="submit">Registrati</button>
</form>
<?php endif; ?>
<p><a href="login.php">Hai già un account? Accedi</a></p>
</body>
</html>
