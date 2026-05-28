<h1>EZT A FÁJLT SZERKESZTEM!</h1>
<?php
// --- MENTÉS LOGIKA (HIBAKERESŐ "RADAR" VERZIÓ) ---
$uzenet = "";

if (isset($_POST['termek_mentes'])) {
    
    // Figyeld: itt már a helyes, 'webportal' adatbázisnév van!
    $db = mysqli_connect('localhost', 'root', '', 'webportal');
    mysqli_set_charset($db, 'utf8mb4');

    if ($db) {
        $nev = mysqli_real_escape_string($db, $_POST['nev']);
        $ar = (int)$_POST['ar'];
        $kategoria = mysqli_real_escape_string($db, $_POST['kategoria']);
        $leiras = mysqli_real_escape_string($db, $_POST['leiras']);
        
        $meretek_nyers = $_POST['meretek'];
        $szinek_nyers = $_POST['szinek'];
        
        $feltoltott_nevek = [];
        
        // Képfeltöltés logika
        if (!empty($_FILES['kepek']['name'][0])) {
            foreach ($_FILES['kepek']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['kepek']['error'][$key] == UPLOAD_ERR_OK) {
                    $uj_nev = uniqid('termek_') . '.jpg';
                    if (move_uploaded_file($tmp_name, "img/" . $uj_nev)) {
                        $feltoltott_nevek[] = $uj_nev;
                    }
                }
            }
        }
        $kepek_string = implode(",", $feltoltott_nevek);

        // 1. FŐ TERMÉK MENTÉSE
        $sql_alap = "INSERT INTO termekek (nev, ar, kategoria, leiras, kep) 
                     VALUES ('$nev', '$ar', '$kategoria', '$leiras', '$kepek_string')";
        
        if (mysqli_query($db, $sql_alap)) {
            $termek_id = mysqli_insert_id($db);
            
            // 2. VARIÁCIÓK GENERÁLÁSA (A VONALKÓDOK)
            $szin_lista = array_map('trim', explode(',', $szinek_nyers));
            $meret_lista = array_map('trim', explode(',', $meretek_nyers));
            $general_darab = 0;

            foreach ($szin_lista as $szin) {
                if (empty($szin)) continue;
                
                foreach ($meret_lista as $meret_adat) {
                    if (empty($meret_adat)) continue;
                    
                    $m_bontas = explode(':', $meret_adat);
                    $aktualis_meret = mysqli_real_escape_string($db, trim($m_bontas[0]));
                    $aktualis_keszlet = isset($m_bontas[1]) ? (int)trim($m_bontas[1]) : 0;
                    
                    $random_szam = rand(1000, 9999);
                    $barcode = "10" . str_pad($termek_id, 3, "0", STR_PAD_LEFT) . $random_szam;
                    
                    $sql_var = "INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) 
                                VALUES ($termek_id, '$szin', '$aktualis_meret', $aktualis_keszlet, '$barcode')";
                    
                    // HA HIBA VAN, ITT AZONNAL MEGÁLL ÉS KIÍRJA PIROSSAL!
                    if (mysqli_query($db, $sql_var)) {
                        $general_darab++;
                    } else {
                        die("<div style='background:red; color:white; padding:20px; font-size:20px; font-weight:bold; margin:20px; border-radius:10px;'>
                                🚨 SQL HIBA A VARIÁCIÓKNÁL!<br><br>
                                RÉSZLETEK: " . mysqli_error($db) . "<br><br>
                                PARANCS: " . $sql_var . "
                             </div>");
                    }
                }
            }

            $uzenet = "<div class='alert alert-success rounded-4 shadow-sm'>
                        <i class='bi bi-check-circle-fill me-2'></i>Sikeres feltöltés!
                        <br><b>$general_darab db vonalkód generálva a méretekhez!</b>
                       </div>";
        } else {
            $uzenet = "<div class='alert alert-danger'>Adatbázis hiba (fő termék): " . mysqli_error($db) . "</div>";
        }
    }
}
?>

<style>
    .admin-card { border-radius: 30px; border: none; box-shadow: 0 15px 40px rgba(113,34,117,0.1); }
    .preview-grid { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; }
    .preview-box { width: 110px; height: 110px; border-radius: 18px; overflow: hidden; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .preview-box img { width: 100%; height: 100%; object-fit: cover; }
    .add-btn { width: 110px; height: 110px; border-radius: 18px; border: 2px dashed #e63380; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #e63380; transition: 0.3s; background: white; }
    .add-btn:hover { background: #fff0f6; transform: translateY(-3px); }
    .form-control, .form-select { border-radius: 15px; padding: 12px; border: 1px solid #eee; background-color: #fcfcfc; }
    .form-control:focus, .form-select:focus { border-color: #e63380; box-shadow: 0 0 0 0.25rem rgba(230, 51, 128, 0.1); background-color: #fff; }
</style>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card admin-card p-4 p-md-5 bg-white">
            <h2 class="text-center mb-4 fw-bold" style="color: #6a1b9a;">
                <i class="bi bi-cloud-arrow-up-fill me-2"></i>Termék Hozzáadása
            </h2>
            
            <?= $uzenet ?>

            <form id="uploadForm" method="POST" enctype="multipart/form-data">
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold text-muted">TERMÉK NEVE</label>
                        <input type="text" name="nev" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">ÁR (FT)</label>
                        <input type="number" name="ar" class="form-control" required>
                    </div>
                </div>

                <div class="mb-4 p-4 rounded-4" style="background-color: #fdf2f8; border: 2px dashed #e63380;">
                    <label class="form-label fw-bold mb-3 text-dark">
                        <i class="bi bi-images me-2"></i>TERMÉKFOTÓK
                    </label>
                    <div class="preview-grid" id="previewGrid">
                        <label for="filePicker" class="add-btn"><i class="bi bi-plus-lg fs-1"></i></label>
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
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">MÉRETEK KÉSZLETTEL (vesszővel)</label>
                        <input type="text" name="meretek" class="form-control" placeholder="XL:10, L:5" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">SZÍNEK (vesszővel)</label>
                        <input type="text" name="szinek" class="form-control" placeholder="Piros, Kék" required>
                    </div>
                </div>

                <div class="mb-5">
                    <label class="form-label small fw-bold text-muted">LEÍRÁS</label>
                    <textarea name="leiras" class="form-control" rows="4"></textarea>
                </div>

                <button type="submit" name="termek_mentes" class="btn btn-primary btn-lg w-100 rounded-pill shadow-lg fw-bold py-3">
                    TERMÉK ÉS VONALKÓDOK LÉTREHOZÁSA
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
            if (this.files && this