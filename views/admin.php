<?php
// PHPMailer behívása a fájl legelején
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// VONALKÓD MOTOR BETÖLTÉSE (Abszolút útvonallal a biztos működésért)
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
$titkos_jelszo = "admin123";

if (isset($_POST['admin_login'])) {
    if ($_POST['jelszo'] === $titkos_jelszo) {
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
                <p class="text-muted small">Kérlek, add meg az adminisztrátori jelszót a folytatacshoz.</p>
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
    
    // Auto-fix a barcode oszlopnak, ha még nem létezne a termékek táblában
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
            // A) ÚJ TERMÉK FELTÖLTÉSE (ÚJ, VARIÁCIÓS LOGIKÁVAL)
            // =========================================================
            if ($admin_oldal == 'feltoltes'): 
                $uzenet = "";
                if (isset($_POST['termek_mentes'])) {
                    $nev = mysqli_real_escape_string($db, $_POST['nev']);
                    $ar = (int)$_POST['ar'];
                    $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
                    $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
                    
                    // ÚJ: Színek és méretek bekérése
                    $meretek_nyers = $_POST['meretek'];
                    $szinek_nyers = $_POST['szinek'];
                    
                    $feltoltott_nevek = [];
                    $hibak = []; 
                    
                    // Eredeti Képfeltöltés logika
                    if (!empty($_FILES['kepek']['name'][0])) {
                        foreach ($_FILES['kepek']['name'] as $kulcs => $eredeti_nev) {
                            if ($_FILES['kepek']['error'][$kulcs] == 0) {
                                $kiterjesztes = pathinfo($eredeti_nev, PATHINFO_EXTENSION);
                                $uj_nev = time() . "_" . mt_rand(100,999) . "_" . $kulcs . "." . $kiterjesztes;
                                if (move_uploaded_file($_FILES['kepek']['tmp_name'][$kulcs], "img/" . $uj_nev)) {
                                    $feltoltott_nevek[] = $uj_nev;
                                }
                            } else if ($_FILES['kepek']['error'][$kulcs] == 1) {
                                $hibak[] = "Egy vagy több kép mérete meghaladja a szerver korlátját (Max 2MB)!";
                            }
                        }
                    }

                    $kepek_string = implode(",", $feltoltott_nevek);
                    if (!empty($feltoltott_nevek) || true) {
                        
                        // 1. FŐ TERMÉK MENTÉSE
                        $mentes_sql = "INSERT INTO termekek (nev, ar, kategoria, leiras, kep) VALUES ('$nev', '$ar', '$kategoria', '$leiras', '$kepek_string')";
                        
                        if (mysqli_query($db, $mentes_sql)) {
                            $uj_termek_azonosito = mysqli_insert_id($db);
                            
                            // 2. ÚJ VARIÁCIÓS LOGIKA (Színek, méretek szétbontása és vonalkód generálása)
                            $szin_lista = array_map('trim', explode(',', $szinek_nyers));
                            $meret_lista = array_map('trim', explode(',', $meretek_nyers));
                            $general_darab = 0;
                            
                            // Vonalkód rajzoló előkészítése (Eredeti Picqer library)
                            $vonalkod_rajzolo = new Picqer\Barcode\BarcodeGeneratorPNG();

                            foreach ($szin_lista as $szin) {
                                if (empty($szin)) continue;
                                
                                foreach ($meret_lista as $meret_adat) {
                                    if (empty($meret_adat)) continue;
                                    
                                    $m_bontas = explode(':', $meret_adat);
                                    $aktualis_meret = mysqli_real_escape_string($db, trim($m_bontas[0]));
                                    $aktualis_keszlet = isset($m_bontas[1]) ? (int)trim($m_bontas[1]) : 0;
                                    
                                    // Egyedi vonalkód generálása (10 + id + random)
                                    $random_szam = rand(1000, 9999);
                                    $barcode = "10" . str_pad($uj_termek_azonosito, 3, "0", STR_PAD_LEFT) . $random_szam;
                                    
                                    // Fizikai vonalkód kép mentése a szerverre (a vonalkód fülhöz)!
                                    try {
                                        $vonalkod_kep_adat = $vonalkod_rajzolo->getBarcode($barcode, $vonalkod_rajzolo::TYPE_CODE_128);
                                        $vonalkod_mentes_helye = '/var/www/portal/barcodes/' . $barcode . '.png';
                                        @file_put_contents($vonalkod_mentes_helye, $vonalkod_kep_adat);
                                    } catch (Exception $e) {
                                        $hibak[] = "Nem sikerült a vonalkód képet elmenteni.";
                                    }

                                    // Beszúrás az ÚJ variációk táblába
                                    $sql_var = "INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) 
                                                VALUES ($uj_termek_azonosito, '$szin', '$aktualis_meret', $aktualis_keszlet, '$barcode')";
                                    
                                    if (mysqli_query($db, $sql_var)) {
                                        $general_darab++;
                                    } else {
                                        $hibak[] = "Adatbázis hiba a vonalkódnál: " . mysqli_error($db);
                                    }
                                }
                            }

                            $uzenet = "<div class='alert alert-success rounded-pill shadow-sm'><i class='bi bi-check-circle-fill me-2'></i>Sikeres feltöltés! Képek száma: " . count($feltoltott_nevek) . " db. <br><b>$general_darab db egyedi vonalkód sikeresen létrehozva a variációkhoz!</b></div>";
                            if (!empty($hibak)) {
                                $uzenet .= "<div class='alert alert-warning mt-2 rounded-pill'><i class='bi bi-exclamation-triangle me-2'></i>" . implode("<br>", array_unique($hibak)) . "</div>";
                            }
                        } else {
                            $uzenet = "<div class='alert alert-danger rounded-pill'>Hiba történt az adatbázisban mentéskor: " . mysqli_error($db) . "</div>";
                        }
                    } else {
                        $uzenet = "<div class='alert alert-warning rounded-pill'>Válassz legalább egy megfelelő méretű képet!</div>";
                    }
                }
            ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-cloud-arrow-up me-2"></i>Új Termék Feltöltése</h3>
                    
                    <?= $uzenet ?>

                    <form id="uploadForm" method="POST" enctype="multipart/form-data">
                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold text-muted">TERMÉK NEVE</label>
                                <input type="text" name="nev" class="form-control rounded-pill bg-light border-0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">ÁR (FT)</label>
                                <input type="number" name="ar" class="form-control rounded-pill bg-light border-0" required>
                            </div>
                        </div>

                        <div class="mb-4 p-4 rounded-4" style="background-color: #fdf2f8; border: 2px dashed #e63380;">
                            <label class="form-label fw-bold mb-3 text-dark">
                                <i class="bi bi-images me-2"></i>KÉPEK (Kattints a + gombra)
                            </label>
                            <div class="d-flex flex-wrap gap-3" id="previewGrid">
                                <label for="filePicker" class="rounded-4 d-flex align-items-center justify-content-center bg-white" style="width: 100px; height: 100px; border: 2px dashed var(--babylon-rozsaszin); cursor: pointer; color: var(--babylon-rozsaszin);">
                                    <i class="bi bi-plus-lg fs-2"></i>
                                </label>
                            </div>
                            <input type="file" id="filePicker" class="d-none" accept="image/*" multiple>
                            <div id="inputContainer"></div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">KATEGÓRIA</label>
                                <select name="kategoria" class="form-select rounded-pill bg-light border-0">
                                    <option value="Bébi">Bébi</option>
                                    <option value="Lány">Lány</option>
                                    <option value="Fiú">Fiú</option>
                                    <option value="Tini">Tini</option>
                                    <option value="Kiegészítő">Kiegészítő</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">MÉRETEK (Pl. 104:5, 110:2)</label>
                                <input type="text" name="meretek" class="form-control rounded-pill bg-light border-0" placeholder="Pl: 104:5, 110:2" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">SZÍNEK (Vesszővel!)</label>
                                <input type="text" name="szinek" class="form-control rounded-pill bg-light border-0" placeholder="Pl: Kék, Piros" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">LEÍRÁS</label>
                            <textarea name="leiras" class="form-control rounded-4 bg-light border-0" rows="3"></textarea>
                        </div>

                        <button type="submit" name="termek_mentes" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm">FELTÖLTÉS ÉS VONALKÓDOK GENERÁLÁSA</button>
                    </form>
                </div>

                <script>
                    const picker = document.getElementById('filePicker');
                    const grid = document.getElementById('previewGrid');
                    const container = document.getElementById('inputContainer');
                    const btn = grid.querySelector('label');
                    if (picker) {
                        picker.addEventListener('change', function() {
                            if (this.files && this.files.length > 0) {
                                Array.from(this.files).forEach((file) => {
                                    const dt = new DataTransfer(); dt.items.add(file);
                                    const inp = document.createElement('input');
                                    inp.type = 'file'; inp.name = 'kepek[]'; inp.style.display = 'none'; inp.files = dt.files;
                                    container.appendChild(inp);

                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        const div = document.createElement('div');
                                        div.className = 'rounded-4 overflow-hidden border shadow-sm';
                                        div.style.width = '100px'; div.style.height = '100px';
                                        div.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                                        grid.insertBefore(div, btn);
                                    }
                                    reader.readAsDataURL(file);
                                });
                                this.value = ''; 
                            }
                        });
                    }
                </script>

            <?php 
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
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Biztosan törölni szeretnéd ezt a terméket?');">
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
            elseif ($admin_oldal == 'szerkeszt' && isset($_GET['id'])): 
                $szerkeszt_id = (int)$_GET['id'];
                $uzenet = "";
                
                if (isset($_POST['termek_frissites'])) {
                    $nev = mysqli_real_escape_string($db, $_POST['nev']);
                    $ar = (int)$_POST['ar'];
                    $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
                    $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
                    $meretek = mysqli_real_escape_string($db, $_POST['meretek']);
                    $szinek = mysqli_real_escape_string($db, $_POST['szinek']);
                    $uj_kepek_string = "";
                    $feltoltott_nevek = [];
                    $hibak = [];

                    if (!empty($_FILES['kepek']['name'][0])) {
                        foreach ($_FILES['kepek']['name'] as $kulcs => $eredeti_nev) {
                            if ($_FILES['kepek']['error'][$kulcs] == 0) {
                                $kiterjesztes = pathinfo($eredeti_nev, PATHINFO_EXTENSION);
                                $uj_nev = time() . "_" . mt_rand(100,999) . "_" . $kulcs . "." . $kiterjesztes;
                                if (move_uploaded_file($_FILES['kepek']['tmp_name'][$kulcs], "img/" . $uj_nev)) {
                                    $feltoltott_nevek[] = $uj_nev;
                                }
                            } else if ($_FILES['kepek']['error'][$kulcs] == 1) {
                                $hibak[] = "Egy kép túl nagy (Max 2MB)!";
                            }
                        }
                        if (!empty($feltoltott_nevek)) {
                            $uj_kepek_string = implode(",", $feltoltott_nevek);
                        }
                    }

                    if ($uj_kepek_string != "") {
                        mysqli_query($db, "UPDATE termekek SET nev='$nev', ar='$ar', kategoria='$kategoria', leiras='$leiras', meretek='$meretek', szin='$szinek', kep='$uj_kepek_string' WHERE id=$szerkeszt_id");
                    } else {
                        mysqli_query($db, "UPDATE termekek SET nev='$nev', ar='$ar', kategoria='$kategoria', leiras='$leiras', meretek='$meretek', szin='$szinek' WHERE id=$szerkeszt_id");
                    }
                    
                    if (empty($hibak)) {
                        echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=termekek';</script>";
                        exit;
                    } else {
                        $uzenet = "<div class='alert alert-warning mb-4 rounded-pill'><i class='bi bi-exclamation-triangle me-2'></i>Sikeres mentés, de: " . implode(", ", array_unique($hibak)) . "</div>";
                    }
                }

                $res = mysqli_query($db, "SELECT * FROM termekek WHERE id=$szerkeszt_id");
                $termek = mysqli_fetch_assoc($res);
            ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);"><i class="bi bi-pencil-square me-2"></i>Termék Módosítása</h3>
                        <a href="index.php?oldal=admin&admin_aloldal=termekek" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold">Vissza a listához</a>
                    </div>
                    
                    <?= $uzenet ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold text-muted">TERMÉK NEVE</label>
                                <input type="text" name="nev" value="<?= htmlspecialchars($termek['nev']) ?>" class="form-control rounded-pill bg-light border-0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">ÁR (FT)</label>
                                <input type="number" name="ar" value="<?= $termek['ar'] ?>" class="form-control rounded-pill bg-light border-0" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">KATEGÓRIA</label>
                                <select name="kategoria" class="form-select rounded-pill bg-light border-0">
                                    <option value="Bébi" <?= $termek['kategoria']=='Bébi'?'selected':'' ?>>Bébi</option>
                                    <option value="Lány" <?= $termek['kategoria']=='Lány'?'selected':'' ?>>Lány</option>
                                    <option value="Fiú" <?= $termek['kategoria']=='Fiú'?'selected':'' ?>>Fiú</option>
                                    <option value="Tini" <?= $termek['kategoria']=='Tini'?'selected':'' ?>>Tini</option>
                                    <option value="Kiegészítő" <?= $termek['kategoria']=='Kiegészítő'?'selected':'' ?>>Kiegészítő</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">MÉRETEK ÉS KÉSZLET</label>
                                <input type="text" name="meretek" value="<?= htmlspecialchars($termek['meretek']) ?>" class="form-control rounded-pill bg-light border-0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">SZÍNEK</label>
                                <input type="text" name="szinek" value="<?= htmlspecialchars($termek['szin']) ?>" class="form-control rounded-pill bg-light border-0">
                            </div>
                        </div>

                        <div class="mb-4 p-4 rounded-4" style="background-color: #fdf2f8; border: 2px dashed #e63380;">
                            <label class="form-label fw-bold mb-2 text-dark">
                                <i class="bi bi-images me-2"></i>ÚJ KÉPEK FELTÖLTÉSE (Opcionális)
                            </label>
                            <p class="small text-muted mb-3">Ha üresen hagyod, a termék megtartja a jelenlegi képeit. Ha új képeket adsz hozzá a + gombbal, azok <b>felülírják a régieket!</b></p>
                            
                            <div class="d-flex flex-wrap gap-3" id="editPreviewGrid">
                                <label for="editFilePicker" class="rounded-4 d-flex align-items-center justify-content-center bg-white" style="width: 100px; height: 100px; border: 2px dashed var(--babylon-rozsaszin); cursor: pointer; color: var(--babylon-rozsaszin);">
                                    <i class="bi bi-plus-lg fs-2"></i>
                                </label>
                            </div>
                            <input type="file" id="editFilePicker" class="d-none" accept="image/*" multiple>
                            <div id="editInputContainer"></div>
                            
                            <div class="mt-3 pt-3 border-top border-pink">
                                <span class="small fw-bold text-muted">Jelenlegi képek az oldalon:</span><br>
                                <?php 
                                $jelenlegi_kepek = explode(',', $termek['kep']);
                                foreach($jelenlegi_kepek as $jkep): 
                                    $jkep = trim($jkep);
                                    if($jkep != ""):
                                ?>
                                    <img src="img/<?= htmlspecialchars($jkep) ?>" class="rounded-3 me-2 mt-2 border shadow-sm" style="width: 60px; height: 60px; object-fit: cover;">
                                <?php endif; endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">LEÍRÁS</label>
                            <textarea name="leiras" class="form-control rounded-4 bg-light border-0" rows="4"><?= htmlspecialchars($termek['leiras']) ?></textarea>
                        </div>

                        <button type="submit" name="termek_frissites" class="btn btn-success btn-lg w-100 rounded-pill fw-bold shadow-sm">MÓDOSÍTÁSOK MENTÉSE</button>
                    </form>
                </div>
                <script>
                    const editPicker = document.getElementById('editFilePicker');
                    const editGrid = document.getElementById('editPreviewGrid');
                    const editContainer = document.getElementById('editInputContainer');
                    const editBtn = editGrid.querySelector('label');
                    if (editPicker) {
                        editPicker.addEventListener('change', function() {
                            if (this.files && this.files.length > 0) {
                                Array.from(this.files).forEach((file) => {
                                    const dt = new DataTransfer(); dt.items.add(file);
                                    const inp = document.createElement('input');
                                    inp.type = 'file'; inp.name = 'kepek[]'; inp.style.display = 'none'; inp.files = dt.files;
                                    editContainer.appendChild(inp);

                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        const div = document.createElement('div');
                                        div.className = 'rounded-4 overflow-hidden border shadow-sm';
                                        div.style.width = '100px'; div.style.height = '100px';
                                        div.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                                        editGrid.insertBefore(div, editBtn);
                                    }
                                    reader.readAsDataURL(file);
                                });
                                this.value = ''; 
                            }
                        });
                    }
                </script>

            <?php 
            // =========================================================
            // D) RENDELÉSEK LISTÁZÁSA
            // =========================================================
            elseif ($admin_oldal == 'rendelesek'): 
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
            // E) RENDELÉS MEGTEKINTÉSE & ÁLLAPOT FRISSÍTÉSE (E-MAIL KÜLDÉSSEL)
            // =========================================================
            elseif ($admin_oldal == 'rendeles_mutat' && isset($_GET['id'])): 
                $r_id = (int)$_GET['id'];
                if (isset($_POST['statusz_frissites'])) {
                    $uj_statusz = mysqli_real_escape_string($db, $_POST['uj_statusz']);
                    $r_info_query = @mysqli_query($db, "SELECT nev, email FROM rendelesek WHERE id=$r_id");
                    $r_info = @mysqli_fetch_assoc($r_info_query);
                    
                    @mysqli_query($db, "UPDATE rendelesek SET statusz='$uj_statusz' WHERE id=$r_id");
                    if ($r_info && !empty($r_info['email'])) {
                        $vasarlo_neve = $r_info['nev'];
                        $vasarlo_email = $r_info['email'];

                        $mail_body = "
                        <div style='font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: auto;'>
                            <h2 style='color: #8e44ad; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;'>Frissítés a rendeléseddel kapcsolatban</h2>
                            <p>Szia <b>$vasarlo_neve</b>,</p>
                            <p>Tájékoztatunk, hogy a(z) <b>#$r_id</b> azonosítójú rendelésed állapota megváltozott.</p>
                            <div style='background: #fdf2f8; padding: 15px; border-radius: 8px; border-left: 4px solid #e63380; margin: 20px 0;'>
                                <p style='margin: 0; font-size: 16px;'><b>Új állapot:</b> $uj_statusz</p>
                            </div>
                            <p>Ha bármi kérdésed van, keress minket bizalommal!</p>
                            <br>
                            <p style='font-size: 12px; color: #888;'>Üdvözlettel,<br>A Babylon Shop Csapata</p>
                        </div>";
                        $mail = new PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host       = 'smtp.gmail.com';
                            $mail->SMTPAuth   = true;
                            $mail->Username   = 'babylongyermekestini@gmail.com';
                            $mail->Password   = 'xgbyweereknshbdy'; 
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port       = 587;
                            $mail->CharSet    = 'UTF-8';

                            $mail->setFrom('babylongyermekestini@gmail.com', 'Babylon Shop');
                            $mail->addAddress($vasarlo_email, $vasarlo_neve);
                            $mail->isHTML(true);
                            $mail->Subject = 'Rendelés státusza frissült (#' . $r_id . ') - Babylon Shop';
                            $mail->Body    = $mail_body;
                            $mail->send();
                        } catch (Exception $e) {
                            error_log("E-mail hiba admin státuszváltásnál: {$mail->ErrorInfo}");
                        }
                    }

                    echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=rendeles_mutat&id=$r_id';</script>";
                    exit;
                }

                $r_query = @mysqli_query($db, "SELECT * FROM rendelesek WHERE id=$r_id");
                $rendeles = @mysqli_fetch_assoc($r_query);
            ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);"><i class="bi bi-receipt me-2"></i>Rendelés #<?= $r_id ?></h3>
                        <a href="index.php?oldal=admin&admin_aloldal=rendelesek" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold">Vissza a listához</a>
                    </div>

                    <?php if($rendeles): 
                        $fizetesi_mod = isset($rendeles['fizetesi_mod']) ? $rendeles['fizetesi_mod'] : (isset($rendeles['fizetes']) ? $rendeles['fizetes'] : 'Utánvét');
                        $rendeles_statusza = isset($rendeles['statusz']) && !empty($rendeles['statusz']) ? $rendeles['statusz'] : 'Feldolgozás alatt';
                    ?>
                        
                        <?php if ($rendeles_statusza == 'Fizetve (Stripe)'): ?>
                        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center p-4">
                            <div class="bg-white text-success rounded-circle d-flex justify-content-center align-items-center me-3 shadow-sm flex-shrink-0" style="width: 50px; height: 50px;">
                                <i class="bi bi-check-lg fs-2"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1">Sikeres online fizetés!</h5>
                                <p class="mb-0 text-dark">A vásárló sikeresen kifizette a rendelést a Stripe rendszerén keresztül. A pénz megérkezett, a csomag küldhető!</p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-4 h-100">
                                    <h6 class="fw-bold text-muted mb-3"><i class="bi bi-person me-2"></i>VÁSÁRLÓ ADATAI</h6>
                                    <p class="mb-1"><strong>Név:</strong> <?= isset($rendeles['nev']) ? htmlspecialchars($rendeles['nev']) : 'N/A' ?></p>
                                    <p class="mb-1"><strong>Email:</strong> <?= isset($rendeles['email']) ? htmlspecialchars($rendeles['email']) : 'N/A' ?></p>
                                    <p class="mb-1"><strong>Telefon:</strong> <?= isset($rendeles['telefon']) ? htmlspecialchars($rendeles['telefon']) : 'N/A' ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-4 h-100 border border-info border-opacity-25">
                                    <h6 class="fw-bold text-muted mb-3"><i class="bi bi-truck me-2"></i>SZÁLLÍTÁS ÉS SZÁMLÁZÁS</h6>
                                    <p class="mb-1"><strong>Szállítási cím:</strong><br>
                                        <?= isset($rendeles['szallitasi_cim']) ? htmlspecialchars($rendeles['szallitasi_cim']) : 'N/A' ?>
                                    </p>
                                    <p class="mb-3"><strong>Számlázási cím:</strong><br>
                                        <?php if (!empty($rendeles['szamlazasi_cim'])): ?>
                                            <span class="text-primary fw-bold"><?= htmlspecialchars($rendeles['szamlazasi_cim']) ?></span>
                                        <?php else: ?>
                                            <em class="text-muted small">Megegyezik a szállítási címmel</em>
                                        <?php endif; ?>
                                    </p>
                                    <hr class="my-2 opacity-25">
                                    <p class="mb-1 small"><strong>Dátum:</strong> <?= isset($rendeles['datum']) ? $rendeles['datum'] : 'N/A' ?></p>
                                    <p class="mb-0 small"><strong>Fizetési mód:</strong> <span class="badge bg-secondary"><?= htmlspecialchars($fizetesi_mod) ?></span></p>
                                </div>
                            </div>
                            
                            <div class="col-12 mt-2">
                                <div class="p-3 bg-white border border-2 border-warning rounded-4 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                    <div>
                                        <h6 class="fw-bold text-muted mb-1"><i class="bi bi-arrow-repeat me-2"></i>RENDELÉS ÁLLAPOTA</h6>
                                        <small class="text-muted">Itt frissítheted a vásárló rendelésének státuszát. <b>(Automatikusan e-mailt küld!)</b></small>
                                    </div>
                                    <form method="POST" class="d-flex gap-2">
                                        <select name="uj_statusz" class="form-select rounded-pill fw-bold bg-light" style="min-width: 200px;">
                                            <option value="Új" <?= $rendeles_statusza == 'Új' ? 'selected' : '' ?>>Új (Feldolgozásra vár)</option>
                                            <option value="Fizetve (Stripe)" <?= $rendeles_statusza == 'Fizetve (Stripe)' ? 'selected' : '' ?>>Fizetve (Kártyával)</option>
                                            <option value="Feldolgozás alatt" <?= $rendeles_statusza == 'Feldolgozás alatt' ? 'selected' : '' ?>>Feldolgozás alatt (Csomagolás)</option>
                                            <option value="Kiszállítás alatt" <?= $rendeles_statusza == 'Kiszállítás alatt' ? 'selected' : '' ?>>Kiszállítás alatt (Futárnál)</option>
                                            <option value="Teljesítve" <?= $rendeles_statusza == 'Teljesítve' ? 'selected' : '' ?>>Teljesítve (Átvette)</option>
                                            <option value="Törölve" <?= $rendeles_statusza == 'Törölve' ? 'selected' : '' ?>>Törölve / Visszamondva</option>
                                        </select>
                                        <button type="submit" name="statusz_frissites" class="btn btn-warning rounded-pill fw-bold px-4">Mentés</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4 p-3 bg-light rounded-4">
                            <h6 class="fw-bold text-muted mb-3"><i class="bi bi-bag-check me-2"></i>RENDELT TERMÉKEK</h6>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle bg-white rounded-3 overflow-hidden">
                                    <thead class="table-secondary">
                                        <tr>
                                            <th>Termék neve</th>
                                            <th>Méret</th>
                                            <th>Szín</th>
                                            <th>Ár / db</th>
                                            <th>Darab</th>
                                            <th>Összesen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $tetelek_json = null;
                                        if (!empty($rendeles['termekek'])) $tetelek_json = $rendeles['termekek'];
                                        elseif (!empty($rendeles['rendelt_termekek'])) $tetelek_json = $rendeles['rendelt_termekek'];
                                        elseif (!empty($rendeles['kosar'])) $tetelek_json = $rendeles['kosar'];

                                        $valodi_termekek = [];
                                        $dijak = [];
                                        if ($tetelek_json) {
                                            $tetelek = json_decode($tetelek_json, true);
                                            if (is_array($tetelek) && count($tetelek) > 0) {
                                                foreach ($tetelek as $t) {
                                                    if (isset($t['id']) && $t['id'] === '-') {
                                                        $dijak[] = $t;
                                                    } else {
                                                        $valodi_termekek[] = $t;
                                                    }
                                                }

                                                foreach ($valodi_termekek as $t) {
                                                    $t_nev = isset($t['nev']) ? htmlspecialchars($t['nev']) : 'Ismeretlen termék';
                                                    $t_meret = isset($t['meret']) ? htmlspecialchars($t['meret']) : '-';
                                                    $t_szin = isset($t['szin']) ? htmlspecialchars($t['szin']) : '-';
                                                    $t_ar = isset($t['ar']) ? (int)$t['ar'] : 0;
                                                    $t_db = isset($t['db']) ? (int)$t['db'] : 1;
                                                    $t_osszesen = $t_ar * $t_db;
                                                    if (isset($t['id'])) {
                                                        $link = "index.php?oldal=termek_adatlap&id=" . (int)$t['id'];
                                                        $nev_megjelenites = "<a href='{$link}' target='_blank' class='text-decoration-none fw-bold' style='color: var(--babylon-lila);'>{$t_nev} <i class='bi bi-box-arrow-up-right ms-1 small'></i></a>";
                                                    } else {
                                                        $nev_megjelenites = "<span class='fw-bold'>{$t_nev}</span>";
                                                    }
                                                    
                                                    echo "<tr>
                                                        <td class='ps-3'>{$nev_megjelenites}</td>
                                                        <td><span class='badge bg-secondary'>{$t_meret}</span></td>
                                                        <td>{$t_szin}</td>
                                                        <td>" . number_format($t_ar, 0, ',', ' ') . " Ft</td>
                                                        <td class='fw-bold'>{$t_db} db</td>
                                                        <td class='text-primary fw-bold'>" . number_format($t_osszesen, 0, ',', ' ') . " Ft</td>
                                                    </tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='6' class='text-muted text-center py-3'>A termékek formátuma nem megfelelő vagy a kosár üres volt.</td></tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='6' class='text-muted text-center py-3'><i class='bi bi-info-circle me-1'></i> Nincs részletes terméklista elmentve ehhez a rendeléshez.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                    <tfoot class="table-light border-top border-2">
                                        <?php if (!empty($dijak)): ?>
                                            <?php foreach ($dijak as $dij): ?>
                                            <tr>
                                                <td colspan="5" class="text-end text-muted small pt-3"><?= htmlspecialchars($dij['nev']) ?>:</td>
                                                <td class="fw-bold pt-3"><?= number_format($dij['ar'], 0, ',', ' ') ?> Ft</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <tr>
                                            <td colspan="5" class="text-end h5 fw-bold mb-0 py-3" style="color: var(--babylon-lila);">Végösszeg:</td>
                                            <td class="h5 fw-bold mb-0 py-3" style="color: var(--babylon-rozsaszin);"><?= isset($rendeles['vegosszeg']) ? number_format($rendeles['vegosszeg'],0,',',' ') : '0' ?> Ft</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="alert alert-danger">Nem található ilyen rendelés az adatbázisban!</div>
                    <?php endif; ?>
                </div>

            <?php 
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
            endif; 
            ?>

        </div>
    </div>
</div>