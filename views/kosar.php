<?php
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$osszesen = 0;
?>

<div class="container mt-5 mb-5">
    <div class="row">
        <div class="col-12 text-center mb-5">
            <h1 class="fw-bold display-5" style="color: var(--babylon-lila);">A te kosarad</h1>
            <p class="text-muted">Ellenőrizd a tételeket a fizetés előtt</p>
        </div>

        <?php if (empty($_SESSION['kosar'])): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-cart-x display-1 text-muted"></i>
                <h3 class="mt-4">Üres a kosarad...</h3>
                <a href="index.php?oldal=termekek" class="btn btn-primary rounded-pill px-5 py-3 mt-3 shadow-sm fw-bold" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">Irány a bolt!</a>
            </div>
        <?php else: ?>
            <div class="col-lg-8">
                <?php foreach ($_SESSION['kosar'] as $kulcs => $tetel): 
                    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
                    $termek_query = mysqli_query($db_kapcsolat, "SELECT * FROM termekek WHERE id = '$id'");
                    $termek_adat = mysqli_fetch_assoc($termek_query);
                    
                    if(!$termek_adat) continue; // Ha időközben törölték a terméket
                    
                    $reszosszeg = $termek_adat['ar'] * $tetel['db'];
                    $osszesen += $reszosszeg;
                    $kepek = explode(',', $termek_adat['kep']);
                ?>
                <div class="card border-0 shadow-sm rounded-4 mb-3 p-3 bg-white">
                    <div class="row align-items-center">
                        <div class="col-3 col-md-2">
                            <img src="img/<?= htmlspecialchars(trim($kepek[0])) ?>" class="img-fluid rounded-4 shadow-sm" style="object-fit: cover; height: 80px; width: 100%;">
                        </div>
                        <div class="col-9 col-md-10">
                            <div class="d-flex justify-content-between">
                                <h5 class="fw-bold mb-1"><?= htmlspecialchars($termek_adat['nev']) ?></h5>
                                <a href="index.php?oldal=kosar_muvelet&akcio=torles&kulcs=<?= $kulcs ?>" class="btn btn-light btn-sm rounded-circle text-danger shadow-sm"><i class="bi bi-trash"></i></a>
                            </div>
                            <p class="text-muted small mb-2">Méret: <span class="badge bg-light text-dark border"><?= htmlspecialchars($tetel['meret']) ?></span> | Szín: <span class="badge bg-light text-dark border"><?= htmlspecialchars($tetel['szin']) ?></span></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="input-group input-group-sm shadow-sm rounded-pill overflow-hidden" style="width: 110px;">
                                    <a href="index.php?oldal=kosar_muvelet&akcio=modositas&irany=minusz&kulcs=<?= $kulcs ?>" class="btn btn-light border-0 fw-bold">-</a>
                                    <span class="input-group-text bg-white border-0 px-3 fw-bold"><?= $tetel['db'] ?></span>
                                    <a href="index.php?oldal=kosar_muvelet&akcio=modositas&irany=plusz&kulcs=<?= $kulcs ?>" class="btn btn-light border-0 fw-bold">+</a>
                                </div>
                                <span class="fw-bold fs-5" style="color: var(--babylon-rozsaszin);"><?= number_format($reszosszeg, 0, ',', ' ') ?> Ft</span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-5 p-4 sticky-top bg-white" style="top: 20px;">
                    <h4 class="fw-bold mb-4">Összesítés</h4>
                    <div class="d-flex justify-content-between mb-3 fs-5">
                        <span>Részösszeg:</span>
                        <span class="fw-bold"><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                    </div>
                    <p class="text-muted small mb-4"><i class="bi bi-truck me-2"></i>A szállítási díj a következő lépésben kerül kiszámításra.</p>
                    <a href="index.php?oldal=penztar" class="btn btn-primary btn-lg w-100 rounded-pill py-3 fw-bold shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">Tovább a fizetéshez <i class="bi bi-arrow-right ms-2"></i></a>
                    <a href="index.php?oldal=termekek" class="btn btn-link w-100 text-muted mt-2 text-decoration-none small text-center">Vásárlás folytatása</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>