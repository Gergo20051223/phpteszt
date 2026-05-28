<?php
// Adatbázisból lekérdezzük a termékeket
$sql = "SELECT t.id AS t_id, t.nev, t.ar, t.kep, 
               tv.id AS var_id, tv.szin, tv.meret, tv.barcode 
        FROM termekek t
        JOIN termek_variaciok tv ON t.id = tv.termek_id
        ORDER BY t.id DESC, tv.szin ASC, tv.meret ASC";

$q = mysqli_query($db, $sql);
$termekek_csoportositva = [];

if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $t_id = $r['t_id'];
        
        if (!isset($termekek_csoportositva[$t_id])) {
            $kepek = explode(',', $r['kep']);
            $elso_kep = trim($kepek[0]);
            
            $termekek_csoportositva[$t_id] = [
                'nev' => $r['nev'],
                'ar' => $r['ar'],
                'kep' => $elso_kep,
                'variaciok' => []
            ];
        }
        $termekek_csoportositva[$t_id]['variaciok'][] = $r;
    }
}

// Élő vonalkód rajzoló inicializálása
$generator = new Picqer\Barcode\BarcodeGeneratorPNG();
?>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1" style="color: var(--babylon-lila);">
                <i class="bi bi-upc-scan me-2"></i>Vonalkódok Nyomtatása
            </h3>
            <p class="text-muted small mb-0">Nyisd le a terméket, pipáld ki a vonalkódokat, majd nyomtasd ki őket!</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="mindenKijelol()" class="btn btn-outline-primary rounded-pill fw-bold btn-sm px-3">Mindet kijelöl</button>
            <button onclick="kijelolesTorlese()" class="btn btn-outline-danger rounded-pill fw-bold btn-sm px-3">Kijelölés törlése</button>
            <button onclick="nyomtatas()" class="btn btn-primary rounded-pill fw-bold btn-sm px-4 shadow-sm" style="background-color: var(--babylon-lila); border: none;">
                <i class="bi bi-printer-fill me-2"></i>Kijelöltek Nyomtatása
            </button>
        </div>
    </div>

    <div class="accordion" id="barcodeAccordion">
        
        <?php if (empty($termekek_csoportositva)): ?>
            <div class="alert alert-info rounded-4 text-center">Nincs még olyan termék feltöltve, aminek lenne variációs vonalkódja.</div>
        <?php else: ?>
            
            <?php foreach ($termekek_csoportositva as $t_id => $termek): ?>
            <div class="accordion-item border-0 mb-3 rounded-4 shadow-sm overflow-hidden">
                <h2 class="accordion-header" id="heading_<?= $t_id ?>">
                    <button class="accordion-button collapsed bg-white fw-bold d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $t_id ?>" aria-expanded="false" aria-controls="collapse_<?= $t_id ?>">
                        <img src="img/<?= htmlspecialchars($termek['kep']) ?>" class="rounded-3 me-3 border" style="width: 50px; height: 50px; object-fit: cover;">
                        <span class="fs-5"><?= htmlspecialchars($termek['nev']) ?></span>
                        <span class="badge bg-secondary ms-3 rounded-pill"><?= count($termek['variaciok']) ?> db vonalkód</span>
                    </button>
                </h2>
                
                <div id="collapse_<?= $t_id ?>" class="accordion-collapse collapse" aria-labelledby="heading_<?= $t_id ?>" data-bs-parent="#barcodeAccordion">
                    <div class="accordion-body" style="background-color: #fdf2f8;">
                        <div class="d-flex flex-wrap gap-3">
                            
                            <?php foreach ($termek['variaciok'] as $var): 
                                // ÉLŐ KÉP GENERÁLÁS (BASE64)
                                $base64_src = "";
                                try {
                                    if (!empty($var['barcode'])) {
                                        $kepadat = $generator->getBarcode($var['barcode'], $generator::TYPE_CODE_128);
                                        $base64_src = 'data:image/png;base64,' . base64_encode($kepadat);
                                    }
                                } catch (Exception $e) {}
                            ?>
                            <div class="barcode-card bg-white p-3 rounded-4 shadow-sm position-relative text-center" style="width: 220px; border: 2px solid transparent; transition: 0.2s;">
                                <div class="form-check position-absolute top-0 start-0 m-2">
                                    <input class="form-check-input barcode-checkbox" type="checkbox" value="<?= $var['barcode'] ?>" style="width: 20px; height: 20px; cursor: pointer;">
                                </div>
                                
                                <div class="bc-title small fw-bold mt-3 text-truncate" title="<?= htmlspecialchars($termek['nev']) ?> - <?= htmlspecialchars($var['szin']) ?> (<?= htmlspecialchars($var['meret']) ?>)">
                                    <?= htmlspecialchars($termek['nev']) ?><br>
                                    <span class="text-primary"><?= htmlspecialchars($var['szin']) ?> (<?= htmlspecialchars($var['meret']) ?>)</span>
                                </div>
                                
                                <img src="<?= $base64_src ?>" class="bc-img my-2 img-fluid" style="height: 50px;" alt="<?= $var['barcode'] ?>">
                                
                                <div class="small text-muted mb-1"><?= $var['barcode'] ?></div>
                                <div class="bc-price fw-bold text-dark fs-5"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</div>
                            </div>
                            <?php endforeach; ?>

                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
        <?php endif; ?>
        
    </div>
