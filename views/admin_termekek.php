<?php
$torles_hiba = "";
global $db;

if (isset($_POST['termek_torles']) && isset($_POST['torlendo_id'])) {
    $torol_id = (int)$_POST['torlendo_id'];
    
    if ($db) {
        mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 0");
        
        @mysqli_query($db, "DELETE FROM termek_variaciok WHERE termek_id = $torol_id");
        @mysqli_query($db, "DELETE FROM promotion_products WHERE termek_id = $torol_id");
        
        $eredmeny = mysqli_query($db, "DELETE FROM termekek WHERE id = $torol_id");
        
        mysqli_query($db, "SET FOREIGN_KEY_CHECKS = 1");
        
        if ($eredmeny) {
            echo "<script>window.location.href='index.php?oldal=admin&admin_aloldal=termekek';</script>";
            exit;
        } else {
            $torles_hiba = mysqli_error($db);
            if(empty($torles_hiba)) $torles_hiba = "Ismeretlen MySQL hiba.";
        }
    } else {
        $torles_hiba = "Kritikus hiba: Nincs adatbázis kapcsolat a törléshez!";
    }
}
?>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
    
    <?php if(!empty($torles_hiba)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <strong>Hiba a törlés során!</strong> Részletek: <?= htmlspecialchars($torles_hiba) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0" style="color: var(--babylon-lila);"><i class="bi bi-box-seam me-2"></i>Termékek Kezelése</h3>
        <a href="index.php?oldal=admin&admin_aloldal=feltoltes" class="btn btn-sm btn-primary rounded-pill fw-bold">Új Hozzáadása</a>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kép</th>
                    <th>Név</th>
                    <th>Kategória</th>
                    <th>Ár</th>
                    <th class="text-end">Műveletek</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if($db) {
                    $res = mysqli_query($db, "SELECT * FROM termekek ORDER BY id DESC");
                    while($row = mysqli_fetch_assoc($res)):
                        $kepek = explode(',', $row['kep']);
                        $elso_kep = trim($kepek[0]);
                ?>
                <tr>
                    <td><img src="img/<?= htmlspecialchars($elso_kep) ?>" class="rounded-3" style="width: 50px; height: 50px; object-fit: cover;"></td>
                    <td class="fw-bold"><?= htmlspecialchars($row['nev']) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kategoria']) ?></span></td>
                    <td class="text-primary fw-bold"><?= number_format($row['ar'],0,',',' ') ?> Ft</td>
                    <td class="text-end">
                        <a href="index.php?oldal=admin&admin_aloldal=szerkeszt&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill me-1" title="Szerkesztés">
                            <i class="bi bi-pencil"></i>
                        </a>
                        
                        <form method="POST" action="index.php?oldal=admin&admin_aloldal=termekek" class="d-inline" onsubmit="event.preventDefault(); szepTorlesBiztos(this);">
                            <input type="hidden" name="termek_torles" value="1">
                            <input type="hidden" name="torlendo_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Törlés">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        
                    </td>
                </tr>
                <?php endwhile;
                } ?>
            </tbody>
        </table>
    </div>
</div>