<?php
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$osszesen = 0;
?>

<div class="container mt-4">
    <h2 class="fw-bold mb-4"><i class="bi bi-cart3 me-2"></i> Kosár tartalma</h2>

    <?php if (empty($_SESSION['kosar'])): ?>
        <div class="card border-0 shadow-sm rounded-5 p-5 text-center bg-white opacity-75">
            <i class="bi bi-bag-x display-1 text-muted mb-3"></i>
            <p class="h4 text-muted">A kosarad még üres.</p>
            <a href="index.php?oldal=termekek" class="btn btn-primary rounded-pill px-4 mt-3">Vissza a vásárláshoz</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <?php foreach ($_SESSION['kosar'] as $kulcs => $tetel): 
                    $id = $tetel['id'];
                    $termek_adat = mysqli_fetch_assoc(mysqli_query($db_kapcsolat, "SELECT * FROM termekek WHERE id = '$id'"));
                    $reszosszeg = $termek_adat['ar'] * $tetel['db'];
                    $osszesen += $reszosszeg;
                ?>
                    <div class="card border-0 shadow-sm rounded-4 mb-3 p-3 bg-white">
                        <div class="row align-items-center">
                            <div class="col-3 col-md-2">
                                <img src="img/<?= $termek_adat['kep'] ?>" class="img-fluid rounded-3">
                            </div>
                            <div class="col-6 col-md-7">
                                <h6 class="fw-bold mb-0"><?= $termek_adat['nev'] ?></h6>
                                <small class="text-muted">Szín: <?= $tetel['szin'] ?> | Méret: <?= $tetel['meret'] ?></small>
                                <div class="mt-1 fw-bold"><?= number_format($termek_adat['ar'], 0, ',', ' ') ?> Ft x <?= $tetel['db'] ?> db</div>
                            </div>
                            <div class="col-3 text-end">
                                <div class="fw-bold text-primary"><?= number_format($reszosszeg, 0, ',', ' ') ?> Ft</div>
                                <a href="index.php?oldal=kosar_muvelet&akcio=torles&kulcs=<?= $kulcs ?>" class="text-danger small text-decoration-none">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-5 p-4 bg-white sticky-top" style="top: 20px;">
                    <h5 class="fw-bold mb-4">Rendelés összesítése</h5>
                    <div class="d-flex justify-content-between mb-3 text-muted">
                        <span>Részösszeg:</span>
                        <span><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                    </div>
                    
                    <hr class="my-4 opacity-10">

                    <div class="d-flex justify-content-between mb-4 h4">
                        <span class="fw-bold">Fizetendő:</span>
                        <span class="fw-bold text-primary"><?= number_format($osszesen, 0, ',', ' ') ?> Ft</span>
                    </div>
                    
                    <a href="index.php?oldal=penztar" class="btn btn-primary d-block w-100 rounded-pill py-3 fw-bold text-decoration-none text-center shadow-sm">
                        Pénztár és fizetés
                    </a>
                    
                    <a href="index.php?oldal=termekek" class="btn btn-link d-block w-100 text-decoration-none mt-2 text-muted small text-center">
                        Vásárlás folytatása
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>