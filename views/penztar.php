<?php
if (empty($_SESSION['kosar'])) {
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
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
    if($termek_adat) {
        $osszesen += ($termek_adat['ar'] * $tetel['db']);
    }
}
?>

<style>
    .step-node { width: 40px; height: 40px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #6c757d; margin: 0 auto 10px; transition: all 0.3s; }
    .step-active .step-node { background: var(--babylon-lila); color: white; box-shadow: 0 0 15px rgba(113, 34, 117, 0.3); transform: scale(1.1); }
    .step-done .step-node { background: #198754; color: white; }
    .wizard-step { display: none; }
    .wizard-step.active { display: block; animation: fadeIn 0.4s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .btn-check:checked + .btn-outline-light { border-color: var(--babylon-rozsaszin) !important; background-color: #fdf2f8 !important; }
    
    /* Extra stílus a Foxpost konténerhez */
    #foxpost_container iframe { width: 100%; height: 650px; border: none; border-radius: 10px; }
    
    /* ÁSZF Pipa stílus */
    .form-check-input:checked { background-color: var(--babylon-rozsaszin); border-color: var(--babylon-rozsaszin); }
</style>

<div class="container mt-4 mb-5">
    <a href="index.php?oldal=kosar" class="btn btn-light rounded-pill mb-4 shadow-sm px-4">
        <i class="bi bi-arrow-left me-2"></i> Vissza a kosárhoz
    </a>

    <div class="row mb-5 text-center g-0">
        <div class="col step-item step-active" id="step-head-1"><div class="step-node">1</div><small class="fw-bold">Szállítás</small></div>
        <div class="col step-item" id="step-head-2"><div class="step-node">2</div><small class="fw-bold">Fizetés</small></div>
        <div class="col step-item" id="step-head-3"><div class="step-node">3</div><small class="fw-bold">Adatok</small></div>
        <div class="col step-item" id="step-head-4"><div class="step-node">4</div><small class="fw-bold">Véglegesítés</small></div>
    </div>

    <form action="index.php?oldal=rendeles_feldolgozas" method="POST" id="checkoutForm">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-5 p-4 p-md-5 bg-white overflow-hidden" style="min-height: 450px;">
                    
                    <div class="wizard-step active" id="step-1">
                        <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-truck me-2"></i>Válaszd ki a szállítási módot</h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="szallitasi_mod" id="szall_gls" value="GLS Futár" checked onchange="frissitOsszesito()">
                                <label class="btn btn-outline-light text-dark p-4 rounded-4 w-100 text-start border-2 h-100 shadow-sm" for="szall_gls">
                                    <h6 class="fw-bold mb-1">GLS Futárszolgálat</h6>
                                    <small class="text-muted d-block mb-2">Házhozszállítás 1-2 munkanap alatt.</small>
                                    <span class="fw-bold fs-5" style="color: var(--babylon-rozsaszin);">1 590 Ft</span>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="szallitasi_mod" id="szall_fox" value="Foxpost Automata" onchange="frissitOsszesito()">
                                <label class="btn btn-outline-light text-dark p-4 rounded-4 w-100 text-start border-2 h-100 shadow-sm" for="szall_fox">
                                    <h6 class="fw-bold mb-1">Foxpost Automata</h6>
                                    <small class="text-muted d-block mb-2">Vedd át a legközelebbi automatában.</small>
                                    <span class="fw-bold fs-5" style="color: var(--babylon-rozsaszin);">990 Ft</span>
                                </label>
                            </div>
                        </div>
                        <div class="mt-5 text-end">
                            <button type="button" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm w-100 w-md-auto" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);" onclick="nextStep(2)">Tovább a fizetésre <i class="bi bi-arrow-right ms-2"></i></button>
                        </div>
                    </div>

                    <div class="wizard-step" id="step-2">
                        <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-wallet2 me-2"></i>Hogyan szeretnél fizetni?</h3>
                        <div class="d-flex flex-column gap-3">
                            <label class="card border-2 border-light shadow-sm rounded-4 p-3 cursor-pointer" style="cursor: pointer;">
                                <div class="form-check d-flex align-items-center mb-0">
                                    <input class="form-check-input fs-4 mt-0 me-3" type="radio" name="fizetesi_mod" value="Bankkártya" checked onchange="frissitOsszesito()">
                                    <div class="w-100 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold mb-0">Bankkártya / Apple Pay / Google Pay</h6>
                                            <small class="text-muted">Biztonságos fizetés a Stripe rendszerén keresztül.</small>
                                        </div>
                                        <div class="fs-2 text-primary"><i class="bi bi-credit-card"></i></div>
                                    </div>
                                </div>
                            </label>
                            <label class="card border-2 border-light shadow-sm rounded-4 p-3 cursor-pointer" style="cursor: pointer;">
                                <div class="form-check d-flex align-items-center mb-0">
                                    <input class="form-check-input fs-4 mt-0 me-3" type="radio" name="fizetesi_mod" value="Utánvét" onchange="frissitOsszesito()">
                                    <div>
                                        <h6 class="fw-bold mb-0">Utánvét (+490 Ft)</h6>
                                        <small class="text-muted">Fizetés a futárnál készpénzzel vagy kártyával.</small>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mt-5">
                            <button type="button" class="btn btn-light rounded-pill px-4 py-3 fw-bold" onclick="nextStep(1)">Vissza</button>
                            <button type="button" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);" onclick="nextStep(3)">Tovább az adatokhoz <i class="bi bi-arrow-right ms-2"></i></button>
                        </div>
                    </div>

                    <div class="wizard-step" id="step-3">
                        <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-person-lines-fill me-2"></i>Szállítási adatok</h3>
                        <div class="row g-3">
                            <div class="col-md-12"><input type="text" name="nev" id="form_nev" class="form-control form-control-lg rounded-4 bg-light border-0" placeholder="Teljes név (Pl. Kovács Gergő)" required></div>
                            <div class="col-md-6"><input type="email" name="email" id="form_email" class="form-control form-control-lg rounded-4 bg-light border-0" placeholder="E-mail cím" required></div>
                            <div class="col-md-6"><input type="text" name="telefon" id="form_telefon" class="form-control form-control-lg rounded-4 bg-light border-0" placeholder="Telefonszám" required></div>
                            
                            <!-- FOXPOST KONTÉNER ÉS DINAMIKUS SZÁLLÍTÁSI CÍM -->
                            <div class="col-md-12 mt-4" id="szallitasi_cim_container">
                                <label class="small fw-bold text-muted ms-2" id="szallitasi_cim_label">Pontos szállítási cím</label>
                                <textarea name="szallitasi_cim" id="form_szallcim" class="form-control form-control-lg rounded-4 bg-light border-0" rows="2" placeholder="Irányítószám, Város, Utca, Házszám" required></textarea>
                            </div>

                            <div class="col-md-12 mt-2" id="foxpost_container" style="display: none;">
                                <div class="rounded-4 overflow-hidden border border-2 border-light shadow-sm">
                                    <iframe src="https://cdn.foxpost.hu/apt-finder/v1/app/" allow="geolocation"></iframe>
                                </div>
                                <div class="alert alert-success mt-3 d-none rounded-4" id="foxpost_selected_alert">
                                    <i class="bi bi-check-circle-fill me-2"></i>Sikeresen kiválasztottad: <strong id="foxpost_selected_name"></strong>
                                </div>
                            </div>
                            
                            <div class="col-md-12 mb-2"><label class="small fw-bold text-muted ms-2">Számlázási cím (Csak ha eltérő)</label><textarea name="szamlazasi_cim" id="form_szamcim" class="form-control form-control-lg rounded-4 bg-light border-0" rows="1" placeholder="Ugyanaz, mint a szállítási cím..."></textarea></div>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mt-5">
                            <button type="button" class="btn btn-light rounded-pill px-4 py-3 fw-bold" onclick="nextStep(2)">Vissza</button>
                            <button type="button" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);" onclick="validateAndNext(4)">Összegzés megtekintése <i class="bi bi-arrow-right ms-2"></i></button>
                        </div>
                    </div>

                    <div class="wizard-step" id="step-4">
                        <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);"><i class="bi bi-check2-circle me-2"></i>Mindent rendben találsz?</h3>
                        <div id="order-summary-box" class="bg-light rounded-4 p-4 mb-4 border border-2 border-white shadow-sm">
                            </div>
                        <div class="alert rounded-4 small border-0" style="background-color: #fdf2f8; color: #712275;">
                            <i class="bi bi-shield-lock-fill me-2"></i> A "Rendelés véglegesítése" gomb megnyomása után mentjük a rendelést, és ha bankkártyát választottál, átirányítunk a fizetési oldalra.
                        </div>
                        
                        <!-- JOGI PIPA: ÁSZF és Adatkezelés -->
                        <div class="form-check mt-4 mb-2 ms-2 p-3 bg-light rounded-4 border-0">
                            <input class="form-check-input ms-1 me-3 border-secondary fs-5" type="checkbox" value="elfogadva" id="aszf_pipa" name="aszf_elfogadva" required style="cursor: pointer;">
                            <label class="form-check-label small text-muted lh-sm mt-1" for="aszf_pipa" style="cursor: pointer;">
                                Elolvastam és elfogadom az <a href="index.php?oldal=aszf" target="_blank" class="fw-bold" style="color: var(--babylon-rozsaszin); text-decoration: none;">Általános Szerződési Feltételeket</a>, valamint hozzájárulok adataim kezeléséhez az <a href="index.php?oldal=adatkezeles" target="_blank" class="fw-bold" style="color: var(--babylon-rozsaszin); text-decoration: none;">Adatkezelési tájékoztatóban</a> foglaltak szerint.
                            </label>
                        </div>
                        
                        <div class="d-flex flex-column flex-md-row gap-3 mt-4 w-100">
                            <button type="button" class="btn btn-light rounded-pill py-3 fw-bold w-100" onclick="nextStep(3)">Adatok módosítása</button>
                            <button type="submit" class="btn btn-success rounded-pill py-3 fw-bold shadow-sm w-100">RENDELÉS VÉGLEGESÍTÉSE <i class="bi bi-check2-all ms-2"></i></button>
                        </div>
                    </div>

                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-5 p-4 bg-white sticky-top" style="top: 20px;">
                    <h5 class="fw-bold mb-4">Fizetendő</h5>
                    <div class="d-flex justify-content-between mb-2 text-muted">
                        <span>Termékek:</span>
                        <span id="summary-subtotal" data-value="<?= $osszesen ?>"><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 text-muted">
                        <span>Szállítás:</span>
                        <span id="summary-shipping">0 Ft</span>
                    </div>
                    <div id="extra-fee-row" class="d-flex justify-content-between mb-2 text-muted" style="display: none !important;">
                        <span>Utánvét kezelés:</span>
                        <span>490 Ft</span>
                    </div>
                    <hr class="my-4 opacity-10">
                    <div class="d-flex justify-content-between h4 fw-bold mb-0" style="color: var(--babylon-rozsaszin);">
                        <span>Összesen:</span>
                        <span id="summary-total">0 Ft</span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// --- Lapozás kezelése ---
function nextStep(step) {
    document.querySelectorAll('.wizard-step').forEach(s => s.classList.remove('active'));
    document.getElementById('step-' + step).classList.add('active');
    
    document.querySelectorAll('.step-item').forEach((h, idx) => {
        h.classList.remove('step-active', 'step-done');
        if (idx + 1 < step) h.classList.add('step-done');
        if (idx + 1 === step) h.classList.add('step-active');
    });
    // Felgörgetünk a form tetejére finoman
    window.scrollTo({ top: document.getElementById('checkoutForm').offsetTop - 50, behavior: 'smooth' });
}

// --- Kötelező mezők ellenőrzése mielőtt a 4. lépésre lép ---
function validateAndNext(step) {
    const nev = document.getElementById('form_nev').value.trim();
    const email = document.getElementById('form_email').value.trim();
    const tel = document.getElementById('form_telefon').value.trim();
    const cim = document.getElementById('form_szallcim').value.trim();
    
    if(!nev || !email || !tel || !cim) {
        // Külön hibaüzenet, ha Foxpostot választott, de nem kattintott térképre
        let isFoxpost = document.getElementById('szall_fox').checked;
        if (isFoxpost && !cim) {
            alert("Kérlek válassz ki egy célpontot a Foxpost térképen!");
        } else {
            alert("Kérlek töltsd ki az összes kötelező szállítási adatot!");
        }
        return;
    }
    generateSummary();
    nextStep(step);
}

// --- Árak és Térkép azonnali frissítése ---
function frissitOsszesito() {
    let subtotal = parseInt(document.getElementById('summary-subtotal').dataset.value);
    
    // Szállítási díj és űrlap logika
    let isGls = document.getElementById('szall_gls').checked;
    let shipFee = isGls ? 1590 : 990;
    
    // UI frissítése a szállítási mód alapján
    let foxpostContainer = document.getElementById('foxpost_container');
    let szallInput = document.getElementById('form_szallcim');
    let szallLabel = document.getElementById('szallitasi_cim_label');

    if (isGls) {
        foxpostContainer.style.display = 'none';
        szallLabel.innerText = "Pontos szállítási cím";
        szallInput.readOnly = false;
        szallInput.placeholder = "Irányítószám, Város, Utca, Házszám";
        szallInput.style.backgroundColor = "#f8f9fa"; // Alapértelmezett háttér
        if (szallInput.value.includes("Foxpost automata")) {
            szallInput.value = ""; // Töröljük a Foxpost adatot, ha visszavált GLS-re
        }
    } else {
        foxpostContainer.style.display = 'block';
        szallLabel.innerText = "Kiválasztott Foxpost célpont";
        szallInput.readOnly = true;
        szallInput.placeholder = "Kérlek, válassz egy automatát a lenti térképről!";
        szallInput.style.backgroundColor = "#e9ecef"; // Szürke hátteret kap, hogy lássa: nem lehet beírni
        if (!szallInput.value.includes("Foxpost automata")) {
            szallInput.value = ""; // Töröljük a kézzel beírt GLS címet
        }
    }

    // Fizetési díj számolása
    let fizetesiMod = document.querySelector('input[name="fizetesi_mod"]:checked').value;
    let extraFee = (fizetesiMod === 'Utánvét') ? 490 : 0;
    
    // Megjelenítés frissítése
    document.getElementById('summary-shipping').innerText = shipFee.toLocaleString() + ' Ft';
    
    let extraRow = document.getElementById('extra-fee-row');
    if(extraFee > 0) {
        extraRow.style.setProperty('display', 'flex', 'important');
    } else {
        extraRow.style.setProperty('display', 'none', 'important');
    }
    
    // Végösszeg
    let total = subtotal + shipFee + extraFee;
    document.getElementById('summary-total').innerText = total.toLocaleString() + ' Ft';
}

// --- FOXPOST TÉRKÉP FIGYELÉSE ---
// Ez a kód figyeli, mikor kattint a vásárló a térképen
window.addEventListener('message', function(event) {
    // Csak a Foxpost üzeneteit fogadjuk el biztonsági okokból
    if (event.origin !== 'https://cdn.foxpost.hu') return; 
    
    try {
        let apt = JSON.parse(event.data);
        if (apt && apt.name) {
            // Összerakjuk a teljes címet, és beletesszük a zárolt dobozba
            let fullAddress = "Foxpost automata: " + apt.name + " (" + apt.zip + " " + apt.city + ", " + apt.address + ")";
            document.getElementById('form_szallcim').value = fullAddress;
            
            // Szép zöld értesítő megjelenítése
            document.getElementById('foxpost_selected_alert').classList.remove('d-none');
            document.getElementById('foxpost_selected_name').innerText = apt.name;
        }
    } catch (e) {
        console.error("Hiba történt az automata kiválasztásakor", e);
    }
});

// --- Végső áttekintő doboz generálása (4. lépés) ---
function generateSummary() {
    const szallitasiMod = document.querySelector('input[name="szallitasi_mod"]:checked').value;
    const fizetesiMod = document.querySelector('input[name="fizetesi_mod"]:checked').value;
    
    let szamlazasiCim = document.getElementById('form_szamcim').value.trim();
    if(szamlazasiCim === "") {
        szamlazasiCim = '<em class="text-muted">Megegyezik a szállítási címmel</em>';
    }
    
    const summary = `
        <div class="row g-3">
            <div class="col-sm-6">
                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Szállítási mód</small>
                <strong><i class="bi bi-truck me-1"></i> ${szallitasiMod}</strong>
            </div>
            <div class="col-sm-6">
                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Fizetési mód</small>
                <strong><i class="bi bi-wallet2 me-1"></i> ${fizetesiMod}</strong>
            </div>
            
            <div class="col-12 border-top pt-3 mt-3">
                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Vásárló adatai</small>
                <strong>${document.getElementById('form_nev').value}</strong><br>
                <span>${document.getElementById('form_telefon').value}</span> | <span>${document.getElementById('form_email').value}</span>
            </div>
            
            <div class="col-md-6 mt-3">
                <small class="text-muted d-block text-uppercase fw-bold mt-2" style="font-size: 0.7rem;">Célpont / Szállítási Cím</small>
                <span>${document.getElementById('form_szallcim').value}</span>
            </div>
            
            <div class="col-md-6 mt-3">
                <small class="text-muted d-block text-uppercase fw-bold mt-2" style="font-size: 0.7rem;">Számlázási Cím</small>
                <span>${szamlazasiCim}</span>
            </div>
        </div>
    `;
    document.getElementById('order-summary-box').innerHTML = summary;
}

// Az oldal betöltésekor lefuttatjuk az árszámolót és a beállításokat
document.addEventListener('DOMContentLoaded', frissitOsszesito);
</script>