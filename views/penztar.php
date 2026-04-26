<?php
if (empty($_SESSION['kosar'])) {
    echo "<script>window.location.href='index.php?oldal=termekek';</script>";
    exit();
}

$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$osszesen = 0;
foreach ($_SESSION['kosar'] as $tetel) {
    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
    $termek_adat = mysqli_fetch_assoc(mysqli_query($db_kapcsolat, "SELECT ar FROM termekek WHERE id = '$id'"));
    $osszesen += ($termek_adat['ar'] * $tetel['db']);
}
?>

<div class="container mt-4 mb-5">
    <a href="index.php?oldal=kosar" class="btn btn-light rounded-pill mb-4 shadow-sm px-4">
        <i class="bi bi-arrow-left me-2"></i> Vissza a kosárhoz
    </a>

    <div class="row g-5">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-5 p-4 p-md-5 bg-white">
                <form action="index.php?oldal=rendeles_feldolgozas" method="POST" id="penztarForm">
                    
                    <h3 class="fw-bold mb-4"><i class="bi bi-person-lines-fill text-primary me-2"></i> 1. Személyes adatok</h3>
                    <div class="row g-3 mb-5">
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-bold text-muted small">Teljes név</label>
                            <input type="text" name="nev" class="form-control form-control-lg rounded-4 bg-light border-0" required placeholder="Pl.: Kovács Gergő">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold text-muted small">E-mail cím</label>
                            <input type="email" name="email" class="form-control form-control-lg rounded-4 bg-light border-0" required placeholder="pelda@email.hu">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold text-muted small">Telefonszám</label>
                            <input type="text" name="telefon" class="form-control form-control-lg rounded-4 bg-light border-0" required placeholder="+36 30 123 4567">
                        </div>
                        <div class="col-md-12 mb-2 mt-4">
                            <label class="form-label fw-bold text-muted small">Szállítási cím</label>
                            <textarea name="szallitasi_cim" class="form-control form-control-lg rounded-4 bg-light border-0" rows="2" required placeholder="Irányítószám, Város, Utca, Házszám"></textarea>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-bold text-muted small">Számlázási cím (ha eltérő)</label>
                            <textarea name="szamlazasi_cim" class="form-control form-control-lg rounded-4 bg-light border-0" rows="2" placeholder="Ugyanaz, mint a szállítási cím..."></textarea>
                        </div>
                    </div>

                    <h3 class="fw-bold mb-4"><i class="bi bi-wallet2 text-primary me-2"></i> 2. Fizetési mód</h3>
                    
                    <div class="d-flex flex-column gap-3 mb-4">
                        <label class="card border border-2 rounded-4 p-3 cursor-pointer" for="fizetes_utanvet" style="cursor: pointer;">
                            <div class="form-check d-flex align-items-center mb-0">
                                <input class="form-check-input fs-4 mt-0 me-3" type="radio" name="fizetesi_mod" id="fizetes_utanvet" value="Utánvét" checked onchange="fizetesKezelo()">
                                <div>
                                    <h6 class="fw-bold mb-0">Utánvét</h6>
                                    <small class="text-muted">Fizetés a futárnak készpénzzel vagy kártyával a csomag átvételekor.</small>
                                </div>
                            </div>
                        </label>

                        <label class="card border border-2 rounded-4 p-3 cursor-pointer" for="fizetes_kartya" style="cursor: pointer;">
                            <div class="form-check d-flex align-items-center mb-0">
                                <input class="form-check-input fs-4 mt-0 me-3" type="radio" name="fizetesi_mod" id="fizetes_kartya" value="Bankkártya" onchange="fizetesKezelo()">
                                <div class="w-100 d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="fw-bold mb-0">Online Bankkártya</h6>
                                        <small class="text-muted">Biztonságos fizetés a weboldalon.</small>
                                    </div>
                                    <div class="fs-4 text-primary"><i class="bi bi-credit-card-2-front"></i></div>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div id="kartya_adatok" class="card border-0 bg-light rounded-4 p-4 mb-4" style="display: none;">
                        <h6 class="fw-bold mb-3">Kártya adatai</h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <input type="text" class="form-control form-control-lg rounded-3 border-0 shadow-sm kartya-mezo" placeholder="Kártyaszám (pl. 1234 5678 9101 1121)">
                            </div>
                            <div class="col-12">
                                <input type="text" class="form-control form-control-lg rounded-3 border-0 shadow-sm kartya-mezo" placeholder="Kártyabirtokos neve">
                            </div>
                            <div class="col-6">
                                <input type="text" class="form-control form-control-lg rounded-3 border-0 shadow-sm kartya-mezo" placeholder="Lejárat (HH/ÉÉ)">
                            </div>
                            <div class="col-6">
                                <input type="text" class="form-control form-control-lg rounded-3 border-0 shadow-sm kartya-mezo" placeholder="CVC">
                            </div>
                        </div>
                        <small class="text-muted mt-3 d-block"><i class="bi bi-shield-lock-fill text-success"></i> Biztonságos, titkosított fizetési csatorna.</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill shadow py-3 fw-bold mt-2">
                        <i class="bi bi-check-circle me-2"></i> Rendelés véglegesítése
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-5 p-4 bg-white sticky-top" style="top: 20px;">
                <h5 class="fw-bold mb-4">Rendelés áttekintése</h5>
                <div class="d-flex justify-content-between mb-3 text-muted">
                    <span>Termékek összege:</span>
                    <span><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                </div>
                <div class="d-flex justify-content-between mb-3 text-muted">
                    <span>Szállítás:</span>
                    <span class="text-success fw-bold">Ingyenes</span>
                </div>
                <hr class="my-4 opacity-10">
                <div class="d-flex justify-content-between mb-2 h4">
                    <span class="fw-bold">Fizetendő:</span>
                    <span class="fw-bold text-primary"><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fizetesKezelo() {
    const kartyaKivalasztva = document.getElementById('fizetes_kartya').checked;
    const kartyaAdatokDiv = document.getElementById('kartya_adatok');
    const mezok = document.querySelectorAll('.kartya-mezo');
    
    if (kartyaKivalasztva) {
        kartyaAdatokDiv.style.display = 'block';
        // Kötelezővé tesszük a mezőket, ha a kártyát választotta
        mezok.forEach(mezo => mezo.required = true);
    } else {
        kartyaAdatokDiv.style.display = 'none';
        // Levesszük a kötelezőséget, ha utánvétet választ
        mezok.forEach(mezo => mezo.required = false);
    }
}
</script>