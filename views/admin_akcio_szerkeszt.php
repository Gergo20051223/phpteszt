<?php
$akcio_id = (int)$_GET['id'];

// =========================================================
// MENTÉS LOGIKÁJA (STABIL PHP)
// =========================================================
if (isset($_POST['szerkesztes_mentve'])) {
    $name = mysqli_real_escape_string($db, $_POST['name']);
    $discount = (int)$_POST['discount_percent'];
    $start = mysqli_real_escape_string($db, $_POST['start_date']);
    $end = mysqli_real_escape_string($db, $_POST['end_date']);
    $badge = mysqli_real_escape_string($db, $_POST['badge_text']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $update_q = "UPDATE promotions SET name='$name', discount_percent=$discount, start_date='$start', end_date='$end', badge_text='$badge', is_active=$is_active WHERE id=$akcio_id";
    
    if (mysqli_query($db, $update_q)) {
        mysqli_query($db, "DELETE FROM promotion_products WHERE promotion_id = $akcio_id");
        
        $termekek_json = json_decode($_POST['hidden_products'], true);
        if (is_array($termekek_json)) {
            foreach ($termekek_json as $p) {
                $t_id = (int)$p['termek_id'];
                $v_id = $p['variacio_id'] ? (int)$p['variacio_id'] : 'NULL';
                mysqli_query($db, "INSERT INTO promotion_products (promotion_id, termek_id, variacio_id) VALUES ($akcio_id, $t_id, $v_id)");
            }
        }
        
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Sikeres mentés!',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false,
                    customClass: { popup: 'rounded-4 shadow-lg border-0' }
                }).then(() => {
                    window.location.href = 'index.php?oldal=admin&admin_aloldal=akciok_lista';
                });
            });
        </script>";
    } else {
        echo "<div class='alert alert-danger'>Hiba az adatbázis frissítésekor: " . mysqli_error($db) . "</div>";
    }
}
// =========================================================

$akcio_query = mysqli_query($db, "SELECT * FROM promotions WHERE id = $akcio_id");
if (!$akcio_query || mysqli_num_rows($akcio_query) == 0) {
    echo "<div class='alert alert-danger rounded-4 shadow-sm'>A keresett akció nem található!</div>";
    return;
}
$akcio = mysqli_fetch_assoc($akcio_query);

$kivalasztott_termekek = [];
$kivalasztott_variaciok = [];
$kapcs_q = mysqli_query($db, "SELECT termek_id, variacio_id FROM promotion_products WHERE promotion_id = $akcio_id");
while($k = mysqli_fetch_assoc($kapcs_q)) {
    if ($k['variacio_id'] == null) {
        $kivalasztott_termekek[] = $k['termek_id'];
    } else {
        $kivalasztott_variaciok[] = $k['variacio_id'];
    }
}

