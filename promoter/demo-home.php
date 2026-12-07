<?php
// Anteprima della home di NapoliUp con banner sponsorizzati di esempio (solo per l'App Promoter, non indicizzata)
header('X-Robots-Tag: noindex, nofollow');
define('DEMO_BAN', true);
require dirname(__DIR__) . '/index.php';
