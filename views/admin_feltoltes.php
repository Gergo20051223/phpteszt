<?php
// --- MENTÉS LOGIKA ---
$uzenet = "";

if (isset($_POST['termek_mentes'])) {
    // Adatbázis kapcsolat megkeresése (ha az index.php-ból jön)
    $db = null;
    foreach (get_defined_vars() as $nev => $ertek) {
        if ($ertek instanceof mysqli) { $db = $ertek; break; }
    }
    if (!$db && isset($db_kapcsolat)) { $db = $db_kapcsolat; }

    if ($db) {
        $nev = mysqli_real_escape_string($db, $_POST['nev']);
        $ar = (int)$_POST['ar'];
        $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
        $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
        $meretek = mysqli_real_escape_string($db, $_POST['meretek']);
        $szinek = mysqli_real_escape_string($db, $_POST['szinek']);

        $feltoltott_nevek = [];
        $engedelyezett_mime_tipusok = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $hiba_tortent_kepekkel = false;
        
        // Több kép feldolgozása a beküldött tömbből - BIZTONSÁGOSAN
        if (!empty($_FILES['kepek']['name'][0])) {
            foreach ($_FILES['kepek']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['kepek']['error'][$key] == UPLOAD_ERR_OK) {
                    
                    // 1. Röntgen ellenőrzés (MIME típus)
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_tipus = finfo_file($finfo, $tmp_name);
                    finfo_close($finfo);

                    if (in_array($mime_tipus, $engedelyezett_mime_tipusok)) {
                        
                        // 2. Kép-teszt (Fizikai méret ellenőrzés - szűri a trükkös PHP fájlokat)
                        if (getimagesize($tmp_name) !== false) {
                            
                            // 3. Biztonságos átnevezés (Új, véletlenszerű név generálása kiterjesztéssel)
                            $kiterjesztes = '';
                            if ($mime_tipus == 'image/jpeg') $kiterjesztes = '.jpg';
                            elseif ($mime_tipus == 'image/png') $kiterjesztes = '.png';
                            elseif ($mime_tipus == 'image/webp') $kiterjesztes = '.webp';
                            elseif ($mime_tipus == 'image/gif') $kiterjesztes = '.gif';

                            $uj_nev = uniqid('termek_') . $kiterjesztes;
                            $cel_utvonal = "img/" . $uj_nev;

                            if (move_uploaded_file($tmp_name, $cel_utvonal)) {
                                $feltoltott_nevek[] = $uj_nev;
                            } else {
                                $hiba_tortent_kepekkel = true;
                            }
                        } else {
                             $hiba_tortent_kepekkel = true;
                        }
                    } else {
                         $hiba_tortent_kepekkel = true;
                    }
                }
            }
        }

        // Képnevek összefűzése adatbázisba (pl: termek_64b5a2f8e1a3b.jpg, termek_64b5a2f8e1a3c.png)
        $kepek_string = implode(",", $feltoltott_nevek);

        if (!empty($feltoltott_nevek)) {
            $sql = "INSERT INTO termekek (nev, ar, kategoria, leiras, meretek, szin, kep) 
                    VALUES ('$nev', '$ar', '$kategoria', '$leiras', '$meretek', '$szinek', '$kepek_string')";
            
            if (mysqli_query($db, $sql)) {
                $extra_uzenet = $hiba_tortent_kepekkel ? " <br><small>(Néhány érvénytelen fájlt a rendszer biztonsági okokból eldobott.)</small>" : "";
                $uzenet = "<div class='alert alert-success rounded-4 shadow-sm'><i class='bi bi-check-circle-fill me-2'></i>Sikeres feltöltés! " . count($feltoltott_nevek) . " biztonságos kép kikerült az oldalra." . $extra_uzenet . "</div>";
            } else {
                $uzenet = "<div class='alert alert-danger rounded-4'><i class='bi bi-bug-fill me-2'></i>Adatbázis hiba történt!</div>";
            }
        } else {
            $uzenet = "<div class='alert alert-warning rounded-4'><i class='bi bi-exclamation-triangle-fill me-2'></i>Válassz legalább egy érvényes képet a + jellel! (Csak JPG, PNG, WEBP és GIF engedélyezett.)</div>";
        }
    }
}
?>

