<?php
    // ==========================================================
    // JELSZAVAS VÉDELEM FEJLESZTÉS ALATT (Mindenkit blokkol)
    // ==========================================================
    $fejlesztoi_felhasznalonev = 'babylon'; // Ezt változtasd meg tetszés szerint
    $fejlesztoi_jelszo = 'teszteles2026';   // Ezt változtasd meg tetszés szerint

    if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
        $_SERVER['PHP_AUTH_USER'] != $fejlesztoi_felhasznalonev || $_SERVER['PHP_AUTH_PW'] != $fejlesztoi_jelszo) {
        header('WWW-Authenticate: Basic realm="Fejlesztes alatt"');
        header('HTTP/1.0 401 Unauthorized');
        // Ez a hibaüzenet jelenik meg, ha a felhasználó a "Mégse" gombra kattint
        echo '<div style="font-family: sans-serif; text-align: center; margin-top: 50px;">';
        echo '<h2>A webshop jelenleg fejlesztés alatt áll.</h2>';
        echo '<p>Kérlek, add meg a hozzáférési adatokat a megtekintéshez.</p>';
        echo '</div>';
        exit; // Itt megáll a futás, a böngésző nem kapja meg a HTML-t!
    }
    // ==========================================================
    // VÉDELEM VÉGE
    // ==========================================================

    // Adatbázis és konfiguráció betöltése
    require_once('config/config.php');

    // Munkamenet indítása (fontos a kosár, a sütik ÉS AZ ADMIN BELÉPÉS miatt)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Babylon Gyermek és Tini ruházat</title>
    
    <script src="js/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --babylon-lila: #712275; 
            --babylon-rozsaszin: #e63380; 
            --babylon-vilagos: #fdf2f8;
        }

        body { 
            background: radial-gradient(at 0% 0%, #f5d0fe 0, transparent 50%), 
                        radial-gradient(at 100% 0%, #fce7f3 0, transparent 50%), 
                        radial-gradient(at 100% 100%, #fdf2f8 0, transparent 50%), 
                        radial-gradient(at 0% 100%, #ffffff 0, transparent 50%);
            background-color: #ffffff;
            background-attachment: fixed !important;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }

        /* Linkek alapértelmezett színeinek kikapcsolása */
        a { text-decoration: none !important; }
        a:not(.btn):not(.nav-link) { color: inherit !important; }

        .navbar { 
            background: rgba(255, 255, 255, 0.8) !important; 
            backdrop-filter: blur(15px); 
            border-radius: 20px; 
            margin-top: 20px; 
            border: 1px solid rgba(113, 34, 117, 0.2); 
            box-shadow: 0 8px 32px rgba(113, 34, 117, 0.1);
        }

        .btn-primary { 
            background-color: var(--babylon-lila) !important; 
            border-color: var(--babylon-lila) !important; 
            color: white !important;
        }
        
        .btn-outline-primary { 
            color: var(--babylon-lila) !important; 
            border-color: var(--babylon-lila) !important; 
            background-color: transparent !important;
        }
        .btn-outline-primary:hover { 
            background-color: var(--babylon-lila) !important; 
            color: white !important; 
        }

        .text-primary { color: var(--babylon-lila) !important; }
        
        main { flex: 1; }
    </style>
</head>
<body>
    <div class="container">
        <?php include_once('elements/menu.php'); ?>
        
        <main class="mt-4 pb-5">
        <?php
            // AZ OLDAL MEGHATÁROZÁSA AZ URL-BŐL
            $oldal = (isset($_GET['oldal']) && !empty($_GET['oldal'])) ? $_GET['oldal'] : 'home';

            // JAVÍTOTT ROUTER: Most már CSAK a views/admin.php-t hajlandó betölteni adminnál!
            if ($oldal === 'admin') {
                $fajl = "views/admin.php";
            } else {
                // Minden más oldal a views mappából
                $fajl = "views/" . $oldal . ".php";
            }

            // FÁJL BEILLESZTÉSE VAGY HIBAÜZENET
            if (file_exists($fajl)) {
                include_once($fajl);
            } else {
                // Ha a fájl nem található, piros hibaüzenet
                echo "<div class='container mt-5 text-center'>
                        <div class='alert alert-danger shadow-sm rounded-4 p-4 d-inline-block' style='max-width: 600px;'>
                            <h3 class='fw-bold'><i class='bi bi-exclamation-triangle me-2'></i>A fájl nem található!</h3>
                            <p class='fs-5 mb-3'>A rendszer itt kereste: <br>
                            <code class='bg-warning px-2 py-1 rounded text-dark d-inline-block mt-2'>" . $fajl . "</code></p>
                        </div>
                      </div>";
            }
        ?>
        </main>
    </div>

    <?php include_once('elements/footer.php'); ?>

    <div id="cookie-banner" class="fixed-bottom p-3 bg-white shadow-lg border-top" style="display: none; z-index: 9999;">
        <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
            <div class="small text-muted">
                <i class="bi bi-info-circle-fill me-2 text-primary"></i>
                Weboldalunk sütiket (cookie) használ a jobb felhasználói élmény és a kosár funkció működése érdekében. 
                <a href="index.php?oldal=suti-tajekoztato" class="text-primary fw-bold">Részletek</a>
            </div>
            <button onclick="acceptCookies()" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">Elfogadom</button>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            if (!localStorage.getItem('cookieAccepted')) {
                const banner = document.getElementById('cookie-banner');
                if(banner) banner.style.display = 'block';
            }
        });

        function acceptCookies() {
            localStorage.setItem('cookieAccepted', 'true');
            const banner = document.getElementById('cookie-banner');
            if(banner) banner.style.display = 'none';
        }
    </script>
</body>
</html>