$start_val = date('Y-m-d\TH:i', strtotime($akcio['start_date']));
$end_val = date('Y-m-d\TH:i', strtotime($akcio['end_date']));
?>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);">
            <i class="bi bi-pencil-square me-2"></i>Akció Szerkesztése
        </h3>
        <a href="index.php?oldal=admin&admin_aloldal=akciok_lista" class="btn btn-outline-secondary rounded-pill fw-bold">Vissza a listához</a>
    </div>
    
    <form method="POST" id="szerkesztForm">
        <input type="hidden" name="szerkesztes_mentve" value="1">
        <input type="hidden" name="hidden_products" id="hidden_products" value="">

        <div class="form-check form-switch mb-4 p-3 bg-light rounded-4 border d-flex align-items-center">
            <input class="form-check-input mt-0 me-3" type="checkbox" name="is_active" id="is_active" <?= $akcio['is_active'] ? 'checked' : '' ?> style="transform: scale(1.5); cursor: pointer;">
            <label class="form-check-label fw-bold text-primary" for="is_active" style="cursor: pointer;">
                Akció engedélyezése (Látható a webshopban)
            </label>
        </div>

        <div class="row g-3">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold small text-muted">AKCIÓ NEVE</label>
                <input type="text" name="name" id="name" class="form-control rounded-pill bg-light border-0 py-2 px-3" value="<?= htmlspecialchars($akcio['name']) ?>" required>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold small text-muted">KEDVEZMÉNY (%)</label>
                <input type="number" name="discount_percent" id="discount_percent" class="form-control rounded-pill bg-light border-0 py-2 px-3 fw-bold text-danger" value="<?= $akcio['discount_percent'] ?>" required min="1" max="99">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label fw-bold small text-muted">BADGE SZÖVEG</label>
                <input type="text" name="badge_text" id="badge_text" class="form-control rounded-pill bg-light border-0 py-2 px-3" value="<?= htmlspecialchars($akcio['badge_text']) ?>">
            </div>
        </div>

        <div class="row g-3 mb-5">
            <div class="col-md-6">
                <label class="form-label fw-bold small text-muted">KEZDŐDÉS DÁTUMA</label>
                <input type="datetime-local" name="start_date" id="start_date" class="form-control rounded-pill bg-light border-0 py-2 px-3" value="<?= $start_val ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold small text-muted">LEJÁRAT DÁTUMA</label>
                <input type="datetime-local" name="end_date" id="end_date" class="form-control rounded-pill bg-light border-0 py-2 px-3" value="<?= $end_val ?>" required>
            </div>
        </div>

        <h5 class="fw-bold mb-3 border-bottom pb-2">Jelöld ki az akciós termékeket</h5>
        
        <!-- Keresőmező -->
        <div class="row g-2 mb-3">
            <div class="col-md-12 mb-2 d-flex justify-content-between align-items-center">
                <input type="text" id="productSearch" class="form-control rounded-pill bg-light border-0 w-75 filter-input" placeholder="🔍 Keresés név szerint...">
                <div class="form-check ms-3">
                    <input class="form-check-input mt-1" type="checkbox" id="selectAll" style="transform: scale(1.3); cursor:pointer;">
                    <label class="form-check-label fw-bold text-primary ms-1" for="selectAll" style="cursor: pointer;">
                        Láthatóak kijelölése
                    </label>
                </div>
            </div>
        </div>

        <!-- Szép terméklista képekkel -->
        <div id="productList" class="mb-4 p-2" style="max-height: 500px; overflow-y: auto;">
            <?php
            $termekek = mysqli_query($db, "SELECT * FROM termekek ORDER BY nev ASC");
            while($t = mysqli_fetch_assoc($termekek)): 
                $is_main_checked = in_array($t['id'], $kivalasztott_termekek);
                $kep = !empty($t['kep']) ? $t['kep'] : 'no-image.jpg'; 
                $elso_kep = explode(',', $kep)[0];

                $var_query = @mysqli_query($db, "SELECT * FROM termek_variaciok WHERE termek_id = " . $t['id']);
                $variaciok = [];
                if($var_query) {
                    while($v = mysqli_fetch_assoc($var_query)) {
                        $variaciok[] = $v;
                    }
                }
                $var_count = count($variaciok);
            ?>
                <div class="mb-3 bg-white rounded-4 shadow-sm border product-item overflow-hidden" data-nev="<?= strtolower($t['nev']) ?>">
                    <div class="d-flex justify-content-between align-items-center p-3 product-header" style="cursor: pointer;" <?= $var_count > 0 ? 'data-bs-toggle="collapse" data-bs-target="#collapse_'.$t['id'].'"' : '' ?>>
                        
                        <div class="d-flex align-items-center" onclick="event.stopPropagation();">
                            <input type="checkbox" class="form-check-input mt-0 me-3 product-check" style="transform: scale(1.3); cursor:pointer;" value="<?= $t['id'] ?>" id="t_<?= $t['id'] ?>" <?= $is_main_checked ? 'checked' : '' ?>>
                            <img src="img/<?= $elso_kep ?>" class="rounded me-3 border shadow-sm" style="width: 50px; height: 50px; object-fit: cover;" alt="Kép">
                            <label class="fw-bold m-0 fs-5" for="t_<?= $t['id'] ?>" style="cursor:pointer;"><?= htmlspecialchars($t['nev']) ?></label>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <?php if ($var_count > 0): ?>
                                <span class="badge bg-secondary rounded-pill me-3 px-3 py-2 text-white"><?= $var_count ?> db variáció</span>
                                <i class="bi bi-chevron-down fs-5 text-muted"></i>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($var_count > 0): ?>
                        <div class="collapse bg-light border-top" id="collapse_<?= $t['id'] ?>">
                            <div class="p-4 d-flex flex-wrap gap-2">
                                <?php foreach($variaciok as $v): 
                                    $is_var_checked = ($is_main_checked || in_array($v['id'], $kivalasztott_variaciok));
                                ?>
                                    <div class="form-check form-check-inline bg-white border rounded px-3 py-2 mb-0 shadow-sm d-flex align-items-center">
                                        <input class="form-check-input variation-check var-of-<?= $t['id'] ?> mt-0 me-2" type="checkbox" value="<?= $v['id'] ?>" data-termek-id="<?= $t['id'] ?>" id="v_<?= $v['id'] ?>" <?= $is_var_checked ? 'checked' : '' ?>>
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

        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow mt-2 py-3 text-uppercase">
            <i class="bi bi-save2-fill me-2"></i> Módosítások Mentése
        </button>
    </form>
</div>

<script>
// Kereső funkció
document.getElementById('productSearch').addEventListener('input', function() {
    let searchText = this.value.toLowerCase();
    document.querySelectorAll('.product-item').forEach(item => {
        let pName = item.getAttribute('data-nev');
        if (pName.includes(searchText)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
});

// Mindet kijelöl gomb
document.getElementById('selectAll').addEventListener('change', function() {
    let isChecked = this.checked;
    document.querySelectorAll('.product-item').forEach(item => {
        if(item.style.display !== 'none') { 
            item.querySelectorAll('input[type="checkbox"]').forEach(cb => { cb.checked = isChecked; }); 
        }
    });
});

// Fő checkbox kijelöli a variációkat is
document.querySelectorAll('.product-check').forEach(mainCb => {
    mainCb.addEventListener('change', function() {
        let termekId = this.value; 
        let isChecked = this.checked;
        document.querySelectorAll('.var-of-' + termekId).forEach(varCb => { varCb.checked = isChecked; });
    });
});

// Mentés gomb logikája
document.getElementById('szerkesztForm').addEventListener('submit', function(e) {
    let selectedProducts = [];
    
    document.querySelectorAll('.product-item').forEach(item => {
        let mainCb = item.querySelector('.product-check');
        let termekId = mainCb.value;
        let checkedVariations = item.querySelectorAll('.variation-check:checked');
        let allVariations = item.querySelectorAll('.variation-check');
        
        if (checkedVariations.length > 0) {
            checkedVariations.forEach(vCb => { selectedProducts.push({ termek_id: termekId, variacio_id: vCb.value }); });
        } else if (mainCb.checked) {
            selectedProducts.push({ termek_id: termekId, variacio_id: null });
        }
    });

    if (selectedProducts.length === 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Hiba',
            text: 'Kérlek jelölj ki legalább egy terméket!',
            customClass: { popup: 'rounded-4 shadow-lg border-0', confirmButton: 'btn btn-primary rounded-pill px-4' },
            buttonsStyling: false
        });
        return;
    }

    document.getElementById('hidden_products').value = JSON.stringify(selectedProducts);
});
</script>