<style>
    .admin-card { border-radius: 30px; border: none; box-shadow: 0 15px 40px rgba(113,34,117,0.1); }
    
    /* Galéria előnézet */
    .preview-grid { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; }
    .preview-box { width: 110px; height: 110px; border-radius: 18px; overflow: hidden; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .preview-box img { width: 100%; height: 100%; object-fit: cover; }
    
    /* Új kép gomb (+) */
    .add-btn { 
        width: 110px; height: 110px; border-radius: 18px; 
        border: 2px dashed var(--babylon-rozsaszin); 
        display: flex; align-items: center; justify-content: center; 
        cursor: pointer; color: var(--babylon-rozsaszin); transition: 0.3s;
        background: white;
    }
    .add-btn:hover { background: #fff0f6; transform: translateY(-3px); }
    
    .form-control, .form-select { border-radius: 15px; padding: 12px; border: 1px solid #eee; background-color: #fcfcfc; }
    .form-control:focus, .form-select:focus { border-color: var(--babylon-rozsaszin); box-shadow: 0 0 0 0.25rem rgba(230, 51, 128, 0.1); background-color: #fff; }
</style>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card admin-card p-4 p-md-5 bg-white">
            <h2 class="text-center mb-4 fw-bold" style="color: var(--babylon-lila);">
                <i class="bi bi-cloud-arrow-up-fill me-2"></i>Termék Hozzáadása
            </h2>
            
            <?= $uzenet ?>

            <form id="uploadForm" method="POST" enctype="multipart/form-data">
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold text-muted">TERMÉK NEVE</label>
                        <input type="text" name="nev" class="form-control" placeholder="pl. Lányos nyári ruha" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">ÁR (FT)</label>
                        <input type="number" name="ar" class="form-control" placeholder="4500" required>
                    </div>
                </div>

                <div class="mb-4 p-4 rounded-4" style="background-color: #fdf2f8; border: 2px dashed #e63380;">
                    <label class="form-label fw-bold mb-3 text-dark">
                        <i class="bi bi-images me-2"></i>TERMÉKFOTÓK (Add hozzá egyesével a + gombbal)
                    </label>
                    <div class="preview-grid" id="previewGrid">
                        <label for="filePicker" class="add-btn" title="Új kép hozzáadása">
                            <i class="bi bi-plus-lg fs-1"></i>
                        </label>
                    </div>
                    <input type="file" id="filePicker" class="d-none" accept="image/*">
                    <div id="inputContainer"></div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">KATEGÓRIA</label>
                        <select name="kategoria" class="form-select">
                            <option value="Bébi">Bébi</option>
                            <option value="Lány">Lány</option>
                            <option value="Fiú">Fiú</option>
                            <option value="Tini">Tini</option>
                            <option value="Kiegészítő">Kiegészítő</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">MÉRETEK KÉSZLETTEL</label>
                        <input type="text" name="meretek" class="form-control" placeholder="104:5, 110:2">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">SZÍNEK</label>
                        <input type="text" name="szinek" class="form-control" placeholder="Kék, Piros, Fehér">
                    </div>
                </div>

                <div class="mb-5">
                    <label class="form-label small fw-bold text-muted">LEÍRÁS</label>
                    <textarea name="leiras" class="form-control" rows="4" placeholder="Írd le, milyen szuper ez a ruha..."></textarea>
                </div>

                <button type="submit" name="termek_mentes" class="btn btn-primary btn-lg w-100 rounded-pill shadow-lg fw-bold py-3">
                    TERMÉK ÉS KÉPEK FELTÖLTÉSE
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const picker = document.getElementById('filePicker');
    const grid = document.getElementById('previewGrid');
    const container = document.getElementById('inputContainer');
    const btn = document.querySelector('.add-btn');

    if (picker) {
        picker.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const reader = new FileReader();

                reader.onload = function(e) {
                    // Kiskép megjelenítése
                    const div = document.createElement('div');
                    div.className = 'preview-box';
                    div.innerHTML = `<img src="${e.target.result}">`;
                    grid.insertBefore(div, btn);

                    // Rejtett input létrehozása, ami tényleg elküldi a fájlt a PHP-nak
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    const inp = document.createElement('input');
                    inp.type = 'file';
                    inp.name = 'kepek[]';
                    inp.style.display = 'none';
                    inp.files = dt.files;
                    container.appendChild(inp);
                }
                reader.readAsDataURL(file);
                this.value = ''; // Reseteljük, hogy ugyanazt a fájlt is ki lehessen választani újra
            }
        });
    }
</script>