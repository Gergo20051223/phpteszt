<?php
    require_once('../config/config.php');
    
    if(isset($_POST['user_id']) && is_numeric($_POST['user_id']))
    {
        $sql = "DELETE FROM users WHERE id='{$_POST['user_id']}'";

        if($mysql->query($sql))
        {
            print json_encode(['success'=>true,'user_id'=>$_POST['user_id'],'uzenet'=>'Sikeres törlés','class'=>'alert alert-success']);
            return true;
        }
    }

    print json_encode(['success'=>false,'uzenet'=>'Érvénytelen művelet','class'=>'alert alert-danger']);
    return false;
?>