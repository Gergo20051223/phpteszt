<div class="card p-4 shadow-sm border-0 rounded-4 bg-white">
    <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);">
        <i class="bi bi-upc-scan me-2"></i>Pénztár Beolvasó
    </h3>
    
    <form onsubmit="beolvasas(event)" class="mb-4">
        <div class="input-group input-group-lg shadow-sm rounded-pill overflow-hidden border">
            <span class="input-group-text bg-white border-0"><i class="bi bi-upc"></i></span>
            <input type="text" id="barcodeBevitel" placeholder="Csippantsd ide a vonalkódot..." autofocus class="form-control border-0 bg-light">
            <button class="btn btn-primary px-4 fw-bold" type="submit">Hozzáad</button>
        </div>
    </form>
    
    <div class="table-responsive mb-4">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Termék (Név, Szín, Méret)</th>
                    <th>Egységár</th>
                    <th class="text-center">Mennyiség</th>
                    <th>Összesen</th>
                    <th class="text-end">Törlés</th>
                </tr>
            </thead>
            <tbody id="penztarKosarTorzs">
                </tbody>
        </table>
    </div>
    
    <hr class="opacity-25">
    
    <div class="d-flex justify-content-between align-items-center mt-3">
        <h3 class="mb-0 fw-bold text-dark">Végösszeg: <span id="kosarVegosszeg" style="color: var(--babylon-rozsaszin);">0 Ft</span></h3>
        <button onclick="fizetes()" class="btn btn-success btn-lg rounded-pill fw-bold px-5 shadow">
            <i class="bi bi-check-circle-fill me-2"></i>Fizetés (Készlet levonása)
        </button>
    </div>
</div>

<script>
// --- VÁLTOZÓK A VISSZAVONÁS KÖVETÉSÉHEZ ---
let fizetesFolyamatban = false;
let fizetesTimer;

window.addEventListener('DOMContentLoaded', () => {
    fetch('/penztar_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'akcio='
    }).then(r => r.text()).then(szoveg => {
        try { frissites(JSON.parse(szoveg)); } 
        catch(e) { console.error("Hiba betöltéskor:", szoveg); }
    });
});

function frissites(adat) {
    if(adat && adat.success) {
        document.getElementById('penztarKosarTorzs').innerHTML = adat.html;
        document.getElementById('kosarVegosszeg').innerText = adat.vegosszeg;
    }
}

function beolvasas(e) {
    e.preventDefault();
    
    // Ha épp számol vissza a fizetés, ne engedjünk újat becsippantani!
    if (fizetesFolyamatban) {
        mutatElegansUzenet("Várd meg a fizetés befejezését, vagy vond vissza!", "warning");
        return;
    }
    
    let bevitel = document.getElementById('barcodeBevitel');
    let val = bevitel.value.trim();
    
    val = val.replace(/ö/gi, '0'); // Magyar billentyűzet javítás
    
    if(val === "") return;
    
    fetch('/penztar_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'akcio=hozzaad&barcode=' + encodeURIComponent(val)
    })
    .then(r => r.text())
    .then(szoveg => { 
        try {
            let adat = JSON.parse(szoveg);
            bevitel.value = ""; 
            frissites(adat); 
        } catch(hiba) {
            mutatElegansUzenet("🚨 Szerver hiba történt a beolvasáskor!", "danger");
        }
    });
}

function torolTetel(id) {
    if (fizetesFolyamatban) return; // Ne lehessen törölni, amíg a fizetés mentése ketyeg
    fetch('/penztar_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'akcio=torol&id=' + id
    }).then(r => r.json()).then(frissites);
}

// ==========================================
// ÚJ, VISSZAVONHATÓ FIZETÉS LOGIKA (3 MÁSODPERC)
// ==========================================

