<?php
// vedelem.php
$fejlesztoi_felhasznalonev = 'babylon'; 
$fejlesztoi_jelszo = 'teszteles2026';   

if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] != $fejlesztoi_felhasznalonev || $_SERVER['PHP_AUTH_PW'] != $fejlesztoi_jelszo) {
    header('WWW-Authenticate: Basic realm="Fejlesztes alatt"');
    header('HTTP/1.0 401 Unauthorized');
    header('Content-Type: application/json; charset=UTF-8');
    
    // JSON hibaüzenet az API miatt
    echo json_encode(["error" => "Hozzáférés megtagadva! Fejlesztés alatti verzió."]);
    exit; 
}
?>