<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-5 p-5 bg-white">
                
                <div class="text-center mb-4">
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; border: 2px solid var(--babylon-lila);">
                        <i class="bi bi-rocket-takeoff fs-1 text-primary"></i>
                    </div>
                    <h2 class="fw-bold" style="color: var(--babylon-lila);">Billingo Kapcsolat Teszt</h2>
                </div>

                <?php
                // ==========================================
                // IDE MÁSOLD BE AZ ÚJ API KULCSODAT!
                // ==========================================
                $api_key = "40077b86-424f-11f1-8f18-02cdfb5103ff"; 
                
                
                if ($api_key === "IDE_MASOLD_BE_A_KULCSOT") {
                    echo "<div class='alert alert-warning rounded-4 shadow-sm p-4'><i class='bi bi-exclamation-triangle-fill me-2'></i>Kérlek, nyisd meg a kódot, és másold be az API kulcsodat a \$api_key változóba!</div>";
                } else {
                    // cURL hívás (beszélgetés) indítása a Billingo szervere felé
                    $ch = curl_init('https://api.billingo.hu/v3/document-blocks');
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        "X-API-KEY: $api_key",
                        "Accept: application/json"
                    ]);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    
                    // Válasz megvárása
                    $response = curl_exec($ch);
                    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    
                    // Eredmény kiértékelése
                    if ($http_status == 200) {
                        echo "<div class='alert alert-success rounded-4 shadow-sm p-4 fs-5 mb-4'>
                                <i class='bi bi-check-circle-fill me-2'></i><b>Sikeres csatlakozás!</b> A webshopod látja a Billingo teszt fiókodat! 🎉
                              </div>";
                        
                        $data = json_decode($response, true);
                        if (isset($data['data'][0]['id'])) {
                            $szamlatomb_id = $data['data'][0]['id'];
                            echo "<div class='alert alert-info rounded-4 border-0 p-4' style='background-color: #fdf2f8; color: #712275;'>
                                    <h5 class='fw-bold mb-1'>A Számlatömböd azonosítója (Block ID):</h5>
                                    <h3 class='fw-bold mb-0'>" . htmlspecialchars($szamlatomb_id) . "</h3>
                                    <small class='text-muted mt-2 d-block'>Kérlek, ezt a számot másold ki és küldd el nekem ide a chatbe!</small>
                                  </div>";
                        } else {
                            echo "<div class='alert alert-warning'>A kapcsolat sikeres, de nem találtunk számlatömböt a fiókodban!</div>";
                        }
                    } else {
                        echo "<div class='alert alert-danger rounded-4 p-4'>
                                <i class='bi bi-x-circle-fill me-2'></i><b>Hiba a csatlakozáskor!</b> HTTP Kód: $http_status <br> Válasz: " . htmlspecialchars($response) . "
                              </div>";
                    }
                }
                ?>
                
            </div>
        </div>
    </div>
</div>