<?php
// Configuração da conexão com o banco MySQL usando PDO.
// Ajuste usuário e senha conforme a configuração do seu MySQL.

$host = 'localhost';
$banco = 'sistema_publicacoes';
$usuario = 'root';
$senha = '';

try {
    $conexao = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );

    // Faz o PDO apresentar erros como exceções.
    $conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $erro) {
    die('Erro ao conectar com o banco de dados: ' . $erro->getMessage());
}
?>
