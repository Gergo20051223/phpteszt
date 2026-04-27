<?php
// views/stripe_inditas.php

$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$rendeles_id = isset($_GET['rendeles_id']) ? (int)$_GET['rendeles_id'] : 0;

// Lekérjük a rendelést az adatbázisból
$query = @mysqli_query($db_kapcsolat, "SELECT * FROM rendelesek WHERE id = $rendeles_id");
$rendeles = @mysqli_fetch_assoc($query);

// Ha nincs ilyen rendelés, vagy már nem "Új"
if (!$rendeles || $rendeles['statusz'] != 'Új') {
    echo "<div class='container mt-5 alert alert-danger text-center rounded-4 shadow-sm'>Hiba: Érvénytelen vagy már kifizetett rendelés!</div>";
    return; // Az exit helyett return, így nem omlik össze az index.php alja
}

// ==========================================
// 🔴 STRIPE TITKOS KULCS (SECRET KEY) 🔴
// ==========================================
$stripe_secret_key = "sk_test_51TQnK9ChL3yKgM89rfq8InAZMoT1aQvbVHqAA5QbXtUURNOSd2DlZhPbVHjggp29QtA4nJH5HLmLGmXOXZ6LyaFo00apbWmBvA"; 

$vegosszeg = $rendeles['vegosszeg'];
$osszeg_stripe = $vegosszeg * 100; // Stripe forint váltó

// Dinamikus weboldal cím
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);

$stripe_data = [
    'payment_method_types' => ['card'],
    'line_items' => [
        [
            'price_data' => [
                'currency' => 'huf',
                'product_data' => [
                    'name' => 'Babylon Ruházat - Rendelés #' . $rendeles_id,
                ],
                'unit_amount' => $osszeg_stripe,
            ],
            'quantity' => 1,
        ],
    ],
    'mode' => 'payment',
    'success_url' => $base_url . '/index.php?oldal=stripe_siker&rendeles_id=' . $rendeles_id,
    'cancel_url' => $base_url . '/index.php?oldal=kosar',
];

// PHP cURL kapcsolat nyitása a Stripe felé
$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($stripe_data));
curl_setopt($ch, CURLOPT_USERPWD, $stripe_secret_key . ':');

// XAMPP BIZTONSÁGI JAVÍTÁS (hogy helyi gépen is átengedje a biztonságos csatornát)
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$response = curl_exec($ch);
$responseData = json_decode($response, true);

// JAVÍTÁS: JavaScript átirányítás a PHP header() helyett!
if (isset($responseData['url'])) {
    echo "<div class='text-center my-5 py-5'>
            <div class='spinner-border text-primary' style='width: 3rem; height: 3rem;'></div>
            <h3 class='mt-4 fw-bold' style='color: var(--babylon-lila);'>Kapcsolódás a biztonságos fizetéshez...</h3>
          </div>";
    echo "<script>window.location.href='" . $responseData['url'] . "';</script>";
    return;
} else {
    echo "<div class='container mt-5 card p-5 border-0 shadow-sm rounded-4 text-center'>";
    echo "<h2 class='text-danger fw-bold'>Hiba történt a fizetés indításakor!</h2>";
    if(curl_error($ch)) {
        echo "<p class='text-muted'>cURL hiba: " . curl_error($ch) . "</p>";
    }
    echo "<pre class='text-start bg-light p-3 mt-3 rounded-3'>" . print_r($responseData, true) . "</pre>";
    echo "</div>";
}
?>