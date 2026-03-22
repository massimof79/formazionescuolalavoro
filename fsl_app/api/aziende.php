<?php
session_start();
if (!isset($_SESSION['utente_id'])) { http_response_code(401); echo json_encode(['errore'=>'Non autenticato.']); exit; }

require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$piva   = trim($_GET['piva'] ?? '');
$pdo    = getDB();

/* GET per recuperare dati */

if ($method === 'GET') {
    if ($piva) {
        $s = $pdo->prepare('SELECT * FROM AZIENDA WHERE P_iva=?');
        $s->execute([$piva]);
        $r = $s->fetch();
        echo $r ? json_encode($r) : json_encode(['errore'=>'Non trovata.']);
    } else {
        $s = $pdo->query('SELECT * FROM AZIENDA ORDER BY Ragione_sociale');
        echo json_encode(['dati' => $s->fetchAll()]);
    }
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

/* POST per aggiungere dati */

if ($method === 'POST') {
    $p = trim($body['P_iva'] ?? '');
    if (!$p) { echo json_encode(['errore'=>'P.IVA obbligatoria.']); exit; }
    $c = $pdo->prepare('SELECT P_iva FROM AZIENDA WHERE P_iva=?');
    $c->execute([$p]);
    if ($c->fetch()) { echo json_encode(['errore'=>'P.IVA già presente.']); exit; }
    try {
        $pdo->prepare('INSERT INTO AZIENDA (P_iva,Ragione_sociale,Sede_legale,Sede_operativa,settore_attivita,Email_aziendale,Telefono_ref) VALUES (?,?,?,?,?,?,?)')
            ->execute([$p, $body['Ragione_sociale']??null, $body['Sede_legale']??null,
                       $body['Sede_operativa']??null, $body['settore_attivita']??null,
                       $body['Email_aziendale']??null, $body['Telefono_ref']??null]);
        echo json_encode(['ok'=>true]);
    } catch (PDOException $e) { echo json_encode(['errore'=>$e->getMessage()]); }
    exit;
}


/* PUT per modificare dati */
if ($method === 'PUT') {
    if (!$piva) { echo json_encode(['errore'=>'P.IVA mancante.']); exit; }
    try {
        $pdo->prepare('UPDATE AZIENDA SET Ragione_sociale=?,Sede_legale=?,Sede_operativa=?,settore_attivita=?,Email_aziendale=?,Telefono_ref=? WHERE P_iva=?')
            ->execute([$body['Ragione_sociale']??null, $body['Sede_legale']??null,
                       $body['Sede_operativa']??null, $body['settore_attivita']??null,
                       $body['Email_aziendale']??null, $body['Telefono_ref']??null, $piva]);
        echo json_encode(['ok'=>true]);
    } catch (PDOException $e) { echo json_encode(['errore'=>$e->getMessage()]); }
    exit;
}

/* DELETE */

if ($method === 'DELETE') {
    if (!$piva) { echo json_encode(['errore'=>'P.IVA mancante.']); exit; }
    try {
        $pdo->prepare('DELETE FROM AZIENDA WHERE P_iva=?')->execute([$piva]);
        echo json_encode(['ok'=>true]);
    } catch (PDOException $e) {
        echo json_encode(['errore'=>'Eliminazione bloccata: '.$e->getMessage()]);
    }
    exit;
}

echo json_encode(['errore'=>'Metodo non supportato.']);
