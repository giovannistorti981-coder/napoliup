<?php
// Conteggio anonimo dei contatti dalle schede (chiamate, WhatsApp, sito, mappa, social)
require_once __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = preg_replace('/[^a-z0-9-]/', '', $_POST['id'] ?? '');
  $t = $_POST['t'] ?? '';
  if ($id && trova(cargar(), $id) !== null) conta($id, $t);
}
http_response_code(204);
