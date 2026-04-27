<footer class="bg-white border-top py-5 mt-auto">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-md-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border: 1px solid var(--babylon-lila);">
                        <i class="bi bi-shop text-primary"></i>
                    </div>
                    <span class="fw-bold fs-5 text-primary">Babylon Shop</span>
                </div>
                <p class="text-muted small mb-4">
                    Minőségi gyermek és tini divat Mátészalka szívében. Keress minket bizalommal üzletünkben vagy rendelj kényelmesen online!
                </p>
                <div class="d-flex gap-3 fs-5">
                    <a href="https://facebook.com" target="_blank" class="text-primary transition-up"><i class="bi bi-facebook"></i></a>
                    <a href="https://instagram.com" target="_blank" class="text-primary transition-up"><i class="bi bi-instagram"></i></a>
                    <a href="https://tiktok.com" target="_blank" class="text-primary transition-up"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>

            <div class="col-6 col-md-4 ps-md-5">
                <h6 class="fw-bold text-uppercase mb-3 small" style="letter-spacing: 1px;">Vásárlási információk</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2">
                        <a href="index.php?oldal=aszf" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-file-earmark-text me-2"></i>Általános Szerződési Feltételek
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="index.php?oldal=adatkezeles" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-shield-check me-2"></i>Adatkezelési tájékoztató
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="index.php?oldal=elallas" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-box-arrow-left me-2"></i>Elállási nyilatkozat
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="index.php?oldal=cookie" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-cookie me-2"></i>Cookie (süti) tájékoztató
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="index.php?oldal=impresszum" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-info-square me-2"></i>Impresszum
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="index.php?oldal=kapcsolat" class="text-muted text-decoration-none hover-pink">
                            <i class="bi bi-truck me-2"></i>Szállítás és fizetés
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-6 col-md-4">
                <h6 class="fw-bold text-uppercase mb-3 small" style="letter-spacing: 1px;">Kapcsolat</h6>
                <ul class="list-unstyled small text-muted">
                    <li class="mb-2">
                        <i class="bi bi-geo-alt text-primary me-2"></i> 4700 Mátészalka, Hősök tere 2.
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-telephone text-primary me-2"></i> +36 30 123 4567
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-envelope text-primary me-2"></i> info@babylonshop.hu
                    </li>
                    <li class="mt-3">
                        <span class="badge bg-light text-dark border fw-normal">
                            <i class="bi bi-clock me-1"></i> H-P: 08:00 - 17:00
                        </span>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="my-4 opacity-10">

        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <p class="small text-muted mb-0">
                    &copy; <?= date('Y') ?> <strong>Babylon Shop</strong>. Minden jog fenntartva.
                </p>
            </div>
            <div class="col-md-6 text-center text-md-end mt-3 mt-md-0">
                <i class="bi bi-credit-card-2-back fs-4 text-muted mx-1" title="Bankkártyás fizetés"></i>
                <i class="bi bi-cash-stack fs-4 text-muted mx-1" title="Utánvét"></i>
            </div>
        </div>
    </div>
</footer>

<style>
    .hover-pink:hover {
        color: var(--babylon-rozsaszin) !important;
        padding-left: 5px;
        transition: all 0.3s ease;
    }
    .transition-up:hover {
        display: inline-block;
        transform: translateY(-3px);
        transition: 0.3s;
    }
</style>

<div id="cookie-banner" class="fixed-bottom p-3 bg-white shadow-lg border-top" style="display: none; z-index: 10000;">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-md-9 text-center text-md-start small text-muted">
                <i class="bi bi-cookie text-primary fs-5 me-2"></i>
                A weboldal sütiket használ a felhasználói élmény javítása érdekében. A weboldal használatával ön elfogadja a sütik alkalmazását.
                <a href="index.php?oldal=cookie" class="text-primary fw-bold text-decoration-none ms-1">Tudj meg többet</a>
            </div>
            <div class="col-md-3 text-center text-md-end">
                <button onclick="acceptCookies()" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">Elfogadom</button>
            </div>
        </div>
    </div>
</div>

<script>
    function acceptCookies() {
        localStorage.setItem('babylon_cookies', 'accepted');
        document.getElementById('cookie-banner').style.display = 'none';
    }

    // Csak akkor jelenjen meg, ha még nem nyomott rá
    window.onload = function() {
        if (!localStorage.getItem('babylon_cookies')) {
            document.getElementById('cookie-banner').style.display = 'block';
        }
    };
</script>