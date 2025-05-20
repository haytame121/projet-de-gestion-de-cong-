<?php
$pdo = new PDO('mysql:host=localhost;dbname=gestion_conges', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
?>