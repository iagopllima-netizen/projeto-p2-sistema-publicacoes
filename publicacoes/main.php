<?php
// Página inicial do sistema de publicações.
session_start();

// Conta quantas vezes a página inicial foi aberta nesta sessão.
if (!isset($_SESSION['acessos_inicio'])) {
    $_SESSION['acessos_inicio'] = 0;
}
$_SESSION['acessos_inicio']++; // incremento: registra mais uma visita
$acessos = $_SESSION['acessos_inicio'];

$paginas = [
    "Autor" => "pagina_autor.php",
    "Classificação" => "pagina_classificacao.php",
    "Convidado" => "pagina_convidado.php",
    "Divulgação" => "pagina_divulgacao.php",
    "Publicação" => "pagina_publicacao.php"
];

// Exemplo de operador ternário aplicado ao estado da sessão.
$mensagemAcessos = ($acessos > 1) ? "Você já visitou esta página $acessos vezes nesta sessão." : "Esta é sua primeira visita nesta sessão.";
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projeto Publicações</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
    <div class="container">
        <h1>Sistema de Publicações</h1>
        <h2>Bem-vindo ao sistema!</h2>
        <p>Escolha uma opção abaixo:</p>

        <nav class="menu-links">
            <?php
            // O foreach percorre as opções cadastradas no array.
            foreach ($paginas as $nome => $arquivo) {
                echo "<a href='paginas/" . htmlspecialchars($arquivo, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . "</a>";
            }
            ?>
        </nav>

        <p><small><?php echo htmlspecialchars($mensagemAcessos, ENT_QUOTES, 'UTF-8'); ?></small></p>
        <hr>
        <footer>
            <p><small>Projeto desenvolvido para Linguagem de Programação IV.</small></p>
        </footer>
    </div>
</body>
</html>