 <?php
 
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ... a többi kódod ...
// =========================================================
// C) TERMÉK SZERKESZTÉSE (KÜLÖN FÁJLBAN)
// =========================================================
$szerkeszt_id = (int)$_GET['id'];
$uzenet = "";

if (isset($_POST['termek_frissites'])) {
    $nev = mysqli_real_escape_string($db, $_POST['nev']);
    $ar = (int)$_POST['ar'];
    $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
    $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
    
    // Az új mátrix (rács) adatainak átvétele a módosításból
    $keszlet_post = $_POST['keszlet'] ?? [];
    
    $uj_kepek_string = "";
    $feltoltott_nevek = [];
    $hibak = [];

    // Képfeltöltés kezelése (Hiba javítva!)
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

    // --- ADATOK ELŐKÉSZÍTÉSE ÉS MÁTRIX MENTÉSE ---
    $meret_osszesito = [];
    $szin_lista = array_keys($keszlet_post);
    $szin_mentes_str = mysqli_real_escape_string($db, implode(', ', $szin_lista));

    // Frissítjük a variációk táblát
    foreach ($keszlet_post as $szin => $meretek_tomb) {
        $tiszta_szin = mysqli_real_escape_string($db, trim($szin));
        foreach ($meretek_tomb as $meret => $darab) {
            $tiszta_meret = mysqli_real_escape_string($db, trim($meret));
            $darab = (int)$darab;

            if (!isset($meret_osszesito[$meret])) {
                $meret_osszesito[$meret] = 0;
            }
            $meret_osszesito[$meret] += $darab;

            $chk = mysqli_query($db, "SELECT id FROM termek_variaciok WHERE termek_id = $szerkeszt_id AND szin = '$tiszta_szin' AND meret = '$tiszta_meret' LIMIT 1");
            
            if (mysqli_num_rows($chk) > 0) {
                mysqli_query($db, "UPDATE termek_variaciok SET keszlet = $darab WHERE termek_id = $szerkeszt_id AND szin = '$tiszta_szin' AND meret = '$tiszta_meret'");
            } else {
                $random_szam = rand(1000, 9999);
                $barcode = "10" . str_pad($szerkeszt_id, 3, "0", STR_PAD_LEFT) . $random_szam;
                try {
                    $vonalkod_rajzolo = new Picqer\Barcode\BarcodeGeneratorPNG();
                    $vonalkod_kep_adat = $vonalkod_rajzolo->getBarcode($barcode, $vonalkod_rajzolo::TYPE_CODE_128);
                    $vonalkod_mentes_helye = '/var/www/portal/barcodes/' . $barcode . '.png';
                    @file_put_contents($vonalkod_mentes_helye, $vonalkod_kep_adat);
                } catch (Exception $e) {}

                mysqli_query($db, "INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) VALUES ($szerkeszt_id, '$tiszta_szin', '$tiszta_meret', $darab, '$barcode')");
            }
        }
    }

    // Híd szöveg a webshopnak
    $meret_db_mentes = [];
    foreach ($meret_osszesito as $m => $db_szam) {
        $meret_db_mentes[] = trim($m) . ':' . $db_szam;
    }
    $meretek_mentes_str = mysqli_real_escape_string($db, implode(', ', $meret_db_mentes));

    // Mentés a fő asztalra
    if ($uj_kepek_string != "") {
        mysqli_query($db, "UPDATE termekek SET nev='$nev', ar='$ar', kategoria='$kategoria', leiras='$leiras', meretek='$meretek_mentes_str', szin='$szin_mentes_str', kep='$uj_kepek_string' WHERE id=$szerkeszt_id");
    } else {
        mysqli_query($db, "UPDATE termekek SET nev='$nev', ar='$ar', kategoria='$kategoria', leiras='$leiras', meretek='$meretek_mentes_str', szin='$szin_mentes_str' WHERE id=$szerkeszt_id");
    }
    
    if (empty($hibak)) {
        echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=termekek';</script>";
        exit;
    } else {
        $uzenet = "<div class='alert alert-warning mb-4 rounded-pill'><i class='bi bi-exclamation-triangle me-2'></i>Sikeres mentés, de: " . implode(", ", array_unique($hibak)) . "</div>";
    }
}

// Termék adatainak beolvasása
$res = mysqli_query($db, "SELECT * FROM termekek WHERE id=$szerkeszt_id");
$termek = mysqli_fetch_assoc($res);

// Meglévő készletek a rácshoz
$var_res = mysqli_query($db, "SELECT szin, meret, keszlet FROM termek_variaciok WHERE termek_id = $szerkeszt_id");
$meglevo_keszlet = [];
while ($v_row = mysqli_fetch_assoc($var_res)) {
    $meglevo_keszlet[$v_row['szin']][$v_row['meret']] = (int)$v_row['keszlet'];
}
$meglevo_keszlet_json = json_encode($meglevo_keszlet);

