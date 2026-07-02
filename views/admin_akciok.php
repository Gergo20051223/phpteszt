<style>
/* Kis extra animáció a lenyíló nyílhoz */
.product-header[aria-expanded="true"] .bi-chevron-down {
    transform: rotate(180deg);
    transition: transform 0.3s;
}
.product-header[aria-expanded="false"] .bi-chevron-down {
    transition: transform 0.3s;
}
</style>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
    <h3 class="fw-bold mb-4" style="color: var(--babylon-lila);">
        <i class="bi bi-tags me-2"></i>Új Akció Létrehozása
    </h3>
    
    <form id="akcioForm">
        <!-- 1. Alapadatok -->
        <div class="row g-3">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold small text-muted">AKCIÓ NEVE</label>
                <input type="text" id="name" class="form-control rounded-pill bg-light border-0" required>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold small text-muted">KEDVEZMÉNY (%)</label>
                <input type="number" id="discount_percent" class="form-control rounded-pill bg-light border-0" required min="1" max="99">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold small text-muted">BADGE SZÖVEG</label>
                <input type="text" id="badge_text" class="form-control rounded-pill bg-light border-0" placeholder="Pl: NYÁRI AKCIÓ">
            </div>
        </div>

        <!-- 2. Dátumok -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-bold small text-muted">KEZDŐDÉS</label>
                <input type="datetime-local" id="start_date" class="form-control rounded-pill bg-light border-0" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold small text-muted">LEJÁRAT</label>
                <input type="datetime-local" id="end_date" class="form-control rounded-pill bg-light border-0" required>
            </div>
        </div>

        <h5 class="fw-bold mt-4 mb-3">Termékek és variációk kijelölése</h5>
        
        <!-- 3. SZŰRŐK ÉS KERESŐ -->
        <div class="row g-2 mb-3">
            <!-- Név szerinti keresés -->
            <div class="col-md-12 mb-2 d-flex justify-content-between align-items-center">
                <input type="text" id="productSearch" class="form-control rounded-pill bg-light border-0 w-75 filter-input" placeholder="🔍 Keresés név szerint...">
                <div class="form-check ms-3">
                    <input class="form-check-input" type="checkbox" id="selectAll">
                    <label class="form-check-label fw-bold text-primary" for="selectAll" style="cursor: pointer;">
                        Láthatóak kijelölése
                    </label>
                </div>
            </div>
            
            <!-- Dinamikus Szűrők -->
            <div class="col-md-4">
                <select id="filterType" class="form-select rounded-pill bg-light border-0 filter-input">
                    <option value="">Mindegyik típus</option>
                    <option value="fiú">Fiú</option>
                    <option value="lány">Lány</option>
                    <option value="unisex">Unisex</option>
                </select>
            </div>
            <div class="col-md-4">
                <select id="filterColor" class="form-select rounded-pill bg-light border-0 filter-input">
                    <option value="">Összes szín</option>
                    <?php
                    // Létező színek kigyűjtése
                    $szinek_q = mysqli_query($db, "SELECT DISTINCT szin FROM termek_variaciok WHERE szin IS NOT NULL AND szin != '' ORDER BY szin");
                    while($sz = mysqli_fetch_assoc($szinek_q)): ?>
                        <option value="<?= strtolower($sz['szin']) ?>"><?= $sz['szin'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select id="filterSize" class="form-select rounded-pill bg-light border-0 filter-input">
                    <option value="">Összes méret</option>
                    <?php
                    // Létező méretek kigyűjtése
                    $meretek_q = mysqli_query($db, "SELECT DISTINCT meret FROM termek_variaciok WHERE meret IS NOT NULL AND meret != '' ORDER BY meret");
                    while($m = mysqli_fetch_assoc($meretek_q)): ?>
                        <option value="<?= strtolower($m['meret']) ?>"><?= $m['meret'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <!-- Termék lista -->
        <div id="productList" style="max-height: 500px; overflow-y: auto; padding-right: 5px;">
            <?php
            $termekek = mysqli_query($db, "SELECT * FROM termekek");
            while($t = mysqli_fetch_assoc($termekek)): 
                
                $kep = !empty($t['kep']) ? $t['kep'] : 'no-image.jpg'; 
                
                // === TÍPUS OSZLOP BEÁLLÍTÁSA ===
                // Ha a termekek táblában a fiú/lány adat a "kategoria" oszlopban van, akkor ez jó.
                // Ha pl. "tipus" vagy "nem" a neve, akkor itt írd át: $t['tipus'] vagy $t['nem']
                $tipus = isset($t['kategoria']) ? strtolower($t['kategoria']) : ''; 

                // Variációk lekérdezése és a színek/méretek összegyűjtése a szűrőhöz
                $var_query = mysqli_query($db, "SELECT * FROM termek_variaciok WHERE termek_id = " . $t['id']);
                $variaciok = [];
                $elheto_szinek = [];
                $elheto_meretek = [];
                
                if($var_query) {
                    while($v = mysqli_fetch_assoc($var_query)) {
                        $variaciok[] = $v;
                        $elheto_szinek[] = strtolower($v['szin']);
                        $elheto_meretek[] = strtolower($v['meret']);
                    }
                }
                $var_count = count($variaciok);
                
                // Ezeket a rejtett (data) attribútumokat fogja nézni a JavaScript szűrő
                $szinek_str = implode(',', array_unique($elheto_szinek));
                $meretek_str = implode(',', array_unique($elheto_meretek));
            ?>
                <!-- DATA attribútumok hozzáadva a div-hez a szűréshez -->
                <div class="mb-3 bg-white rounded-4 shadow-sm border product-item overflow-hidden"
                     data-nev="<?= strtolower($t['nev']) ?>"
                     data-tipus="<?= $tipus ?>"
                     data-szinek="<?= $szinek_str ?>"
                     data-meretek="<?= $meretek_str ?>">
                    
                    <!-- Fő termék sor -->
                    <div class="d-flex justify-content-between align-items-center p-3 product-header" 
                         style="cursor: pointer;" 
                         data-bs-toggle="collapse" 
                         data-bs-target="#collapse_<?= $t['id'] ?>" 
                         aria-expanded="false">
                        
                        <!-- Bal oldal -->
                        <div class="d-flex align-items-center" onclick="event.stopPropagation();">
                            <input type="checkbox" class="form-check-input me-3 product-check mt-0" style="width: 1.2rem; height: 1.2rem;" value="<?= $t['id'] ?>" id="t_<?= $t['id'] ?>">
                            <img src="/img/<?= $kep ?>" class="rounded me-3 border" style="width: 50px; height: 50px; object-fit: cover;" alt="Kép">
                            <label for="t_<?= $t['id'] ?>" class="fw-bold product-name mb-0 fs-5" style="cursor: pointer;">
                                <?= $t['nev'] ?>
                            </label>
                        </div>

                        <!-- Jobb oldal -->
                        <div class="d-flex align-items-center">
                            <?php if ($var_count > 0): ?>
                                <span class="badge bg-secondary rounded-pill me-3 px-3 py-2 text-white">
                                    <?= $var_count ?> db variáció
                                </span>
                                <i class="bi bi-chevron-down fs-5 text-muted"></i>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Variációk (Lenyíló) -->
                    <?php if ($var_count > 0): ?>
                        <div class="collapse bg-light border-top" id="collapse_<?= $t['id'] ?>">
                            <div class="p-4 d-flex flex-wrap gap-2">
                                <?php foreach($variaciok as $v): ?>
                                    <div class="form-check form-check-inline bg-white border rounded px-3 py-2 mb-0 shadow-sm d-flex align-items-center">
                                        <input class="form-check-input variation-check var-of-<?= $t['id'] ?> mt-0 me-2" type="checkbox" 
                                               value="<?= $v['id'] ?>" data-termek-id="<?= $t['id'] ?>" id="v_<?= $v['id'] ?>">
                                        <label class="form-check-label fw-bold text-secondary mb-0" for="v_<?= $v['id'] ?>" style="cursor: pointer; font-size: 0.9rem;">
                                            <?= $v['szin'] ?> - <?= $v['meret'] ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            <?php endwhile; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm mt-4">
            Akció Mentése
        </button>
    </form>
</div>

<script>
// 1. KOMPLEX SZŰRŐ LOGIKA (Név, Típus, Szín, Méret)
function applyFilters() {
    let searchText = document.getElementById('productSearch').value.toLowerCase();
    let filterType = document.getElementById('filterType').value.toLowerCase();
    let filterColor = document.getElementById('filterColor').value.toLowerCase();
    let filterSize = document.getElementById('filterSize').value.toLowerCase();

    document.querySelectorAll('.product-item').forEach(item => {
        let pName = item.getAttribute('data-nev');
        let pType = item.getAttribute('data-tipus');
        let pColors = item.getAttribute('data-szinek');
        let pSizes = item.getAttribute('data-meretek');

        let matchText = pName.includes(searchText);
        let matchType = filterType === '' || pType.includes(filterType);
        
        // Ha van kiválasztott szín/méret, akkor meg kell lennie a termék attribútumaiban (vesszővel elválasztva vannak)
        let matchColor = filterColor === '' || pColors.split(',').includes(filterColor);
        let matchSize = filterSize === '' || pSizes.split(',').includes(filterSize);

        // Csak akkor mutatjuk, ha MINDEN beállított szűrőnek megfelel
        if (matchText && matchType && matchColor && matchSize) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

// Rácsatlakoztatjuk a szűrő funkciót az összes input/select mezőre
document.querySelectorAll('.filter-input').forEach(input => {
    input.addEventListener('input', applyFilters); // A keyup és change helyett az input mindkettőt lefedi
});

// 2. Összes kijelölése / törlése (CSAK A SZŰRÉS UTÁN LÁTHATÓAKAT JELÖLI KI)
document.getElementById('selectAll').addEventListener('change', function() {
    let isChecked = this.checked;
    document.querySelectorAll('.product-item').forEach(item => {
        if(item.style.display !== 'none') {
            item.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                cb.checked = isChecked;
            });
        }
    });
});

// 3. Fő termék kijelölésekor az összes variáció kijelölése
document.querySelectorAll('.product-check').forEach(mainCb => {
    mainCb.addEventListener('change', function() {
        let termekId = this.value;
        let isChecked = this.checked;
        document.querySelectorAll('.var-of-' + termekId).forEach(varCb => {
            varCb.checked = isChecked;
        });
    });
});

// 4. Mentés
document.getElementById('akcioForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let selectedProducts = [];
    
    document.querySelectorAll('.product-item').forEach(item => {
        let mainCb = item.querySelector('.product-check');
        let termekId = mainCb.value;
        let checkedVariations = item.querySelectorAll('.variation-check:checked');
        let allVariations = item.querySelectorAll('.variation-check');
        
        if (checkedVariations.length > 0) {
            checkedVariations.forEach(vCb => {
                selectedProducts.push({ termek_id: termekId, variacio_id: vCb.value });
            });
        } else if (mainCb.checked && allVariations.length === 0) {
            selectedProducts.push({ termek_id: termekId, variacio_id: null });
        } else if (mainCb.checked && allVariations.length > 0) {
             selectedProducts.push({ termek_id: termekId, variacio_id: null });
        }
    });

    if (selectedProducts.length === 0) {
        alert("Kérlek jelölj ki legalább egy terméket vagy variációt!");
        return;
    }

    const data = {
        name: document.getElementById('name').value,
        discount_percent: parseInt(document.getElementById('discount_percent').value),
        start_date: document.getElementById('start_date').value,
        end_date: document.getElementById('end_date').value,
        badge_text: document.getElementById('badge_text').value,
        is_active: 1, // <--- EZ LETT HOZZÁADVA, MOSTANTÓL AUTOMATIKUSAN AKTÍV AZ AKCIÓ!
        products: selectedProducts
    };

    fetch('api/create_promotion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if(result.success) {
            alert('Sikeresen mentve!');
            location.reload();
        } else {
            alert('Hiba: ' + result.message);
        }
    })
    .catch(err => alert('Rendszerhiba történt! Kérlek ellenőrizd a konzolt (F12).'));
});
</script>