<?php
// --- JAVÍTOTT TÖRLÉS LOGIKÁJA ---
// Most már biztosan érzékeli a form elküldését a rejtett mező miatt
if (isset($_POST['akcio_torles_vegleges'])) {
    $torol_id = (int)$_POST['torlendo_id'];
    
    // Töröljük a kapcsolatokat és magát az akciót
    mysqli_query($db, "DELETE FROM promotion_products WHERE promotion_id = $torol_id");
    mysqli_query($db, "DELETE FROM promotions WHERE id = $torol_id");
    
    echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=akciok_lista';</script>";
    exit;
}
?>

<!-- MODERN FELUGRÓ ABLAK (SWEETALERT2) DIZÁJN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function szepTorles(event, formElement) {
    event.preventDefault();
    Swal.fire({
        title: '<h4 class="fw-bold mb-0" style="color: var(--babylon-lila);">Biztosan törlöd?</h4>',
        html: '<p class="text-muted mt-2 mb-0">Visszavonhatatlanul törlöd ezt az akciót.<br>A termékek eredeti ára azonnal visszaáll.</p>',
        icon: 'warning',
        iconColor: '#e74c3c',
        background: '#ffffff',
        backdrop: `rgba(0,0,0,0.5)`,
        showCancelButton: true,
        confirmButtonText: '<i class="bi bi-trash-fill me-2"></i>Igen, törlöm',
        cancelButtonText: 'Mégse',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-4 shadow-lg border-0',
            confirmButton: 'btn btn-danger btn-lg rounded-pill px-4 ms-2 fw-bold shadow-sm',
            cancelButton: 'btn btn-light btn-lg rounded-pill px-4 text-dark border fw-bold shadow-sm'
        },
        buttonsStyling: false // Kikapcsoljuk az alap stílust, hogy a mi gombjaink érvényesüljenek
    }).then((result) => {
        if (result.isConfirmed) {
            formElement.submit();
        }
    });
}
</script>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);">
            <i class="bi bi-list-check me-2"></i>Aktív Akciók Kezelése
        </h3>
        <a href="index.php?oldal=admin&admin_aloldal=akciok" class="btn btn-sm btn-primary rounded-pill fw-bold px-3 py-2 shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Új Hozzáadása
        </a>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle border-top">
            <thead class="text-muted small text-uppercase bg-light">
                <tr>
                    <th class="ps-3 py-3">Akció neve</th>
                    <th class="py-3">Kedvezmény</th>
                    <th class="py-3">Érvényesség</th>
                    <th class="py-3">Státusz</th>
                    <th class="text-end pe-3 py-3">Művelet</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $akciok = mysqli_query($db, "SELECT * FROM promotions ORDER BY id DESC");
                while($a = mysqli_fetch_assoc($akciok)): 
                    
                    $most = date('Y-m-d H:i:s');
                    $statusz = ''; $jelveny = '';

                    if ($a['is_active'] == 0) {
                        $statusz = 'Inaktív'; $jelveny = 'bg-secondary';
                    } elseif ($a['end_date'] < $most) {
                        $statusz = 'Lejárt'; $jelveny = 'bg-warning text-dark shadow-sm';
                    } elseif ($a['start_date'] > $most) {
                        $statusz = 'Hamarosan'; $jelveny = 'bg-info text-dark shadow-sm';
                    } else {
                        $statusz = 'Aktív'; $jelveny = 'bg-success shadow-sm';
                    }
                ?>
                <tr>
                    <td class="ps-3 fw-bold"><?= htmlspecialchars($a['name']) ?></td>
                    <td><span class="text-danger fw-bold">-<?= $a['discount_percent'] ?>%</span></td>
                    <td class="small text-muted">
                        <?= date('Y.m.d H:i', strtotime($a['start_date'])) ?><br>
                        <?= date('Y.m.d H:i', strtotime($a['end_date'])) ?>
                    </td>
                    <td>
                        <span class="badge <?= $jelveny ?> rounded-pill px-3 py-2"><?= $statusz ?></span>
                    </td>
                    <td class="text-end pe-3">
                        <a href="index.php?oldal=admin&admin_aloldal=akcio_szerkeszt&id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill me-2 px-3 fw-bold" title="Szerkesztés">
                            Szerkesztés
                        </a>
                        
                        <!-- JAVÍTOTT TÖRLÉS FORM -->
                        <form method="POST" class="d-inline" onsubmit="szepTorles(event, this);">
                            <!-- EZ A REJTETT MEZŐ KELLETT A MŰKÖDÉSHEZ! -->
                            <input type="hidden" name="akcio_torles_vegleges" value="1">
                            <input type="hidden" name="torlendo_id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold" title="Törlés">
                                Törlés
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>