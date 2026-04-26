<?php
// Adatbázis kapcsolat megkeresése
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$szurt_kategoria = isset($_GET['kategoria']) ? mysqli_real_escape_string($db_kapcsolat, $_GET['kategoria']) : '';
$uzenet = "";

// --- KOSÁRBA RAKÁS LOGIKÁJA ---
if (isset($_POST['kosarba'])) {
    $t_id = mysqli_real_escape_string($db_kapcsolat, $_POST['termek_id']);
    $valasztott_meret = mysqli_real_escape_string($db_kapcsolat, $_POST['meret']);
    $db = (int)$_POST['darabszam'];
    
    $valasztott_szin = isset($_POST['szin']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['szin']) : '';

    $res = mysqli_query($db_kapcsolat, "SELECT * FROM termekek WHERE id = '$t_id'");
    if ($termek = mysqli_fetch_assoc($res)) {
        
        if ($valasztott_szin == '') {
            $szinek_tomb = explode(',', str_replace(';', ',', $termek['szin']));
            $valasztott_szin = trim($szinek_tomb[0]);
        }

        if (!isset($_SESSION['kosar'])) {
            $_SESSION['kosar'] = [];
        }
        
        $kosar_id = $t_id . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $valasztott_meret . $valasztott_szin);

        if (isset($_SESSION['kosar'][$kosar_id])) {
            $_SESSION['kosar'][$kosar_id]['db'] += $db;
        } else {
            $_SESSION['kosar'][$kosar_id] = [
                'id' => $t_id,
                'nev' => $termek['nev'],
                'ar' => $termek['ar'],
                'kep' => $termek['kep'],
                'meret' => $valasztott_meret,
                'db' => $db,
                'szin' => $valasztott_szin 
            ];
        }
        
        $_SESSION['siker_uzenet'] = "<div class='alert alert-success rounded-pill text-center mt-3 shadow-sm'><i class='bi bi-cart-check-fill me-2'></i> A termék bekerült a kosárba!</div>";
        echo "<script>window.location.href='index.php?oldal=termekek" . ($szurt_kategoria != '' ? "&kategoria=$szurt_kategoria" : "") . "';</script>";
        exit;
    }
}

if (isset($_SESSION['siker_uzenet'])) {
    $uzenet = $_SESSION['siker_uzenet'];
    unset($_SESSION['siker_uzenet']); 
}

// --- TERMÉKEK LEKÉRDEZÉSE ---
if ($szurt_kategoria != '') {
    $sql = "SELECT * FROM termekek WHERE kategoria = '$szurt_kategoria' ORDER BY id DESC";
} else {
    $sql = "SELECT * FROM termekek ORDER BY id DESC";
}
$termekek_lista = mysqli_query($db_kapcsolat, $sql);
?>

<style>
    .btn-babylon-lila {
        background-color: #712275 !important;
        border-color: #712275 !important;
        color: white !important;
    }
    
    .btn-outline-babylon {
        color: #712275 !important;
        border-color: #712275 !important;
        background-color: white !important;
    }
    .btn-outline-babylon:hover {
        background-color: #712275 !important;
        color: white !important;
    }

    .kategoria-badge {
        background-color: #712275 !important;
        color: white !important;
        border: none !important;
        z-index: 10;
    }

    /* ÚJ: Kép nagyulás effekt */
    .product-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(113, 34, 117, 0.15) !important;
    }
    .img-container {
        overflow: hidden;
        position: relative;
    }
    .product-img {
        transition: transform 0.5s ease;
    }
    .product-card:hover .product-img {
        transform: scale(1.1);
    }
    
    /* Kattintható terület link stílus nélkül */
    .card-link {
        color: inherit;
        text-decoration: none;
        display: block;
    }
    .card-link:hover {
        color: inherit;
    }
</style>

