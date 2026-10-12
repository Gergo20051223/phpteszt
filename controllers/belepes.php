<?php
    require_once('../config/config.php');
    if(isset($_POST['username']))
    {
        if
        (
            empty($_POST['username']) ||
            empty($_POST['password'])
        )
        {
            $_SESSION['uzenet'] = "Kötelező mezők";
            $_SESSION['class'] = "alert alert-danger";
            header('Location: /?oldal=belepes');
            return false;
        }

        foreach($_POST as $index=>$ertek)
        {
            $$index = $mysql->real_escape_string($ertek);
        }

        $password = hash('sha256',$password.$zaj);

        $sql = "SELECT * FROM users WHERE (email='{$username}' OR felhasznalonev='{$username}') AND jelszo='{$password}'";

        $query = $mysql->query($sql);
        print $mysql->error;
        
        if($query->num_rows)
        {
            $_SESSION['user'] = $query->fetch_assoc();
            $_SESSION['uzenet'] = "Sikeres belépés";
            $_SESSION['class'] = "alert alert-success";

            if(isset($_POST['rememberme']))
            {
                $remembertoken = hash('sha256',uniqid(). uniqid().$username);

                $sql = "UPDATE users SET remember_token='{$remembertoken}' WHERE id='{$_SESSION['user']['id']}'";

                if($mysql->query($sql))
                {
                    setcookie('remember',$remembertoken,(time()+$session_time),"/");
                }
            }

            header('Location: /');
            return true;
        }

        $_SESSION['uzenet'] = "Sikertelen belépés";
        $_SESSION['class'] = "alert alert-danger";
        header('Location: /?oldal=belepes');
        return false;
    }
?>