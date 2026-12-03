<?php

$conn = new mysqli("localhost", "root", "root", "mci_mada");

if ($conn->connect_error) {
    die("Échec : " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// echo "Connexion à la base de données réussie !";

?>