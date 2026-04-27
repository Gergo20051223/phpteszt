<?php
// views/stripe_siker.php

$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$rendeles_id = isset($_GET['rendeles_id']) ? (int)$_GET['rendeles_id'] : 0;

if ($rendeles_id > 0) {
    // Frissítjük a státuszt az adatbázisban, hogy az admin felületen is lásd: bejött a pénz!
    mysqli_query($db_kapcsolat, "UPDATE rendelesek SET statusz = 'Fizetve (Stripe)' WHERE id = $rendeles_id");
}
?>

<div class="container mt-5 text-center mb-5">
    <div class="card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block" style="max-width: 600px;">
        <i class="bi bi-shield-check text-success" style="font-size: 5rem;"></i>
        <h1 class="fw-bold mt-4 mb-3" style="color: var(--babylon-lila);">Sikeres fizetés!</h1>
        <p class="text-muted fs-5 mb-2">A kártyás fizetés sikeresen megtörtént, a rendszerünk visszaigazolta a tranzakciót.</p>
        
        <div class="alert rounded-4 mt-4 text-start border-0" style="background-color: #fdf2f8; color: #712275;">
            <p class="mb-0 fw-bold"><i class="bi bi-box-seam me-2"></i>A csomagodat hamarosan elkezdjük összekészíteni!</p>
        </div>

        <a href="index.php?oldal=termekek" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold mt-3 shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">Vissza a bolthoz</a>
    </div>
</div>