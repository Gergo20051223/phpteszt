<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// PHPMailer behívása a fájl legelején
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// VONALKÓD MOTOR BETÖLTÉSE
require_once '/var/www/portal/vendor/autoload.php';

// Útvonalak a PHPMailer fájlokhoz
require_once 'phpmailer/Exception.php';
require_once 'phpmailer/PHPMailer.php';
require_once 'phpmailer/SMTP.php';

// ==========================================
// 1. MUNKAMENET ÉS KIJELENTKEZÉS
// ==========================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['kilepes'])) {
    unset($_SESSION['admin_belepve']);
    echo "<script>window.location.href='index.php?oldal=admin';</script>";
    exit;
}

// ==========================================
// 2. JELSZÓ ELLENŐRZÉS
// ==========================================
// Beolvassuk a titkos fájlt (ha még nincs beolvasva a configban)
require_once __DIR__ . '/../db_titkos.php'; 

if (isset($_POST['admin_login'])) {
    // Itt a $titkos_jelszo helyett a $admin_jelszo változót használjuk a db_titkos.php-ból
    if ($_POST['jelszo'] === $admin_jelszo) {
        $_SESSION['admin_belepve'] = true;
        echo "<script>window.location.href='index.php?oldal=admin';</script>";
        exit;
    } else {
        $login_hiba = "Hibás jelszó! Próbáld újra.";
    }
}

// ==========================================
// 3. BELÉPTETŐ KÉPERNYŐ
// ==========================================
if (!isset($_SESSION['admin_belepve'])) {
?>
    <div class="container mt-5 mb-5 d-flex justify-content-center align-items-center" style="min-height: 60vh;">
        <div class="card border-0 shadow-lg rounded-4 p-5 bg-white" style="max-width: 450px; width: 100%;">
            <div class="text-center mb-4">
                <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; border: 2px solid var(--babylon-lila);">
                    <i class="bi bi-shield-lock-fill fs-1 text-primary"></i>
                </div>
                <h3 class="fw-bold" style="color: var(--babylon-lila);">Adminisztráció</h3>
                <p class="text-muted small">Kérlek, add meg az adminisztrátori jelszót a folytatáshoz.</p>
            </div>
            
            <?php if(isset($login_hiba)) echo "<div class='alert alert-danger rounded-pill text-center shadow-sm'><i class='bi bi-x-circle-fill me-2'></i>$login_hiba</div>"; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <input type="password" name="jelszo" class="form-control form-control-lg rounded-pill text-center bg-light border-0" placeholder="••••••••" required autofocus>
                </div>
                <button type="submit" name="admin_login" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm">
                    Belépés a vezérlőpultba <i class="bi bi-arrow-right ms-2"></i>
                </button>
            </form>
        </div>
    </div>
<?php
    return;
}

// ==========================================
// 4. ADATBÁZIS KAPCSOLAT ÉS AUTO-FIX
// ==========================================
$db = null;
foreach (get_defined_vars() as $valtozo_nev => $ertek) {
    if ($ertek instanceof mysqli) { $db = $ertek; break; }
}

$db_hiba_uzenet = "";
if ($db) {
    $alter1 = @mysqli_query($db, "ALTER TABLE termekek MODIFY kep TEXT");
    if (!$alter1 && mysqli_errno($db) != 0 && mysqli_errno($db) != 1060) {
        $db_hiba_uzenet = "<div class='alert alert-warning mb-4 shadow-sm rounded-4'><i class='bi bi-exclamation-triangle-fill me-2'></i><b>Figyelem!</b> A szerver nem engedi a háttérben megnövelni a kép-tároló oszlop méretét.</div>";
    }
    
    $check_barcode = @mysqli_query($db, "SHOW COLUMNS FROM termekek LIKE 'barcode'");
    if ($check_barcode && mysqli_num_rows($check_barcode) == 0) {
        @mysqli_query($db, "ALTER TABLE termekek ADD barcode VARCHAR(50) DEFAULT ''");
    }

    $check_status = @mysqli_query($db, "SHOW COLUMNS FROM rendelesek LIKE 'statusz'");
    if ($check_status && mysqli_num_rows($check_status) == 0) {
        @mysqli_query($db, "ALTER TABLE rendelesek ADD statusz VARCHAR(50) DEFAULT 'Feldolgozás alatt'");
    }
    
    $check_szamcim = @mysqli_query($db, "SHOW COLUMNS FROM rendelesek LIKE 'szamlazasi_cim'");
    if ($check_szamcim && mysqli_num_rows($check_szamcim) == 0) {
        @mysqli_query($db, "ALTER TABLE rendelesek ADD szamlazasi_cim VARCHAR(255) DEFAULT ''");
    }
}

$admin_oldal = isset($_GET['admin_aloldal']) ? $_GET['admin_aloldal'] : 'feltoltes';
?>