<div class="container mt-4 mb-5">
    <h2 class="fw-bold mb-4 text-center"><i class="bi bi-stars text-primary me-2"></i>Kínálatunk</h2>
    
    <?= $uzenet ?>

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
        <a href="index.php?oldal=termekek" 
           class="btn <?= $szurt_kategoria == '' ? 'btn-babylon-lila' : 'btn-outline-babylon' ?> rounded-pill px-4 fw-bold shadow-sm">
           Összes
        </a>
        <?php 
        $kategoriak = ['Bébi', 'Lány', 'Fiú', 'Tini', 'Kiegészítő'];
        foreach($kategoriak as $kat): 
        ?>
            <a href="index.php?oldal=termekek&kategoria=<?= $kat ?>" 
               class="btn <?= $szurt_kategoria == $kat ? 'btn-babylon-lila' : 'btn-outline-babylon' ?> rounded-pill px-4 fw-bold shadow-sm">
               <?= $kat ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <?php if ($termekek_lista && mysqli_num_rows($termekek_lista) > 0): ?>
            <?php while ($termek = mysqli_fetch_assoc($termekek_lista)): ?>
                
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white product-card">
                        
                        <a href="index.php?oldal=termek_adatlap&id=<?= $termek['id'] ?>" class="card-link">
                            <div class="p-3 bg-white img-container" style="height: 250px; display: flex; align-items: center; justify-content: center;">
                                <?php 
                                    $kepek = explode(',', $termek['kep']);
                                    $elso_kep = trim($kepek[0]);
                                ?>
                                <img src="img/<?= htmlspecialchars($elso_kep) ?>" 
                                     alt="<?= htmlspecialchars($termek['nev']) ?>"
                                     class="product-img"
                                     style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                
                                <span class="badge position-absolute top-0 start-0 m-3 rounded-pill px-3 py-2 shadow-sm kategoria-badge">
                                    <?= htmlspecialchars($termek['kategoria']) ?>
                                </span>
                            </div>
                            
                            <div class="px-4 pt-3">
                                <h5 class="card-title fw-bold mb-2 text-truncate" title="<?= htmlspecialchars($termek['nev']) ?>">
                                    <?= htmlspecialchars($termek['nev']) ?>
                                </h5>
                                <p class="text-muted small mb-0" style="height: 40px; overflow: hidden;">
                                    <?= htmlspecialchars(mb_strimwidth($termek['leiras'], 0, 60, '...')) ?>
                                </p>
                            </div>
                        </a>

                        <div class="card-body d-flex flex-column px-4 pb-4 pt-2">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="fw-bold m-0" style="color: #712275;"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</h4>
                                <a href="index.php?oldal=termek_adatlap&id=<?= $termek['id'] ?>" class="btn btn-outline-babylon btn-sm rounded-pill fw-bold px-3">
                                    Részletek <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>

                            <form method="POST" action="index.php?oldal=termekek<?= $szurt_kategoria != '' ? '&kategoria='.$szurt_kategoria : '' ?>" class="mt-auto">
                                <input type="hidden" name="kosarba" value="1">
                                <input type="hidden" name="termek_id" value="<?= $termek['id'] ?>">
                                
                                <div class="mb-2">
                                    <select name="meret" class="form-select form-select-sm rounded-pill bg-light border-0" required>
                                        <option value="" disabled selected>Válassz méretet...</option>
                                        <?php
                                        $meretek_tomb = explode(',', $termek['meretek']); 
                                        $van_elerheto_meret = false;

                                        foreach ($meretek_tomb as $m) {
                                            $m = trim($m);
                                            if ($m == "") continue;

                                            $parts = strpos($m, ':') !== false ? explode(':', $m) : (strpos($m, ';') !== false ? explode(';', $m) : [$m, 1]);
                                            $meret_nev = trim($parts[0]);
                                            $raktaron_darab = (int)trim($parts[1]);

                                            if ($raktaron_darab > 0) {
                                                echo "<option value='$meret_nev'>$meret_nev-es méret</option>";
                                                $van_elerheto_meret = true;
                                            } else {
                                                echo "<option value='$meret_nev' disabled class='text-muted' style='background-color: #e9ecef;'>$meret_nev (Elfogyott)</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <input type="number" name="darabszam" value="1" min="1" class="form-control form-control-sm rounded-pill bg-light border-0 text-center" style="width: 60px;" required <?= !$van_elerheto_meret ? 'disabled' : '' ?>>
                                    <button type="submit" class="btn btn-babylon-lila btn-sm w-100 rounded-pill fw-bold shadow-sm" <?= !$van_elerheto_meret ? 'disabled' : '' ?>>
                                        <i class="bi bi-cart-plus"></i> <?= $van_elerheto_meret ? 'Kosárba' : 'Elfogyott' ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <h3 class="text-muted">A kiválasztott kategóriában jelenleg nincs termék.</h3>
            </div>
        <?php endif; ?>
    </div>
</div>