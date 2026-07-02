<?php
$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
mysqli_set_charset($db, "utf8");

$sql = "SELECT * FROM termekek ORDER BY id DESC";
$eredmeny = mysqli_query($db, $sql);

while ($sor = mysqli_fetch_assoc($eredmeny)) {
    $kepek = explode(',', $sor['kep']);
    $fokep = !empty($kepek[0]) ? 'portal/img/' . $kepek[0] : 'portal/img/placeholder.jpg';
    
    echo '
    <div class="termek-kartya">
        <img src="'.$fokep.'" alt="'.$sor['nev'].'">
        <h3>'.$sor['nev'].'</h3>
        <p>'.$sor['ar'].' Ft</p>
        <a href="reszletek.php?id='.$sor['id'].'" class="gomb">Részletek</a>
    </div>';
}
?>
