<?php
session_start();
if (!isset($_SESSION['utente_id'])) { header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<title>Aziende — FSL</title>
<style>
  body  { font-family: sans-serif; max-width: 1100px; margin: 0 auto; padding: 1rem; }
  nav   { display: flex; justify-content: space-between; align-items: center;
          border-bottom: 1px solid #ccc; padding-bottom: .6rem; margin-bottom: 1.2rem; }
  table { width: 100%; border-collapse: collapse; margin-top: .8rem; }
  th, td{ border: 1px solid #ccc; padding: .4rem .6rem; font-size: .88rem; text-align: left; }
  th    { background: #f0f0f0; }
  input, select { padding: .35rem; font-size: .9rem; }
  button { padding: .35rem .8rem; cursor: pointer; font-size: .88rem; }
  .toolbar { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: .6rem; align-items: center; }
  .msg-ok  { color: green; margin: .4rem 0; }
  .msg-err { color: red;   margin: .4rem 0; }
  #formBox { border: 1px solid #ccc; padding: 1rem; margin-bottom: 1rem; max-width: 520px; }
  #formBox h3 { margin-top: 0; }
  #formBox label { display: block; font-size: .85rem; margin-bottom: .15rem; margin-top: .5rem; }
  #formBox input { width: 100%; box-sizing: border-box; }
  #formBox .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
  #formBox .btns { margin-top: .8rem; display: flex; gap: .5rem; }
</style>
</head>
<body>

<nav>
  <strong>FSL — Gestione Aziende</strong>
  <span>
    <?= htmlspecialchars($_SESSION['nome']) ?>
    &nbsp;|&nbsp;
    <a href="logout.php">Esci</a>
  </span>
</nav>

<div id="msg"></div>

<!-- Form inserimento / modifica -->
<div id="formBox" style="display:none">
  <h3 id="formTitle">Nuova Azienda</h3>
  <input type="hidden" id="editPiva">
  <div class="row2">
    <div>
      <label>P.IVA *</label>
      <input type="text" id="f_piva" maxlength="20">
    </div>
    <div>
      <label>Settore</label>
      <input type="text" id="f_settore" maxlength="100">
    </div>
  </div>
  <label>Ragione Sociale</label>
  <input type="text" id="f_ragione" maxlength="150">
  <label>Sede Legale</label>
  <input type="text" id="f_sede_l" maxlength="200">
  <label>Sede Operativa</label>
  <input type="text" id="f_sede_o" maxlength="200">
  <label>Email Aziendale</label>
  <input type="email" id="f_email" maxlength="120">
  <label>Telefono Referente</label>
  <input type="text" id="f_tel" maxlength="30">
  <div class="btns">
    <button onclick="salva()">Salva</button>
    <button onclick="chiudiForm()">Annulla</button>
  </div>
</div>

<!-- Toolbar ricerca -->
<div class="toolbar">
  <button onclick="apriForm()">+ Nuova Azienda</button>
  <input type="text" id="cerca" placeholder="Cerca…" oninput="filtra()">
  <select id="filtraSettore" onchange="filtra()">
    <option value="">Tutti i settori</option>
  </select>
</div>

<table>
  <thead>
    <tr>
      <th>P.IVA</th><th>Ragione Sociale</th><th>Sede Legale</th>
      <th>Sede Operativa</th><th>Settore</th><th>Email</th><th>Telefono</th><th></th>
    </tr>
  </thead>
  <tbody id="tbody"></tbody>
</table>

<script>
let dati = [];

async function carica() {
  const r = await fetch('api/aziende.php');
  const j = await r.json();
  if (j.errore) { mostraMsg(j.errore, true); return; }
  dati = j.dati;
  popolaSettori();
  filtra();
}

function popolaSettori() {
  const sel = document.getElementById('filtraSettore');
  const set = [...new Set(dati.map(a => a.settore_attivita).filter(Boolean))].sort();
  set.forEach(s => {
    if (![...sel.options].find(o => o.value === s)) {
      sel.add(new Option(s, s));
    }
  });
}

function filtra() {
  const q = document.getElementById('cerca').value.toLowerCase();
  const s = document.getElementById('filtraSettore').value;
  const res = dati.filter(a =>
    (!q || [a.P_iva,a.Ragione_sociale,a.Sede_legale,a.Sede_operativa,a.Email_aziendale]
            .some(v => (v||'').toLowerCase().includes(q))) &&
    (!s || a.settore_attivita === s)
  );
  renderTabella(res);
}

function renderTabella(lista) {
  document.getElementById('tbody').innerHTML = lista.length === 0
    ? '<tr><td colspan="8">Nessun risultato.</td></tr>'
    : lista.map(a => `<tr>
        <td>${e(a.P_iva)}</td>
        <td>${e(a.Ragione_sociale)}</td>
        <td>${e(a.Sede_legale)}</td>
        <td>${e(a.Sede_operativa)}</td>
        <td>${e(a.settore_attivita)}</td>
        <td>${e(a.Email_aziendale)}</td>
        <td>${e(a.Telefono_ref)}</td>
        <td>
          <button onclick='modifica(${JSON.stringify(a)})'>Modifica</button>
          <button onclick="elimina('${e(a.P_iva)}')">Elimina</button>
        </td>
      </tr>`).join('');
}

// ── Form ──
function apriForm(a = null) {
  document.getElementById('formTitle').textContent = a ? 'Modifica Azienda' : 'Nuova Azienda';
  document.getElementById('editPiva').value  = a?.P_iva || '';
  document.getElementById('f_piva').value    = a?.P_iva || '';
  document.getElementById('f_piva').readOnly = !!a;
  document.getElementById('f_ragione').value = a?.Ragione_sociale || '';
  document.getElementById('f_sede_l').value  = a?.Sede_legale || '';
  document.getElementById('f_sede_o').value  = a?.Sede_operativa || '';
  document.getElementById('f_settore').value = a?.settore_attivita || '';
  document.getElementById('f_email').value   = a?.Email_aziendale || '';
  document.getElementById('f_tel').value     = a?.Telefono_ref || '';
  document.getElementById('formBox').style.display = 'block';
  document.getElementById('msg').innerHTML = '';
}
function modifica(a) { apriForm(a); }
function chiudiForm() { document.getElementById('formBox').style.display = 'none'; }

async function salva() {
  const editPiva = document.getElementById('editPiva').value;
  const body = {
    P_iva:            document.getElementById('f_piva').value.trim(),
    Ragione_sociale:  document.getElementById('f_ragione').value.trim(),
    Sede_legale:      document.getElementById('f_sede_l').value.trim(),
    Sede_operativa:   document.getElementById('f_sede_o').value.trim(),
    settore_attivita: document.getElementById('f_settore').value.trim(),
    Email_aziendale:  document.getElementById('f_email').value.trim(),
    Telefono_ref:     document.getElementById('f_tel').value.trim(),
  };
  if (!body.P_iva) { mostraMsg('P.IVA obbligatoria.', true); return; }
  const url    = editPiva ? `api/aziende.php?piva=${encodeURIComponent(editPiva)}` : 'api/aziende.php';
  const method = editPiva ? 'PUT' : 'POST';
  const r = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
  const j = await r.json();
  if (j.errore) { mostraMsg(j.errore, true); return; }
  mostraMsg(editPiva ? 'Azienda aggiornata.' : 'Azienda inserita.');
  chiudiForm();
  carica();
}

async function elimina(piva) {
  if (!confirm(`Eliminare ${piva}?`)) return;
  const r = await fetch(`api/aziende.php?piva=${encodeURIComponent(piva)}`, { method: 'DELETE' });
  const j = await r.json();
  if (j.errore) { mostraMsg(j.errore, true); return; }
  mostraMsg('Azienda eliminata.');
  carica();
}

function mostraMsg(testo, err = false) {
  const el = document.getElementById('msg');
  el.className = err ? 'msg-err' : 'msg-ok';
  el.textContent = testo;
}

function e(v) {
  return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

carica();
</script>
</body>
</html>
