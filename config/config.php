<?php

date_default_timezone_set('Europe/Budapest');

    session_start();
    
    $host = "localhost";
    $user = "rh73518_webportal";
    $pass = "MAkimajom2005!";
    $db   = "rh73518_webportal";

    $mysql = new mysqli($host,$user,$pass,$db);

    if($mysql->connect_errno) {
        die('Sikertelen kapcsolodás: ' . $mysql->connect_error); 
    }

    $zaj = "DSF:éö59n bogwtbGRBTG45owt n56tFDHGGH4364 gersebivfu3q4u9öv3uö9ug45vg wo85z9ugniourgnois";

    if(isset($_GET['kilepes']))
    {
        unset($_SESSION['user']);
        $_SESSION = array();

        if(isset($_COOKIE['remember']))
        {
         setcookie('remember',"",time()-10, "/");
         unset($_COOKIE['remember']);
        }
    }

    $session_time = 60*60*24;
    if(isset($_COOKIE['remember']))
    {
      if(!isset($_SESSION['user']))
      {
         $sql = "SELECT * FROM users WHERE remember_token='{$_COOKIE['remember']}'";
         $query = $mysql->query($sql);
         if($query && $query->num_rows)
         {
            $_SESSION['user'] = $query->fetch_assoc();
         }
      }
      setcookie('remember',$_COOKIE['remember'],time()+$session_time,"/");
    }
?>