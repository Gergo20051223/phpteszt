<?php
// Kosárban lévő tételek számának kiszámítása (Mindig a legfrissebb sessionből olvassa!)
$kosar_db = 0;
if (isset($_SESSION['kosar'])) {
    foreach ($_SESSION['kosar'] as $tetel) {
        $kosar_db += $tetel['db'];
    }
}

// Aktuális oldal meghatározása a kiemeléshez
$aktualis_oldal = isset($_GET['oldal']) ? $_GET['oldal'] : 'home';
?>

<nav class="navbar navbar-expand-lg sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php?oldal=home">
            <div class="d-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm" style="width: 45px; height: 45px; border: 2px solid var(--babylon-lila);">
                <i class="bi bi-shop fs-4" style="color: var(--babylon-lila);"></i>
            </div>
            <div class="d-flex flex-column lh-1">
                <span style="color: var(--babylon-lila); font-size: 1.5rem; font-weight: 800; letter-spacing: -0.5px; font-family: 'Segoe UI', sans-serif;">Babylon</span>
                <span style="color: var(--babylon-rozsaszin); font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Gyermek és Tini</span>
            </div>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto bg-light bg-md-transparent rounded-4 p-3 p-lg-0 mt-3 mt-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link px-3 rounded-pill fw-bold <?= $aktualis_oldal == 'home' ? 'active text-white bg-primary' : 'text-dark' ?>" href="index.php?oldal=home">
                        <i class="bi bi-house-door me-1"></i> Főoldal
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 rounded-pill fw-bold <?= $aktualis_oldal == 'termekek' ? 'active text-white bg-primary' : 'text-dark' ?>" href="index.php?oldal=termekek">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Kínálatunk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 rounded-pill fw-bold <?= $aktualis_oldal == 'kapcsolat' ? 'active text-white bg-primary' : 'text-dark' ?>" href="index.php?oldal=kapcsolat">
                        <i class="bi bi-envelope me-1"></i> Kapcsolat
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                <a href="index.php?oldal=kosar" class="btn btn-primary rounded-pill px-4 fw-bold position-relative shadow-sm d-flex align-items-center gap-2">
                    <i class="bi bi-cart3 fs-5"></i>
                    <span>Kosár</span>
                    <?php if ($kosar_db > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-circle bg-danger border border-white shadow-sm" style="font-size: 0.7rem; padding: 0.4em 0.6em;">
                            <?= $kosar_db ?>
                        </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>
</nav>

<style>
/* Egyedi stílusok a menühöz */
.nav-link {
    transition: all 0.3s ease;
}
.nav-link:hover:not(.active) {
    color: var(--babylon-rozsaszin) !important;
    background: var(--babylon-vilagos);
}
.navbar-brand:hover {
    opacity: 0.9;
}
@media (max-width: 991.98px) {
    .navbar-collapse {
        background: white;
        border-radius: 20px;
        padding: 15px;
        margin-top: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
}
</style>