function fizetes() {
    let vegosszeg = document.getElementById('kosarVegosszeg').innerText;
    if(vegosszeg === "0 Ft") { 
        mutatElegansUzenet("A kosár üres, nincs mit eladni!", "warning"); 
        return; 
    }
    
    if (fizetesFolyamatban) return; // Ha már egyszer rányomott, ne induljon el mégegyszer
    
    // 1. Lezárjuk a csippantót, amíg az időzítő ketyeg
    fizetesFolyamatban = true;
    document.getElementById('barcodeBevitel').disabled = true;
    
    // 2. Megjelenítjük a visszaszámlálós ablakot
    mutatVisszavonasAblak();
    
    // 3. Elindítjuk az időzítőt (3 MÁSODPERC = 3000 ms)
    fizetesTimer = setTimeout(() => {
        // Ha letelik a 3mp, véglegesítjük a fizetést a szerveren
        veglegesFizetes();
    }, 3000);
}

function mutatVisszavonasAblak() {
    let regi = document.getElementById('visszavonasToast');
    if (regi) regi.remove();
    
    let toast = document.createElement('div');
    toast.id = 'visszavonasToast';
    toast.className = `shadow-lg bg-white p-3 border-0`;
    toast.style.position = 'fixed';
    toast.style.top = '25px';
    toast.style.right = '25px';
    toast.style.zIndex = '9999';
    toast.style.borderRadius = '15px';
    toast.style.width = '350px';
    toast.style.borderLeft = '6px solid var(--babylon-rozsaszin, #e63380)'; 
    
    toast.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold text-dark fs-6">
                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                Mentés folyamatban...
            </span>
            <button onclick="visszavonas()" class="btn btn-sm btn-danger rounded-pill fw-bold px-3 shadow-sm">Mégse</button>
        </div>
        <div class="progress mt-3" style="height: 6px; border-radius: 10px; background-color: #f0f0f0;">
            <div id="visszavonasCsik" class="progress-bar bg-danger" style="width: 100%; transition: width 3s linear;"></div>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Egy pici késleltetés a CSS animáció beindításához
    setTimeout(() => {
        document.getElementById('visszavonasCsik').style.width = '0%';
    }, 50);
}

function visszavonas() {
    // 1. Megállítjuk az időzítőt (így NEM küldi el a fizetést a szervernek)
    clearTimeout(fizetesTimer);
    
    // 2. Feloldjuk a csippantót
    fizetesFolyamatban = false;
    document.getElementById('barcodeBevitel').disabled = false;
    document.getElementById('barcodeBevitel').focus();
    
    // 3. Eltüntetjük az ablakot
    let toast = document.getElementById('visszavonasToast');
    if (toast) toast.remove();
    
    mutatElegansUzenet("Fizetés visszavonva! A tételek a kosárban maradtak.", "info");
}

function veglegesFizetes() {
    // Ez a kód csak akkor fut le, ha letelt a 3 másodperc
    fetch('/penztar_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'akcio=fizetes'
    }).then(r => r.json()).then(adat => {
        frissites(adat);
        
        // Feloldjuk a csippantót a következő vevőnek
        fizetesFolyamatban = false;
        document.getElementById('barcodeBevitel').disabled = false;
        document.getElementById('barcodeBevitel').focus();
        
        // Eltüntetjük a visszaszámlálót
        let toast = document.getElementById('visszavonasToast');
        if (toast) toast.remove();
        
        // Zöld, sikeres üzenet
        mutatElegansUzenet("Fizetés véglegesítve! A készlet levonva.", "success");
    });
}

// ==========================================
// ALAP TOAST ÜZENET (MAGÁTÓL ELTŰNŐ)
// ==========================================
function mutatElegansUzenet(szoveg, tipus) {
    let toast = document.createElement('div');
    
    toast.className = `alert alert-${tipus} shadow-lg fw-bold border-0`;
    toast.style.position = 'fixed';
    toast.style.top = '25px';
    toast.style.right = '25px';
    toast.style.zIndex = '9999';
    toast.style.borderRadius = '15px';
    toast.style.transition = 'all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
    toast.style.transform = 'translateY(-50px)';
    toast.style.opacity = '0';
    
    let ikon = tipus === 'success' ? '<i class="bi bi-check-circle-fill me-2 fs-4"></i>' : 
              (tipus === 'info' ? '<i class="bi bi-arrow-counterclockwise me-2 fs-4"></i>' : '<i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>');
              
    toast.innerHTML = `<div class="d-flex align-items-center">${ikon} <span class="fs-5">${szoveg}</span></div>`;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
    }, 10);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 400); 
    }, 3000);
}
</script>