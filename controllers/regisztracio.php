<?php
    require_once('../config/config.php');

    /**
     * ŰRLAP kezelés
     * 
     * isset()
     * - a paraméterben megadott variable-t, array index-t vizsgálja, hogy létezik-e  /boolean
     * 
     * 
     * empty()
     * - létező variable-t vagy array index-t vár
     * ha üres akkor true, külonben false /boolean
     * 
     * SZUPERGLOBÁLIS ASSZOCIATÍV ARRAY
     * $_POST (HTTP POST metóduson küldött adatok, form input name attr értékei)
     * $_GET (HTTP GET metóduson érkezett adatok)
     * $_FILES (HTML FORM-on feltöltöt állományok adatai)
     * $_SESSION (munkamenethez szerveren tárolt adatok)
     * $_COOKIE (felhasználó host-on tárolt sütik (cookie) adatai)
     */

     if(isset($_POST['vezeteknev']))
     {
        //történt adatküldés

        //kötelező mezők vizsgálata
        //checkbox, radio input name attr nem jelenik meg a POST-ban, ha nincs checked állapotban
        if(
            empty($_POST['felhasznalonev']) ||
            empty($_POST['email'])          ||
            empty($_POST['jelszo'])         ||
            empty($_POST['jelszo_ismet'])   ||
            empty($_POST['szuldatum'])      ||
            !isset($_POST['GDPR'])
          )
          {
            //exit
            print json_encode(['uzenet'=>'Kötelező mezők','class'=>'alert alert-danger']);
            return false;
          }

          //jelszavak egyeznek-e
          //mb_strlen()
          if($_POST['jelszo'] != $_POST['jelszo_ismet'])
          {
            print json_encode(['uzenet'=>'A jelszavak nem egyzenek','class'=>'alert alert-danger']);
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

          //jelszó HASH, jelszó zajositas: hozzáfűzünk egy véletlen karakterláncot a jelszóhoz
          //összefűzés: .
          $jelszo = hash('sha256',$jelszo.$zaj);

          //SQL INSERT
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