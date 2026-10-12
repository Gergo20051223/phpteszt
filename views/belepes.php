<?php if(isset($_SESSION['user'])): ?>
    <div class="alert alert-success">Már belépett felhasználó</div>
<?php return; endif; ?>
<div class="row justify-content-md-center">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">LOGIN</div>
            <div class="card-body">
                <form action="/controllers/belepes.php" method="POST">

                    <div class="mb-3">
                        <label for="">Email vagy felhasználónév</label>
                        <input type="text" class="form-control" name="username">
                    </div>

                    <div class="mb-3">
                        <label for="">Jelszó</label>
                        <input type="password" name="password" class="form-control">
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="rememberme" value="1" class="form-check-input" id="rememberme">
                            <label for="rememberme" class="form-check-label">Emlékezz rám</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <button class="btn btn-success">Belépés</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div> 