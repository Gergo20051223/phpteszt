<?php 
// =========================================================
// A) ÚJ TERMÉK FELTÖLTÉSE (DINAMIKUS KÉSZLET RÁCCSAL)
// =========================================================
$uzenet = "";
if (isset($_POST['termek_mentes'])) {
    $nev = mysqli_real_escape_string($db, $_POST['nev']);
    $ar = (int)$_POST['ar'];
    $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
    $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
    
    // Az új mátrix (rács) adatainak átvétele
    $keszlet_post = $_POST['keszlet'] ?? [];
    
    $feltoltott_nevek = [];
    $hibak = []; 
    
    // Képfeltöltés logika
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
        
        // --- ADATOK ELŐKÉSZÍTÉSE A WEBSHOP SZÁMÁRA (A HÍD) ---
        $meret_osszesito = [];
        $szin_lista = array_keys($keszlet_post);
        $szin_mentes_str = mysqli_real_escape_string($db, implode(', ', $szin_lista));

        // Összeszámoljuk a rácsból, hogy egy méretből összesen (színektől függetlenül) mennyi van
        foreach ($keszlet_post as $szin => $meretek_tomb) {
            foreach ($meretek_tomb as $meret => $darab) {
                $darab = (int)$darab;
                if (!isset($meret_osszesito[$meret])) {
                    $meret_osszesito[$meret] = 0;
                }
                $meret_osszesito[$meret] += $darab;
            }
        }

        $meret_db_mentes = [];
        foreach ($meret_osszesito as $m => $db_szam) {
            $meret_db_mentes[] = trim($m) . ':' . $db_szam;
        }
        $meretek_mentes_str = mysqli_real_escape_string($db, implode(', ', $meret_db_mentes));
        // ------------------------------------------------------
        
        // 1. FŐ TERMÉK MENTÉSE (Már az automatikusan kiszámolt híd adatokkal!)
        $mentes_sql = "INSERT INTO termekek (nev, ar, kategoria, leiras, meretek, szin, kep) VALUES ('$nev', '$ar', '$kategoria', '$leiras', '$meretek_mentes_str', '$szin_mentes_str', '$kepek_string')";
        
        if (mysqli_query($db, $mentes_sql)) {
            $uj_termek_azonosito = mysqli_insert_id($db);
            $general_darab = 0;
            
            // Vonalkód rajzoló előkészítése
            $vonalkod_rajzolo = new Picqer\Barcode\BarcodeGeneratorPNG();

            // 2. VARIÁCIÓK ÉS VONALKÓDOK GENERÁLÁSA A RÁCS ALAPJÁN
            foreach ($keszlet_post as $szin => $meretek_tomb) {
                $tiszta_szin = mysqli_real_escape_string($db, trim($szin));
                
                foreach ($meretek_tomb as $meret => $darab) {
                    $tiszta_meret = mysqli_real_escape_string($db, trim($meret));
                    $darab = (int)$darab;
                    
                    // Egyedi vonalkód generálása (10 + id + random)
                    $random_szam = rand(1000, 9999);
                    $barcode = "10" . str_pad($uj_termek_azonosito, 3, "0", STR_PAD_LEFT) . $random_szam;
                    
                    // Fizikai vonalkód kép mentése
                    try {
                        $vonalkod_kep_adat = $vonalkod_rajzolo->getBarcode($barcode, $vonalkod_rajzolo::TYPE_CODE_128);
                        $vonalkod_mentes_helye = '/var/www/portal/barcodes/' . $barcode . '.png';
                        @file_put_contents($vonalkod_mentes_helye, $vonalkod_kep_adat);
                    } catch (Exception $e) {
                        $hibak[] = "Nem sikerült a vonalkód képet elmenteni.";
                    }

                    // Beszúrás az ÚJ variációk táblába (Még a 0 darabosokat is elmentjük, hogy meglegyen a kódja egy későbbi bevételezéshez!)
                    $sql_var = "INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) 
                                VALUES ($uj_termek_azonosito, '$tiszta_szin', '$tiszta_meret', $darab, '$barcode')";
                    
                    if (mysqli_query($db, $sql_var)) {
                        $general_darab++;
                    } else {
                        $hibak[] = "Adatbázis hiba a vonalkódnál: " . mysqli_error($db);
                    }
                }
            }

            $uzenet = "<div class='alert alert-success rounded-pill shadow-sm'><i class='bi bi-check-circle-fill me-2'></i>Sikeres feltöltés! Képek száma: " . count($feltoltott_nevek) . " db. <br><b>$general_darab db egyedi vonalkód sikeresen létrehozva!</b></div>";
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
                <label class="form-label small fw-bold text-muted">MÉRETEK (Pl. 104, 110, 116)</label>
                <input type="text" id="meretek_input" class="form-control rounded-pill bg-light border-0" placeholder="Csak a méretek, vesszővel!" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">SZÍNEK (Pl. Piros, Kék)</label>
                <input type="text" id="szinek_input" class="form-control rounded-pill bg-light border-0" placeholder="A színek, vesszővel!" required>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold text-muted">KÉSZLET MEGADÁSA SZÍN ÉS MÉRET SZERINT</label>
            <div id="dinamikus_keszlet_racs" class="p-3 rounded-4 bg-light border-0 shadow-sm overflow-auto">
                <div class="alert alert-info py-2 mb-0 text-center">
                    A táblázat megjelenítéséhez írj be legalább 1 színt és 1 méretet a fenti mezőkbe!
                </div>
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
    // Kép előnézet scriptje (Eredeti)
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

    // --- ÚJ: DINAMIKUS RÁCS SCRIPT ---
    document.addEventListener('DOMContentLoaded', function() {
        const szinekInput = document.getElementById('szinek_input');
        const meretekInput = document.getElementById('meretek_input');
        const racsContainer = document.getElementById('dinamikus_keszlet_racs');

        function frissitRacs() {
            const szinek = szinekInput.value.split(',').map(s => s.trim()).filter(s => s !== '');
            const meretek = meretekInput.value.split(',').map(m => m.trim()).filter(m => m !== '');

            if (szinek.length === 0 || meretek.length === 0) {
                racsContainer.innerHTML = '<div class="alert alert-info py-2 mb-0 text-center">A táblázat megjelenítéséhez írj be legalább 1 színt és 1 méretet a fenti mezőkbe!</div>';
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
                    // Itt hozzuk létre a beviteli mezőket. A neve: keszlet[Szín][Méret] lesz.
                    html += `<td>
                                <input type="number" name="keszlet[${szin}][${meret}]" class="form-control text-center mx-auto rounded-pill border-0 bg-light" style="max-width: 90px;" value="0" min="0" required>
                             </td>`;
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            racsContainer.innerHTML = html;
        }

        // Figyeljük, ha a felhasználó gépel a mezőkbe
        szinekInput.addEventListener('input', frissitRacs);
        meretekInput.addEventListener('input', frissitRacs);
    });
</script>