</div>

<style>
    .barcode-card:hover { border-color: var(--babylon-rozsaszin); transform: translateY(-3px); }
    .accordion-button:not(.collapsed) { background-color: #fcfcfc; color: var(--babylon-lila); box-shadow: none; border-bottom: 1px solid #eee; }
    .accordion-button:focus { box-shadow: none; }
</style>

<script>
    function mindenKijelol() {
        document.querySelectorAll('.barcode-checkbox').forEach(cb => cb.checked = true);
    }

    function kijelolesTorlese() {
        document.querySelectorAll('.barcode-checkbox').forEach(cb => cb.checked = false);
    }

    function nyomtatas() {
        const kivalasztottak = document.querySelectorAll('.barcode-checkbox:checked');
        if (kivalasztottak.length === 0) {
            alert('Kérlek, válassz ki legalább egy vonalkódot a nyomtatáshoz a négyzetek bepipálásával!');
            return;
        }

        let nyomtatoAblak = window.open('', '', 'width=800,height=600');
        
        let html = `
        <html>
        <head>
            <title>Vonalkódok Nyomtatása</title>
            <style>
                body { font-family: 'Arial', sans-serif; margin: 0; padding: 10px; text-align: center; }
                .cimke { 
                    display: inline-block; 
                    width: 50mm; 
                    height: auto;
                    margin: 2mm; 
                    padding: 2mm; 
                    border: 1px dashed #ccc; 
                    text-align: center;
                    vertical-align: middle;
                    page-break-inside: avoid;
                }
                .nev { font-size: 10px; font-weight: bold; margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                .kod-kep { max-width: 100%; height: 35px; }
                .ar { font-size: 13px; font-weight: bold; margin-top: 3px; }
            </style>
        </head>
        <body>`;

        kivalasztottak.forEach(cb => {
            const kartya = cb.closest('.barcode-card');
            const nevSzinMeret = kartya.querySelector('.bc-title').innerHTML.replace('<br>', ' - ');
            const kepSrc = kartya.querySelector('.bc-img').src; // A Base64 forráskódot is gond nélkül kinyomtatja!
            const arText = kartya.querySelector('.bc-price').innerText;

            html += `
            <div class="cimke">
                <div class="nev">${nevSzinMeret}</div>
                <img src="${kepSrc}" class="kod-kep">
                <div class="ar">${arText}</div>
            </div>`;
        });

        html += `</body></html>`;
        
        nyomtatoAblak.document.write(html);
        nyomtatoAblak.document.close();
        
        setTimeout(() => {
            nyomtatoAblak.print();
        }, 500);
    }
</script>