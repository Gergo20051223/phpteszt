<?php
    require_once('../config/config.php');
    if(isset($_POST['username']))
    {
        //kötelező mezők
        if
        (
            empty($_POST['username']) ||
            empty($_POST['password'])
        )
        {
            //$_SESSION globális tömb, csak akkor használhatom ha a session_start() meghívásra kerül
            $_SESSION['uzenet'] = "Kötelező mezők";
            $_SESSION['class'] = "alert alert-danger";
            //átirányítás
            header('Location: /?oldal=belepes');
            return false;
        }

        //SQL injekció védelem
        foreach($_POST as $index=>$ertek)
        {
            //dinamikus változó létrehozás
            $$index = $mysql->real_escape_string($ertek);
        }

        $password = hash('sha256',$password.$zaj);

        $sql = "SELECT * FROM users WHERE (email='{$username}' OR felhasznalonev='{$username}') AND jelszo='{$password}'";

        $query = $mysql->query($sql);
        print $mysql->error;
        //találat ellenőrzése
        if($query->num_rows)
        {
            //fetch_assoc - társításos tömbbel tér vissza, ahol az indexek a DB tábla mezőnevei
            $_SESSION['user'] = $query->fetch_assoc();
            $_SESSION['uzenet'] = "Sikeres belépés";
            $_SESSION['class'] = "alert alert-success";

            //remember me checkbox be volt-e kattintva
            if(isset($_POST['rememberme']))
            {
                //egyedi token-t generálunk

                $remembertoken = hash('sha256',uniqid(). uniqid().$username);

                $sql = "UPDATE users SET remember_token='{$remembertoken}' WHERE id='{$_SESSION['user']['id']}'";

                if($mysql->query($sql))
                {
                    //cookie létrehozása
                    setcookie('remember',$remembertoken,(time()+$session_time),"/");
                }
            }

            //átirányítás
            header('Location: /');
            return true;
            
            /*print "<pre>";
            print_r($_SESSION);
            print "</pre>";*/
        }

        $_SESSION['uzenet'] = "Sikertelen belépés";
        $_SESSION['class'] = "alert alert-danger";
        //átirányítás
        header('Location: /?oldal=belepes');
        return false;
    }
?>