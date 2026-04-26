<?php
// Adatbázis kapcsolat megkeresése
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

// Legfrissebb 4 termék lekérése
$sql_friss = "SELECT * FROM termekek ORDER BY id DESC LIMIT 4";
$friss_termekek = mysqli_query($db_kapcsolat, $sql_friss);
?>

<div class="container mt-4 mb-5">
    <div class="p-4 p-md-5 mb-5 rounded-5 text-center text-white position-relative overflow-hidden" 
         style="background: linear-gradient(135deg, var(--babylon-lila), var(--babylon-rozsaszin)); box-shadow: 0 10px 30px rgba(113, 34, 117, 0.2);">
        
        <div class="position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-image: url('https://www.transparenttextures.com/patterns/cubes.png');"></div>

        <div class="position-relative z-1">
            <i class="bi bi-stars fs-1 mb-2 d-block text-warning"></i>
            <h1 class="display-3 fw-bold mb-0">Babylon</h1>
            <h2 class="h4 fw-normal mb-4 text-uppercase tracking-widest" style="letter-spacing: 2px; opacity: 0.9;">Gyermek és Tini ruházat</h2>
            <p class="lead mb-4 fw-normal mx-auto" style="max-width: 700px;">
                Minőségi gyermek és tini divat Mátészalka szívében. Találd meg nálunk a legstílusosabb darabokat minden korosztálynak!
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="index.php?oldal=termekek" class="btn btn-light btn-lg rounded-pill px-5 py-3 fw-bold shadow-sm" style="color: var(--babylon-lila);">
                    Vásárlás most <i class="bi bi-bag-heart ms-2"></i>
                </a>
            </div>
        </div>
    </div>

    <div id="ujdonsagok" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4 px-2">
            <h2 class="fw-bold m-0 text-dark">
                <span style="color: var(--babylon-lila);">Legújabb</span> 
                <span style="color: var(--babylon-rozsaszin);">termékeink</span>
            </h2>
            <a href="index.php?oldal=termekek" class="text-primary fw-bold text-decoration-none">
                Minden termék <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php if ($friss_termekek && mysqli_num_rows($friss_termekek) > 0): ?>
                <?php while ($termek = mysqli_fetch_assoc($friss_termekek)): 
                    // Első kép kinyerése a vesszővel elválasztott listából
                    $kepek = explode(',', $termek['kep']);
                    $megjelenitett_kep = trim($kepek[0]);
                ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white transition-up d-flex flex-column">
                            
                            <div class="p-3 bg-white d-flex align-items-center justify-content-center" style="height: 250px;">
                                <img src="img/<?= htmlspecialchars($megjelenitett_kep) ?>" 
                                     alt="<?= htmlspecialchars($termek['nev']) ?>"
                                     style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>

                            <div class="card-body p-3 d-flex flex-column">
                                <h6 class="fw-bold mb-1 text-truncate" title="<?= htmlspecialchars($termek['nev']) ?>">
                                    <?= htmlspecialchars($termek['nev']) ?>
                                </h6>
                                <p class="text-primary fw-bold mb-3">
                                    <?= number_format($termek['ar'], 0, ',', ' ') ?> Ft
                                </p>
                                
                                <a href="index.php?oldal=termek_adatlap&id=<?= $termek['id'] ?>" class="btn btn-outline-primary btn-sm w-100 rounded-pill fw-bold mt-auto py-2">
                                    Megtekintés
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Hamarosan érkeznek az új termékek!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-6">
            <div class="p-4 rounded-5 bg-white shadow-sm h-100 d-flex align-items-center border-start border-5" style="border-color: var(--babylon-lila) !important;">
                <div class="me-4 text-center" style="min-width: 50px;">
                    <i class="bi bi-geo-alt-fill fs-1" style="color: var(--babylon-lila);"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1">Hol találsz meg minket?</h5>
                    <p class="text-muted mb-0 small">4700 Mátészalka, Hősök tere 2.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-4 rounded-5 bg-white shadow-sm h-100 d-flex align-items-center border-start border-5" style="border-color: var(--babylon-rozsaszin) !important;">
                <div class="me-4 text-center" style="min-width: 50px;">
                    <i class="bi bi-clock-fill fs-1" style="color: var(--babylon-rozsaszin);"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1">Nyitvatartás</h5>
                    <p class="text-muted mb-0 small">Hétfő - Péntek: 09:00 - 17:00 | Szombat: 08:00 - 12:00</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .transition-up {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        will-change: transform;
    }
    .transition-up:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(113, 34, 117, 0.15) !important;
    }
    /* Biztosítjuk, hogy a hosszú nevek ne rontsák el a magasságot */
    .text-truncate {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>