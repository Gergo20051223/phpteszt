<?php
// Ez a fájl: views/admin_rendeles_mutat.php
if (!isset($_GET['id'])) { echo "Nincs megadva rendelés ID!"; return; }

$r_id = (int)$_GET['id'];
if (isset($_POST['statusz_frissites'])) {
    $uj_statusz = mysqli_real_escape_string($db, $_POST['uj_statusz']);
    @mysqli_query($db, "UPDATE rendelesek SET statusz='$uj_statusz' WHERE id=$r_id");
    echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=rendeles_mutat&id=$r_id';</script>";
    exit;
}

$r_query = @mysqli_query($db, "SELECT * FROM rendelesek WHERE id=$r_id");
$rendeles = @mysqli_fetch_assoc($r_query);

if($rendeles): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);"><i class="bi bi-receipt me-2"></i>Rendelés #<?= $r_id ?></h3>
            <a href="index.php?oldal=admin&admin_aloldal=rendelesek" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold">Vissza a listához</a>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-4 h-100">
                    <h6 class="fw-bold text-muted mb-3"><i class="bi bi-person me-2"></i>VÁSÁRLÓ ADATAI</h6>
                    <p class="mb-1"><strong>Név:</strong> <?= isset($rendeles['nev']) ? htmlspecialchars($rendeles['nev']) : 'N/A' ?></p>
                    <p class="mb-1"><strong>Email:</strong> <?= isset($rendeles['email']) ? htmlspecialchars($rendeles['email']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-4 h-100">
                    <h6 class="fw-bold text-muted mb-3"><i class="bi bi-truck me-2"></i>SZÁLLÍTÁS</h6>
                    <p class="mb-1"><?= isset($rendeles['szallitasi_cim']) ? htmlspecialchars($rendeles['szallitasi_cim']) : 'N/A' ?></p>
                </div>
            </div>
        </div>
        
        <div class="mt-4 p-3 bg-white border rounded-4 shadow-sm">
            <form method="POST" class="d-flex gap-2">
                <select name="uj_statusz" class="form-select rounded-pill">
                    <option value="Új" <?= ($rendeles['statusz'] ?? '') == 'Új' ? 'selected' : '' ?>>Új</option>
                    <option value="Feldolgozás alatt" <?= ($rendeles['statusz'] ?? '') == 'Feldolgozás alatt' ? 'selected' : '' ?>>Feldolgozás alatt</option>
                    <option value="Teljesítve" <?= ($rendeles['statusz'] ?? '') == 'Teljesítve' ? 'selected' : '' ?>>Teljesítve</option>
                </select>
                <button type="submit" name="statusz_frissites" class="btn btn-primary rounded-pill">Mentés</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-danger">Nem található rendelés!</div>
<?php endif; ?>