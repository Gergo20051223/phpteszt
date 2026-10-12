<?php
    require_once('../config/config.php');
    if(isset($_POST['vezeteknev']))
     {
        if(
            empty($_POST['felhasznalonev']) ||
            empty($_POST['email'])          ||
            empty($_POST['szuldatum'])      ||
            !isset($_POST['GDPR'])
          )
          {
            print json_encode(['uzenet'=>'Kötelező mezők','class'=>'alert alert-danger']);
            return false;
          }
          
          foreach($_POST as $index=>$ertek)
          {
            $$index = htmlspecialchars($mysql->real_escape_string($ertek));
          }

          $sql =  "SELECT * FROM users WHERE felhasznalonev='{$felhasznalonev}' AND id<>'{$user_id}'";
          $select = $mysql->query($sql);
          if($select->num_rows)
          {
            print json_encode(['uzenet'=>'A felhasználói név foglalt','class'=>'alert alert-danger']);
            return false;
          }

          $sql =  "SELECT * FROM users WHERE email='{$email}' AND id<>'{$user_id}'";
          $select = $mysql->query($sql);
          if($select->num_rows)
          {
            print json_encode(['uzenet'=>'Az email cím foglalt','class'=>'alert alert-danger']);
            return false;
          }

          if(!empty($_POST['jelszo']) || !empty($_POST['jelszo_ismet']))
          {
            if($_POST['jelszo'] != $_POST['jelszo_ismet'])
            {
              print json_encode(['uzenet'=>'A jelszavak nem egyzenek','class'=>'alert alert-danger']);
              return false;
            }

            $jelszo = hash('sha256',$jelszo.$zaj);

            $sql = "UPDATE users SET vezeteknev='{$vezeteknev}',keresztnev='{$keresztnev}',felhasznalonev='{$felhasznalonev}',email='{$email}',jelszo='{$jelszo}',szuldatum='{$szuldatum}',neme='{$neme}',leiras='{$leiras}' WHERE id='{$user_id}'";
          }
          else
          {
            $sql = "UPDATE users SET vezeteknev='{$vezeteknev}',keresztnev='{$keresztnev}',felhasznalonev='{$felhasznalonev}',email='{$email}',szuldatum='{$szuldatum}',neme='{$neme}',leiras='{$leiras}' WHERE id='{$user_id}'";
          }

          if($mysql->query($sql))
          {
            print json_encode(['uzenet'=>'Sikeres frissítés','class'=>'alert alert-success']);
            return true;
          }
          else
          {
            print $mysql->error;
          }
     }
?>