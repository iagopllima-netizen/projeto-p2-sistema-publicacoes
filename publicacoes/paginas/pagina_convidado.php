<?php
require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/../classes/classe_convidado.php';
require_once __DIR__ . '/../classes/funcoes.php';

$mensagem = '';
$tipoAlerta = 'sucesso';
$registroEdicao = null;

// 1. DELEÇÃO (DELETE)
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $conexao->prepare("DELETE FROM convidados WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Convidado excluído com sucesso!';
    } catch (PDOException $e) {
        $mensagem = 'Não foi possível excluir: este convidado está vinculado a um evento de divulgação.';
        $tipoAlerta = 'erro';
    }
}

// 2. CARREGAR REGISTRO PARA EDIÇÃO
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conexao->prepare("SELECT * FROM convidados WHERE id = :id");
    $stmt->execute([':id' => $idEditar]);
    $registroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. INSERÇÃO (INSERT) OU ATUALIZAÇÃO (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nome = limpar_texto($_POST['nome'] ?? '');
    $email = limpar_texto($_POST['email'] ?? '');
    $tipo = limpar_texto($_POST['tipo'] ?? '');
    $instituicao = limpar_texto($_POST['instituicao'] ?? '');

    if ($nome !== '' && $tipo !== '' && $instituicao !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Instancia Convidado (herda nome e email de Pessoa) e aplica o método definir_instituicao
        $objeto = new Convidado($nome, $email, $tipo);
        $objeto->definir_instituicao($instituicao);

        if ($id > 0) {
            $sql = "UPDATE convidados SET nome = :nome, email = :email, tipo = :tipo, instituicao = :instituicao WHERE id = :id";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':email' => $objeto->email,
                ':tipo' => $objeto->tipo,
                ':instituicao' => $objeto->instituicao,
                ':id' => $id
            ]);
            $mensagem = 'Convidado atualizado com sucesso!';
        } else {
            $sql = "INSERT INTO convidados (nome, email, tipo, instituicao) VALUES (:nome, :email, :tipo, :instituicao)";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':email' => $objeto->email,
                ':tipo' => $objeto->tipo,
                ':instituicao' => $objeto->instituicao
            ]);
            $mensagem = 'Convidado cadastrado no banco com sucesso!';
        }
    } else {
        $mensagem = 'Preencha todos os campos e informe um e-mail válido.';
        $tipoAlerta = 'erro';
    }
}

// 4. LEITURA DE REGISTROS (SELECT)
$stmtLista = $conexao->query("SELECT * FROM convidados ORDER BY id ASC");
$convidados = $stmtLista->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Convidado</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1><?php echo ($registroEdicao !== null) ? 'Editar Convidado' : 'Cadastro de Convidado'; ?></h1>

        <nav class="menu-links">
            <a href="../main.php">Início</a>
            <a href="pagina_autor.php">Autor</a>
            <a href="pagina_classificacao.php">Classificação</a>
            <a href="pagina_divulgacao.php">Divulgação</a>
            <a href="pagina_publicacao.php">Publicação</a>
        </nav>

        <hr>

        <?php echo renderizar_alerta($mensagem, $tipoAlerta); ?>

        <form method="post" action="pagina_convidado.php">
            <input type="hidden" name="id" value="<?php echo $registroEdicao['id'] ?? 0; ?>">

            <div class="campo-grupo">
                <label for="nome">Nome:</label>
                <input type="text" name="nome" id="nome"
                       value="<?php echo htmlspecialchars($registroEdicao['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Carlos Drummond" required>
            </div>

            <div class="campo-grupo">
                <label for="email">E-mail:</label>
                <input type="email" name="email" id="email"
                       value="<?php echo htmlspecialchars($registroEdicao['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="convidado@email.com" required>
            </div>

            <div class="campo-grupo">
                <label for="tipo">Tipo:</label>
                <input type="text" name="tipo" id="tipo"
                       value="<?php echo htmlspecialchars($registroEdicao['tipo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Palestrante, Crítico, Jornalista..." required>
            </div>

            <div class="campo-grupo">
                <label for="instituicao">Instituição:</label>
                <input type="text" name="instituicao" id="instituicao"
                       value="<?php echo htmlspecialchars($registroEdicao['instituicao'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Universidade Federal, Editora..." required>
            </div>

            <div>
                <button type="submit">
                    <?php echo ($registroEdicao !== null) ? 'Salvar Alterações' : 'Cadastrar Convidado'; ?>
                </button>
                <?php if ($registroEdicao !== null): ?>
                    <a href="pagina_convidado.php" class="btn-cancelar">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <h2>Convidados cadastrados</h2>

        <?php if (count($convidados) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Tipo</th>
                        <th>Instituição</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // For exibe os convidados do mais recente para o mais antigo.
                    for ($i = count($convidados) - 1; $i >= 0; $i--):
                        $convidado = $convidados[$i];
                    ?>
                        <tr>
                            <td><?php echo $convidado['id']; ?></td>
                            <td><?php echo htmlspecialchars($convidado['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($convidado['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($convidado['tipo'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($convidado['instituicao'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="acoes">
                                <a href="?editar=<?php echo $convidado['id']; ?>" class="btn-acao btn-editar">Editar</a>
                                <a href="?excluir=<?php echo $convidado['id']; ?>" class="btn-acao btn-excluir"
                                   onclick="return confirm('Deseja realmente excluir este convidado?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum convidado cadastrado ainda.</p>
        <?php endif; ?>
    </div>
</body>
</html>