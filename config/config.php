<?php

date_default_timezone_set('Europe/Budapest');

    session_start();
    //db connect
    $host = "localhost";
    $user = "webportal_user";
    $pass = "Jh(@YzWY9mFd(NpY";
    $db   = "webportal";

    $mysql = new mysqli($host,$user,$pass,$db);

    if($mysql->connect_errno) {
        die('Sikertelen kapcsolodás: ' . $mysql->connect_error); 
    }

    //jelszó zaj
    $zaj = "DSF:éö59n bogwtbGRBTG45owt n56tFDHGGH4364 gersebivfu3q4u9öv3uö9ug45vg wo85z9ugniourgnois";

    //USER LOGOUT
    if(isset($_GET['kilepes']))
    {
        unset($_SESSION['user']);
        $_SESSION = array();

        if(isset($_COOKIE['remember']))
        {
         //süti lejárata
         setcookie('remember',"",time()-10, "/");
         unset($_COOKIE['remember']);
        }
    }

    //SESSION ido
    $session_time = 60*60*24;
    if(isset($_COOKIE['remember']))
    {
      //autentikáció
      if(!isset($_SESSION['user']))
      {
         $sql = "SELECT * FROM users WHERE remember_token='{$_COOKIE['remember']}'";
         $query = $mysql->query($sql);
         if($query && $query->num_rows)
         {
            $_SESSION['user'] = $query->fetch_assoc();
         }
      }
      //cookie lejárati idő frissítése
      setcookie('remember',$_COOKIE['remember'],time()+$session_time,"/");
    }
?>