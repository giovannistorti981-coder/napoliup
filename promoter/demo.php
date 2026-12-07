<?php
// Le vetrine demo servite dentro l'app (stesso percorso /promoter/): così il service worker le tiene anche offline.
header('X-Robots-Tag: noindex, nofollow');
require dirname(__DIR__) . '/vetrina-demo.php';
