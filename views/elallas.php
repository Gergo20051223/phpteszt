<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="text-center mb-5 d-print-none">
                <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 80px; height: 80px; border: 2px solid var(--babylon-lila);">
                    <i class="bi bi-box-arrow-left fs-1 text-primary"></i>
                </div>
                <h1 class="fw-bold display-5" style="color: var(--babylon-lila);">Elállási Nyilatkozat</h1>
                <p class="text-muted fs-5">Termék visszaküldéséhez szükséges űrlap</p>
            </div>

            <div class="card border-0 shadow-sm rounded-5 p-4 p-md-5 bg-white" id="nyomtathato-resz">
                
                <div class="d-print-none alert alert-info rounded-4 border-0 mb-4" style="background-color: #fdf2f8; color: #712275;">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Kedves Vásárlónk!</strong> Ha szeretnél élni a 14 napos elállási jogoddal, kérjük, nyomtasd ki, töltsd ki ezt a nyilatkozatot, és tedd bele a visszaküldeni kívánt termék mellé a csomagba, vagy küldd el nekünk e-mailben.
                </div>

                <div class="p-4 border border-2 rounded-4">
                    <h4 class="fw-bold text-center mb-5 text-uppercase" style="letter-spacing: 2px;">Elállási Nyilatkozat</h4>
                    
                    <p class="mb-5 fs-5">Alulírott kijelentem, hogy elállok az alábbi termék(ek) vásárlásától:</p>

                    <div class="mb-4 d-flex align-items-end">
                        <span class="fw-bold me-3 fs-5" style="min-width: 180px;">Rendelési szám:</span>
                        <div class="flex-grow-1 border-bottom border-dark" style="height: 1.5rem;"></div>
                    </div>
                    
                    <div class="mb-4 d-flex align-items-end">
                        <span class="fw-bold me-3 fs-5" style="min-width: 180px;">Termék neve:</span>
                        <div class="flex-grow-1 border-bottom border-dark" style="height: 1.5rem;"></div>
                    </div>
                    
                    <div class="mb-4 d-flex align-items-end">
                        <span class="fw-bold me-3 fs-5" style="min-width: 180px;">Vásárló neve:</span>
                        <div class="flex-grow-1 border-bottom border-dark" style="height: 1.5rem;"></div>
                    </div>
                    
                    <div class="mb-5 d-flex align-items-end">
                        <span class="fw-bold me-3 fs-5" style="min-width: 180px;">Dátum:</span>
                        <div class="flex-grow-1 border-bottom border-dark" style="height: 1.5rem;"></div>
                    </div>
                    
                    <div class="mt-5 pt-4 d-flex align-items-end w-50 ms-auto">
                        <span class="fw-bold me-3 fs-5">Aláírás:</span>
                        <div class="flex-grow-1 border-bottom border-dark" style="height: 1.5rem;"></div>
                    </div>
                </div>

            </div>
            
            <div class="text-center mt-5 d-flex justify-content-center gap-3 d-print-none">
                <a href="index.php" class="btn btn-light border rounded-pill px-4 py-3 fw-bold shadow-sm"><i class="bi bi-arrow-left me-2"></i>Vissza</a>
                <button onclick="window.print()" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">
                    <i class="bi bi-printer me-2"></i>Nyomtatás
                </button>
            </div>

        </div>
    </div>
</div>

<style>
    /* NYOMTATÁSI NÉZET SZABÁLYAI */
    @media print {
        /* Elrejtünk mindent a weboldalon (beleértve a menüt és a láblécet is) */
        body * {
            visibility: hidden;
        }
        /* Fehér háttér a papír miatt */
        body {
            background-color: white !important;
            background-image: none !important;
        }
        /* CSAK a #nyomtathato-resz azonosítójú dobozt és annak tartalmát tesszük láthatóvá */
        #nyomtathato-resz, #nyomtathato-resz * {
            visibility: visible;
        }
        /* A dobozt felhúzzuk a papír bal felső sarkába, hogy ne legyen üres űr felette */
        #nyomtathato-resz {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border: none !important;
        }
        /* A nem nyomtatandó elemeket (gombok, kék infódoboz) teljesen kivesszük a helyfoglalásból is */
        .d-print-none {
            display: none !important;
        }
        .border-2 { 
            border-width: 1px !important; 
        }
    }
</style>