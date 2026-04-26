<div class="card">
    <div class="card-header">Regisztráció &#128512;</div>	
    <div class="card-body">
        <form id="regform" action="controllers/regisztracio.php" method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Vezetéknév" id="vezeteknev" name="vezeteknev">
                        <label for="vezeteknev">Vezetéknév</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Keresztnév" id="keresztnev" name="keresztnev">
                        <label for="keresztnev">Keresztnév</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Felhasználónév" id="felhasznalonev" name="felhasznalonev">
                        <label for="felhasznalonev">Felhasználónév</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" placeholder="Email cím" id="email" name="email">
                        <label for="email">Email cím</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" placeholder="Jelszó" id="jelszo" name="jelszo">
                        <label for="jelszo">Jelszó</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" placeholder="Jelszó ismét" id="jelszo_ismet" name="jelszo_ismet">
                        <label for="jelszo_ismet">Jelszó ismét</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <select name="szuldatum" id="szuldatum" placeholder="Születési dátum" class="form-select">
                            <option value="">-- Választás --</option>
                            <?php for($i=date('Y')-100;$i<=date('Y')-6;$i++): ?>
                                <option value="<?=$i?>"> <?=$i?> </option>
                            <?php endfor; ?>
                        </select>
                        <label for="szuldatum">Születési dátum</label>
                    </div>
                </div>

                <div class="col-md-6 mb-3">
                    <div class="form-check form-switch">
                        <input type="radio" name="neme" id="ferfi" class="form-check-input" value="Férfi" checked>
                        <label for="ferfi" class="form-check-label">Férfi</label>
                    </div>

                    <div class="form-check form-switch">
                        <input type="radio" name="neme" id="no" class="form-check-input" value="Nő">
                        <label for="no" class="form-check-label">Nő</label>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="form-floating mb-3">
                        <textarea name="leiras" id="leiras" class="form-control" placeholder="Leírás"></textarea>
                        <label for="leiras">Leírás</label>
                    </div>
                </div>

                <div class="col-md-6 mb-3">
                    <div class="form-check form-switch">
                        <input type="checkbox" name="GDPR" value="1" id="GDPR" class="form-check-input">
                        <label for="GDPR" class="form-check-label">GDPR</label>
                    </div>
                </div>

                <div class="col-md-12">
                    <button class="btn btn-primary btn-lg">Regisztráció</button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    //DOM objektumok betöltesenk varasa
    $(function(){
        //form submit event
        $('#regform').on('submit',function(e){
            //kikapcsolom a szinkron működést
            e.preventDefault();
            //AJAX hívás
            $.ajax({
                url:        'controllers/regisztracio.php',
                method:     'POST',
                dataType:   'JSON',
                data:       $('#regform').serialize()
            }).done(function(data){
                //sikeres a lefutas nincs szerver oldali hiba
                $('#ajax-uzenet').text(data.uzenet).removeClass().addClass(data.class);
            }).fail(function(){
                alert('Szerver hiba');
            });
        });
    });
</script>