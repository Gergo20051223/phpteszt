<?php if(!isset($_SESSION['user'])): ?>
    <div class="alert alert-danger">Jogosultlan hozzáférés</div>
<?php return; endif; ?>
<?php
    //felhazsnálókm lekérés
    $sql = "SELECT * FROM users";

    $query = $mysql->query($sql);
?>
<table class="table datatable responsive">
    <thead>
        <tr>
            <th>ID</th>
            <th>Név</th>
            <th>Felhasználónév</th>
            <th>Email</th>
            <th>Szül. év</th>
            <th>Neme</th>
            <th>Leírás</th>
            <th>Reg. dátum</th>
            <th>Műveletek</th>
        </tr>
    </thead>
    <tbody>
        <?php while($user = $query->fetch_assoc()): ?>
            <tr id="usertr-<?=$user['id']?>">
                <td><?=$user['id']?></td>
                <td><?=$user['vezeteknev']?> <?=$user['keresztnev']?></td>
                <td><?=$user['felhasznalonev']?></td>
                <td><?=$user['email']?></td>
                <td><?=$user['szuldatum']?></td>
                <td><?=$user['neme']?></td>
                <td><?=$user['leiras']?></td>
                <td><?=$user['created_at']?></td>
                <td>
                    <form class="userdeleteform">
                        <input type="hidden" name="user_id" value="<?=$user['id']?>">
                        <button class="btn btn-danger w-100" onclick="return confirm('Biztosan törli a <?=$user['felhasznalonev']?> felhasználót?')">Törlés</button>
                    </form>

                    <a href="?oldal=frissites&uid=<?=$user['id']?>" class="btn btn-primary w-100 mt-2">Frissítés</a>
                </td>
            </tr>
        <?php endwhile ?>
    </tbody>
</table>

<script>
    //DOM objektumok betöltesenk varasa
    $(function(){
        //form submit event
        $('.userdeleteform').on('submit',function(e){
            //kikapcsolom a szinkron működést
            e.preventDefault();
            //globális JS változó: var, let
            let thisform = this;
            //AJAX hívás
            $.ajax({
                url:        'controllers/delete.php',
                method:     'POST',
                dataType:   'JSON',
                data:       $(thisform).serialize()
            }).done(function(data){
                //sikeres a lefutas nincs szerver oldali hiba
                if(data.success)
                {
                    $('#usertr-'+data.user_id).remove();
                }
                else
                {
                    alert(data.uzenet);
                }

                $('#ajax-uzenet').text(data.uzenet).removeClass().addClass(data.class);
            }).fail(function(){
                alert('Szerver hiba');
            });
        });
    });
</script>