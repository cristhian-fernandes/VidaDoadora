<?php
/* conexao.php — conexão com o banco (MySQL/MariaDB). Use: include 'conexao.php'; e depois $pdo. */

$db_host  = 'localhost';
$db_nome  = 'vidadoadora';
$db_user  = 'root';   // padrão do XAMPP
$db_senha = '';       // padrão do XAMPP (sem senha)

try {
  $pdo = new PDO("mysql:host=$db_host;dbname=$db_nome;charset=utf8mb4", $db_user, $db_senha, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
} catch (PDOException $e) {
  http_response_code(500);
  exit('Não foi possível conectar ao banco de dados.');
}