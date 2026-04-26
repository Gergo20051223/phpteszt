<?php if(!isset($_GET['uid']) || !is_numeric($_GET['uid'])): ?>
    <div class="alert alert-danger">Érvénytelen művelet</div>
<?php return false; endif; ?>
<?php
    $sql = "SELECT * FROM users WHERE id='{$_GET['uid']}'";

    $select = $mysql->query($sql);
    //van-e találata a SELECT SQL-nek
    if(!$select->num_rows)
    {
        print "A felhasználó nem található";
        return false;
    }

    $u = $select->fetch_assoc();
?>
<div class="card">
    <div class="card-header">Felhasználói adatok frissítése &#128512;</div>	
    <div class="card-body">
        <form id="updateform">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Vezetéknév" id="vezeteknev" name="vezeteknev" value="<?=$u['vezeteknev']?>">
                        <label for="vezeteknev">Vezetéknév</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Keresztnév" id="keresztnev" name="keresztnev" value="<?=$u['keresztnev']?>">
                        <label for="keresztnev">Keresztnév</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" placeholder="Felhasználónév" id="felhasznalonev" name="felhasznalonev" value="<?=$u['felhasznalonev']?>">
                        <label for="felhasznalonev">Felhasználónév</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" placeholder="Email cím" id="email" name="email" value="<?=$u['email']?>">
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

                                <option value="<?=$i?>" <?=($i==$u['szuldatum']?'selected':null)?>>
                                    <?=$i?> 
                                </option>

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
                        <input type="radio" name="neme" id="no" class="form-check-input" value="Nő" <?=($u['neme']=='Nő'?'checked':null)?>>
                        <label for="no" class="form-check-label">Nő</label>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="form-floating mb-3">
                        <textarea name="leiras" id="leiras" class="form-control" placeholder="Leírás"><?=$u['leiras']?></textarea>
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
                    <button class="btn btn-primary btn-lg">Adatok frissítése</button>
                </div>
            </div>
            <input type="hidden" name="user_id" value="<?=$u['id']?>">
        </form>
    </div>
</div>
<script>
    //DOM objektumok betöltesenk varasa
    $(function(){
        //form submit event
        $('#updateform').on('submit',function(e){
            //kikapcsolom a szinkron működést
            e.preventDefault();
            //AJAX hívás
            $.ajax({
                url:        'controllers/frissites.php',
                method:     'POST',
                dataType:   'JSON',
                data:       $('#updateform').serialize()
            }).done(function(data){
                //sikeres a lefutas nincs szerver oldali hiba
                $('#ajax-uzenet').text(data.uzenet).removeClass().addClass(data.class);
            }).fail(function(){
                alert('Szerver hiba');
            });
        });
    });
</script>