// Tiszta méretek input mezőhöz
$nyers_meretek = [];
if (!empty($termek['meretek'])) {
    $m_parts = explode(',', $termek['meretek']);
    foreach ($m_parts as $mp) {
        if (strpos($mp, ':') !== false) {
            list($m_name, $m_qty) = explode(':', $mp);
            $nyers_meretek[] = trim($m_name);
        } else {
            $nyers_meretek[] = trim($mp);
        }
    }
}
$tiszta_meretek_str = implode(', ', array_unique($nyers_meretek));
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
                <input type="text" name="nev" value="<?= htmlspecialchars($termek['nev'] ?? '') ?>" class="form-control rounded-pill bg-light border-0" required>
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
                    <option value="Bébi" <?= ($termek['kategoria'] ?? '')=='Bébi'?'selected':'' ?>>Bébi</option>
                    <option value="Lány" <?= ($termek['kategoria'] ?? '')=='Lány'?'selected':'' ?>>Lány</option>
                    <option value="Fiú" <?= ($termek['kategoria'] ?? '')=='Fiú'?'selected':'' ?>>Fiú</option>
                    <option value="Tini" <?= ($termek['kategoria'] ?? '')=='Tini'?'selected':'' ?>>Tini</option>
                    <option value="Kiegészítő" <?= ($termek['kategoria'] ?? '')=='Kiegészítő'?'selected':'' ?>>Kiegészítő</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">MÉRETEK (Pl. 104, 110)</label>
                <input type="text" id="edit_meretek_input" value="<?= htmlspecialchars($tiszta_meretek_str) ?>" class="form-control rounded-pill bg-light border-0" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">SZÍNEK (Pl. Piros, Kék)</label>
                <input type="text" id="edit_szinek_input" value="<?= htmlspecialchars($termek['szin'] ?? '') ?>" class="form-control rounded-pill bg-light border-0" required>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold text-muted">RAKTÁRKÉSZLET MÓDOSÍTÁSA MÁTRIX ALAPJÁN</label>
            <div id="edit_dinamikus_racs" class="p-3 rounded-4 bg-light border-0 shadow-sm overflow-auto"></div>
        </div>

        <div class="mb-4 p-4 rounded-4" style="background-color: #fdf2f8; border: 2px dashed #e63380;">
            <label class="form-label fw-bold mb-2 text-dark">
                <i class="bi bi-images me-2"></i>ÚJ KÉPEK FELTÖLTÉSE (Opcionális)
            </label>
            <p class="small text-muted mb-3">Ha üresen hagyod, a termék megtartja a jelenlegi képeit. Ha új képeket adsz hozzá, azok felülírják a régieket!</p>
            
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
                $jelenlegi_kepek = explode(',', $termek['kep'] ?? '');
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
            <textarea name="leiras" class="form-control rounded-4 bg-light border-0" rows="4"><?= htmlspecialchars($termek['leiras'] ?? '') ?></textarea>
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

    document.addEventListener('DOMContentLoaded', function() {
        const szinekInput = document.getElementById('edit_szinek_input');
        const meretekInput = document.getElementById('edit_meretek_input');
        const racsContainer = document.getElementById('edit_dinamikus_racs');
        
        const meglevoKeszlet = <?php echo $meglevo_keszlet_json; ?>;

        function frissitEditRacs() {
            const szinek = szinekInput.value.split(',').map(s => s.trim()).filter(s => s !== '');
            const meretek = meretekInput.value.split(',').map(m => m.trim()).filter(m => m !== '');

            if (szinek.length === 0 || meretek.length === 0) {
                racsContainer.innerHTML = '<div class="alert alert-info py-2 mb-0 text-center">Nincs megadva szín vagy méret!</div>';
                return;
            }

            let html = '<table class="table table-bordered table-hover bg-white text-center align-middle mb-0">';
            html += '<thead class="table-light"><tr><th class="text-start">Méretek / Színek</th>';
            szinek.forEach(szin => {
                html += `<th>${szin}</th>`;
            });
            html += '</tr></thead><tbody>';

            meretek.forEach(meret => {
                html += `<tr><td class="fw-bold bg-light text-start">${meret}</td>`;
                szinek.forEach(szin => {
                    let alapErtek = 0;
                    if (meglevoKeszlet[szin] && meglevoKeszlet[szin][meret] !== undefined) {
                        alapErtek = meglevoKeszlet[szin][meret];
                    }

                    html += `<td>
                                <input type="number" name="keszlet[${szin}][${meret}]" class="form-control text-center mx-auto rounded-pill border-0 bg-light" style="max-width: 90px;" value="${alapErtek}" min="0" required>
                             </td>`;
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            racsContainer.innerHTML = html;
        }

        frissitEditRacs();
        szinekInput.addEventListener('input', frissitEditRacs);
        meretekInput.addEventListener('input', frissitEditRacs);
    });
</script>