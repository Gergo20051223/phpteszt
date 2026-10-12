<?php
    require_once('../config/config.php');

    if(isset($_POST['vezeteknev']))
    {
        if(
            empty($_POST['felhasznalonev']) ||
            empty($_POST['email'])          ||
            empty($_POST['jelszo'])         ||
            empty($_POST['jelszo_ismet'])   ||
            empty($_POST['szuldatum'])      ||
            !isset($_POST['GDPR'])
          )
          {
            print json_encode(['uzenet'=>'Kötelező mezők','class'=>'alert alert-danger']);
            return false;
          }

          if($_POST['jelszo'] != $_POST['jelszo_ismet'])
          {
            print json_encode(['uzenet'=>'A jelszavak nem egyzenek','class'=>'alert alert-danger']);
            return false;
          }

          foreach($_POST as $index=>$ertek)
          {
            $$index = htmlspecialchars($mysql->real_escape_string($ertek));
          }


          $sql =  "SELECT * FROM users WHERE felhasznalonev='{$felhasznalonev}'";
          $select = $mysql->query($sql);
          if($select->num_rows)
          {
            print json_encode(['uzenet'=>'A felhasználói név foglalt','class'=>'alert alert-danger']);
            return false;
          }

          $sql =  "SELECT * FROM users WHERE email='{$email}'";
          $select = $mysql->query($sql);
          if($select->num_rows)
          {
            print json_encode(['uzenet'=>'Az email cím foglalt','class'=>'alert alert-danger']);
            return false;
          }

          $jelszo = hash('sha256',$jelszo.$zaj);

          $sql = "INSERT INTO users(vezeteknev,keresztnev,felhasznalonev,email,jelszo,szuldatum,neme,leiras) VALUES 
          ('{$vezeteknev}','{$keresztnev}','{$felhasznalonev}','{$email}','{$jelszo}','{$szuldatum}','{$neme}','{$leiras}')
          ";
          if($mysql->query($sql))
          {
            print json_encode(['uzenet'=>'Sikeres regisztráció','class'=>'alert alert-success']);
            return true;
          }
          else
          {
            print $mysql->error;
          }
     }
?>