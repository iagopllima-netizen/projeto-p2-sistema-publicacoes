<?php
require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/../classes/classe_classificacao.php';
require_once __DIR__ . '/../classes/funcoes.php';

$mensagem = '';
$tipoAlerta = 'sucesso';
$registroEdicao = null;

// 1. DELEÇÃO (DELETE) via GET (?excluir=ID)
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $conexao->prepare("DELETE FROM classificacao WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Classificação excluída com sucesso!';
    } catch (PDOException $e) {
        $mensagem = 'Não foi possível excluir: esta classificação está vinculada a um autor.';
        $tipoAlerta = 'erro';
    }
}

// 2. CARREGAR REGISTRO PARA EDIÇÃO via GET (?editar=ID)
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conexao->prepare("SELECT * FROM classificacao WHERE id = :id");
    $stmt->execute([':id' => $idEditar]);
    $registroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. INSERÇÃO (INSERT) OU ATUALIZAÇÃO (UPDATE) via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nome = limpar_texto($_POST['nome'] ?? '');

    if ($nome !== '') {
        $objeto = new Classificacao($nome);

        if ($id > 0) {
            // Atualização (UPDATE)
            $stmt = $conexao->prepare("UPDATE classificacao SET nome = :nome WHERE id = :id");
            $stmt->execute([':nome' => $objeto->nome, ':id' => $id]);
            $mensagem = 'Classificação atualizada com sucesso!';
        } else {
            // Inserção (INSERT)
            $stmt = $conexao->prepare("INSERT INTO classificacao (nome) VALUES (:nome)");
            $stmt->execute([':nome' => $objeto->nome]);
            $mensagem = 'Classificação cadastrada no banco com sucesso!';
        }
    } else {
        $mensagem = 'Informe o nome da classificação.';
        $tipoAlerta = 'erro';
    }
}

// 4. LEITURA E APRESENTAÇÃO DE REGISTROS (SELECT)
$stmtLista = $conexao->query("SELECT * FROM classificacao ORDER BY id DESC");
$classificacoes = $stmtLista->fetchAll(PDO::FETCH_ASSOC);
$total = count($classificacoes);
$textoTotal = ($total > 0) ? "Total de classificações no banco: $total" : 'Ainda não há classificações cadastradas.';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Classificação</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1><?php echo ($registroEdicao !== null) ? 'Editar Classificação' : 'Cadastro de Classificação'; ?></h1>

        <nav class="menu-links">
            <a href="../main.php">Início</a>
            <a href="pagina_autor.php">Autor</a>
            <a href="pagina_convidado.php">Convidado</a>
            <a href="pagina_divulgacao.php">Divulgação</a>
            <a href="pagina_publicacao.php">Publicação</a>
        </nav>

        <hr>

        <?php echo renderizar_alerta($mensagem, $tipoAlerta); ?>

        <form method="post" action="pagina_classificacao.php">
            <input type="hidden" name="id" value="<?php echo $registroEdicao['id'] ?? 0; ?>">

            <div class="campo-grupo">
                <label for="nome">Nome da Classificação:</label>
                <input type="text" name="nome" id="nome"
                       value="<?php echo htmlspecialchars($registroEdicao['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Autor Principal, Coautor, Revisor..." required>
            </div>

            <div>
                <button type="submit">
                    <?php echo ($registroEdicao !== null) ? 'Salvar Alterações' : 'Cadastrar Classificação'; ?>
                </button>
                <?php if ($registroEdicao !== null): ?>
                    <a href="pagina_classificacao.php" class="btn-cancelar">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <h2>Classificações cadastradas</h2>
        <p><small><?php echo htmlspecialchars($textoTotal, ENT_QUOTES, 'UTF-8'); ?></small></p>

        <?php if ($total > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Classificação</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 0;
                    while ($i < $total):
                        $item = $classificacoes[$i];
                    ?>
                        <tr>
                            <td><?php echo $item['id']; ?></td>
                            <td><?php echo htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="acoes">
                                <a href="?editar=<?php echo $item['id']; ?>" class="btn-acao btn-editar">Editar</a>
                                <a href="?excluir=<?php echo $item['id']; ?>" class="btn-acao btn-excluir"
                                   onclick="return confirm('Deseja realmente excluir esta classificação?');">Excluir</a>
                            </td>
                        </tr>
                    <?php
                        $i++;
                    endwhile;
                    ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>