<?php
    require_once('../config/config.php');
    if(isset($_POST['vezeteknev']))
     {
      //kötelező mezők
        if(
            empty($_POST['felhasznalonev']) ||
            empty($_POST['email'])          ||
            empty($_POST['szuldatum'])      ||
            !isset($_POST['GDPR'])
          )
          {
            //exit
            print json_encode(['uzenet'=>'Kötelező mezők','class'=>'alert alert-danger']);
            return false;
          }
          //print_r() fejlesztői (developer) fv, array tartalmát printeli ki

          /**
           * VÉDELEM
           * XSS - külső HTML, CSS, JavaScript érvényesítése az oldalon
           *  htmlspecialchars(); a kacsacsőröket HTML entitássá alakítja
           *  < = &lt;
           *  > = &gt;
           * 
           * SQL injekció, SQL szkriptet küldenek a FORM-on keresztül
           * 
           * real_escape_string() ' = \'  " = \"  ` = \`
           */
          //foreach iteráció tömbök bejárás
          foreach($_POST as $index=>$ertek)
          {
            //dinamikus változólétrehozás: $$
            //$a = "alma";
            //$$a = "piros"; [-> $alma = "piros"]
            $$index = htmlspecialchars($mysql->real_escape_string($ertek));
          }

          //FELHASZNALÓI NÉV ÉS EMAIL CÍM ELLENŐRZÉSE   A DB-BEN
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

          //jelszó módosítás történik
          if(!empty($_POST['jelszo']) || !empty($_POST['jelszo_ismet']))
          {
            //jelszavak egyeznek-e
            //mb_strlen()
            if($_POST['jelszo'] != $_POST['jelszo_ismet'])
            {
              print json_encode(['uzenet'=>'A jelszavak nem egyzenek','class'=>'alert alert-danger']);
              return false;
            }

            //jelszó HASH, jelszó zajositas: hozzáfűzünk egy véletlen karakterláncot a jelszóhoz
            //összefűzés: .
            $jelszo = hash('sha256',$jelszo.$zaj);

            $sql = "UPDATE users SET vezeteknev='{$vezeteknev}',keresztnev='{$keresztnev}',felhasznalonev='{$felhasznalonev}',email='{$email}',jelszo='{$jelszo}',szuldatum='{$szuldatum}',neme='{$neme}',leiras='{$leiras}' WHERE id='{$user_id}'";
          }
          else
          {
            //nincs jelszó frissítés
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