<!-- SWEETALERT2: SZÉP FELUGRÓ ABLAKOK -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function szepTorles(event, formElement, szoveg) {
    event.preventDefault(); // Megállítja az azonnali törlést
    Swal.fire({
        title: 'Biztosan törlöd?',
        text: szoveg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c', // Szép piros
        cancelButtonColor: '#6c757d', // Szürke
        confirmButtonText: '<i class="bi bi-trash"></i> Igen, törlöm',
        cancelButtonText: 'Mégse',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            formElement.submit(); // Ha rányom az igenre, elküldi a formot
        }
    });
}
</script>

<div class="container-fluid mt-4 mb-5 px-md-5">
    <div class="row g-4">
        
        <div class="col-lg-3 col-xl-2 no-print">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white sticky-top" style="top: 20px;">
                <div class="text-center mb-4 mt-2">
                    <i class="bi bi-person-circle fs-1 text-primary"></i>
                    <h5 class="fw-bold mt-2 mb-0">Üdv, Admin!</h5>
                    <span class="badge bg-success mt-1">Online</span>
                </div>
                
                <div class="nav flex-column nav-pills gap-2">
                    <a href="index.php?oldal=admin&admin_aloldal=feltoltes" class="nav-link <?= $admin_oldal == 'feltoltes' ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-cloud-plus-fill me-2"></i> Új Termék
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=termekek" class="nav-link <?= in_array($admin_oldal, ['termekek', 'szerkeszt']) ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-box-seam-fill me-2"></i> Termékek
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=rendelesek" class="nav-link <?= in_array($admin_oldal, ['rendelesek', 'rendeles_mutat']) ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-cart-check-fill me-2"></i> Rendelések
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=vonalkodok" class="nav-link <?= $admin_oldal == 'vonalkodok' ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-printer-fill me-2"></i> Vonalkódok
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=penztar" class="nav-link <?= $admin_oldal == 'penztar' ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-cpu-fill me-2"></i> Pénztár (Beolvasó)
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=akciok_lista" class="nav-link <?= $admin_oldal == 'akciok_lista' ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-tags-fill me-2"></i> Akciók Listája
                    </a>
                    <a href="index.php?oldal=admin&admin_aloldal=akciok" class="nav-link <?= $admin_oldal == 'akciok' ? 'active bg-primary text-white shadow-sm' : 'text-dark' ?> fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-tag-fill me-2"></i> Új Akció
                    </a>
                    <hr class="my-3 opacity-10">
                    <a href="index.php?oldal=admin&kilepes=1" class="nav-link text-danger fw-bold rounded-pill px-4 py-2">
                        <i class="bi bi-box-arrow-left me-2"></i> Kijelentkezés
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-9 col-xl-10">
            <?= $db_hiba_uzenet ?>
            
        <?php 
        // =========================================================
        // A) ÚJ TERMÉK FELTÖLTÉSE
        // =========================================================
        if ($admin_oldal == 'uj_termek' || $admin_oldal == 'feltoltes'): 
            include 'views/admin_feltoltes.php';
            
        // =========================================================
        // B) TERMÉKEK LISTÁZÁSA
        // =========================================================
        elseif ($admin_oldal == 'termekek'):
                if (isset($_POST['termek_torles'])) {
                    $torol_id = (int)$_POST['torlendo_id'];
                    mysqli_query($db, "DELETE FROM termekek WHERE id = $torol_id");
                    echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=termekek';</script>";
                    exit;
                }
        ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);"><i class="bi bi-box-seam me-2"></i>Termékek Kezelése</h3>
                    <a href="index.php?oldal=admin&admin_aloldal=feltoltes" class="btn btn-sm btn-primary rounded-pill fw-bold">Új Hozzáadása</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kép</th>
                                <th>Név</th>
                                <th>Kategória</th>
                                <th>Ár</th>
                                <th class="text-end">Műveletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if($db) {
                                $res = mysqli_query($db, "SELECT * FROM termekek ORDER BY id DESC");
                                while($row = mysqli_fetch_assoc($res)):
                                    $kepek = explode(',', $row['kep']);
                                    $elso_kep = trim($kepek[0]);
                            ?>
                            <tr>
                                <td><img src="img/<?= $elso_kep ?>" class="rounded-3" style="width: 50px; height: 50px; object-fit: cover;"></td>
                                <td class="fw-bold"><?= $row['nev'] ?></td>
                                <td><span class="badge bg-secondary"><?= $row['kategoria'] ?></span></td>
                                <td class="text-primary fw-bold"><?= number_format($row['ar'],0,',',' ') ?> Ft</td>
                                <td class="text-end">
                                    <a href="index.php?oldal=admin&admin_aloldal=szerkeszt&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill me-1" title="Szerkesztés">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <!-- ITT HASZNÁLJUK A SZÉP TÖRLÉST A TERMÉKEKNÉL IS! -->
                                    <form method="POST" class="d-inline" onsubmit="szepTorles(event, this, 'Véglegesen törlöd ezt a terméket az adatbázisból!');">
                                        <input type="hidden" name="torlendo_id" value="<?= $row['id'] ?>">
                                        <button type="submit" name="termek_torles" class="btn btn-sm btn-outline-danger rounded-pill" title="Törlés">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile;
                            } ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php 
        // =========================================================
        // C) TERMÉK SZERKESZTÉSE
        // =========================================================
        elseif ($admin_oldal == 'szerkeszt'): 
            include 'views/admin_szerkeszt.php';

        // =========================================================
        // D) RENDELÉSEK LISTÁZÁSA
        // =========================================================
        elseif ($admin_oldal == 'rendelesek'): 
            if (file_exists('views/admin_rendelesek.php')) {
                include 'views/admin_rendelesek.php';
            }
        ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-cart-check me-2"></i>Rendelések Áttekintése</h3>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Vásárló Neve</th>
                                <th>Dátum</th>
                                <th>Összeg</th>
                                <th>Státusz</th>
                                <th class="text-end">Részletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if($db) {
                                $res_r = @mysqli_query($db, "SELECT * FROM rendelesek ORDER BY id DESC");
                                if($res_r && mysqli_num_rows($res_r) > 0) {
                                    while($r = mysqli_fetch_assoc($res_r)):
                                        $aktualis_statusz = isset($r['statusz']) && !empty($r['statusz']) ? $r['statusz'] : 'Feldolgozás alatt';
                                        
                                        $badge_class = 'bg-secondary';
                                        $ikon = '';
                                        
                                        if ($aktualis_statusz == 'Új') { $badge_class = 'bg-primary'; $ikon = '<i class="bi bi-star-fill me-1"></i>'; }
                                        if ($aktualis_statusz == 'Feldolgozás alatt') { $badge_class = 'bg-warning text-dark'; $ikon = '<i class="bi bi-box-seam me-1"></i>'; }
                                        if ($aktualis_statusz == 'Kiszállítás alatt') { $badge_class = 'bg-info text-dark'; $ikon = '<i class="bi bi-truck me-1"></i>'; }
                                        if ($aktualis_statusz == 'Teljesítve') { $badge_class = 'bg-success'; $ikon = '<i class="bi bi-check-all me-1"></i>'; }
                                        
                                        if ($aktualis_statusz == 'Fizetve (Stripe)') { 
                                            $badge_class = 'bg-success shadow-sm px-3';
                                            $ikon = '<i class="bi bi-credit-card-fill me-1"></i>'; 
                                        }
                            ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= $r['id'] ?></td>
                                <td class="fw-bold"><?= isset($r['nev']) ? htmlspecialchars($r['nev']) : 'Ismeretlen' ?></td>
                                <td><?= isset($r['datum']) ? $r['datum'] : date('Y.m.d') ?></td>
                                <td class="text-primary fw-bold"><?= isset($r['vegosszeg']) ? number_format($r['vegosszeg'],0,',',' ') : '0' ?> Ft</td>
                                <td><span class="badge <?= $badge_class ?> rounded-pill py-2"><?= $ikon ?> <?= htmlspecialchars($aktualis_statusz) ?></span></td>
                                <td class="text-end">
                                    <a href="index.php?oldal=admin&admin_aloldal=rendeles_mutat&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill fw-bold">Megtekint</a>
                                </td>
                            </tr>
                            <?php 
                                    endwhile;
                                } else {
                                    echo "<tr><td colspan='6' class='text-center py-4 text-muted'>Még nem érkezett egyetlen rendelés sem.</td></tr>";
                                }
                            } 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php 
        // =========================================================
        // E) RENDELÉS MEGTEKINTÉSE & ÁLLAPOT FRISSÍTÉSE
        // =========================================================
        elseif ($admin_oldal == 'rendeles_mutat' && isset($_GET['id'])): 
            include 'views/admin_rendeles_mutat.php';

        // =========================================================
        // F) VONALKÓDOK MEGJELENÍTÉSE ÉS NYOMTATÁSA
        // =========================================================
        elseif ($admin_oldal == 'vonalkodok'): 
            include 'views/admin_vonalkodok.php';
        
        // =========================================================
        // G) PÉNZTÁR MODUL ALOLDAL BEHÍVÁSA
        // =========================================================
        elseif ($admin_oldal == 'penztar'): 
            include 'views/admin_penztar.php';

        // =========================================================
        // AKCIÓK LISTÁZÁSA (KEZELŐ FELÜLET)
        // =========================================================
        elseif ($admin_oldal == 'akciok_lista'): 
            include 'views/admin_akcio_kezelo.php';

        // =========================================================
        // AKCIÓ SZERKESZTÉSE 
        // =========================================================
        elseif ($admin_oldal == 'akcio_szerkeszt' && isset($_GET['id'])): 
            include 'views/admin_akcio_szerkeszt.php';

        // =========================================================
        // H) AKCIÓ LÉTREHOZÁSA (ŰRLAP)
        // =========================================================
        elseif ($admin_oldal == 'akciok'): 
            include 'views/admin_akciok.php';
        
        endif; 
        ?>

        </div>
    </div>
</div>