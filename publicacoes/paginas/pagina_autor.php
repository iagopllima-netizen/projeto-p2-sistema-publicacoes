<?php
require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/../classes/classe_autor.php';
require_once __DIR__ . '/../classes/funcoes.php';

$mensagem = '';
$tipoAlerta = 'sucesso';
$registroEdicao = null;

// 1. DELEÇÃO (DELETE)
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $conexao->prepare("DELETE FROM autores WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Autor excluído com sucesso!';
    } catch (PDOException $e) {
        $mensagem = 'Não foi possível excluir este autor.';
        $tipoAlerta = 'erro';
    }
}

// 2. CARREGAR REGISTRO PARA EDIÇÃO
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conexao->prepare("SELECT * FROM autores WHERE id = :id");
    $stmt->execute([':id' => $idEditar]);
    $registroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. INSERÇÃO (INSERT) OU ATUALIZAÇÃO (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nome = limpar_texto($_POST['nome'] ?? '');
    $email = limpar_texto($_POST['email'] ?? '');
    $idClassificacao = isset($_POST['id_classificacao']) ? (int) $_POST['id_classificacao'] : 0;

    if ($nome !== '' && $idClassificacao > 0 && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Instancia Autor (herda nome e email de Pessoa)
        $objeto = new Autor($nome, $email, $idClassificacao);

        if ($id > 0) {
            $sql = "UPDATE autores SET nome = :nome, email = :email, id_classificacao = :id_classificacao WHERE id = :id";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':email' => $objeto->email,
                ':id_classificacao' => $objeto->tipo,
                ':id' => $id
            ]);
            $mensagem = 'Autor atualizado com sucesso!';
        } else {
            $sql = "INSERT INTO autores (nome, email, id_classificacao) VALUES (:nome, :email, :id_classificacao)";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':email' => $objeto->email,
                ':id_classificacao' => $objeto->tipo
            ]);
            $mensagem = 'Autor cadastrado no banco com sucesso!';
        }
    } else {
        $mensagem = 'Preencha todos os campos, selecione uma classificação e informe um e-mail válido.';
        $tipoAlerta = 'erro';
    }
}

// Busca classificações cadastradas para preencher o <select> (Chave Estrangeira)
$stmtClass = $conexao->query("SELECT id, nome FROM classificacao ORDER BY nome ASC");
$listaClassificacoes = $stmtClass->fetchAll(PDO::FETCH_ASSOC);

// 4. LEITURA DE REGISTROS COM JOIN (SELECT)
$sqlLista = "SELECT a.id, a.nome, a.email, a.id_classificacao, c.nome AS classificacao_nome
             FROM autores a
             INNER JOIN classificacao c ON a.id_classificacao = c.id
             ORDER BY a.id DESC";
$autores = $conexao->query($sqlLista)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Autor</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1><?php echo ($registroEdicao !== null) ? 'Editar Autor' : 'Cadastro de Autor'; ?></h1>

        <nav class="menu-links">
            <a href="../main.php">Início</a>
            <a href="pagina_classificacao.php">Classificação</a>
            <a href="pagina_convidado.php">Convidado</a>
            <a href="pagina_divulgacao.php">Divulgação</a>
            <a href="pagina_publicacao.php">Publicação</a>
        </nav>

        <hr>

        <?php echo renderizar_alerta($mensagem, $tipoAlerta); ?>

        <?php if (count($listaClassificacoes) === 0): ?>
            <div class="alerta alerta-erro">
                Cadastre pelo menos uma <strong>Classificação</strong> antes de cadastrar um autor.
            </div>
        <?php endif; ?>

        <form method="post" action="pagina_autor.php">
            <input type="hidden" name="id" value="<?php echo $registroEdicao['id'] ?? 0; ?>">

            <div class="campo-grupo">
                <label for="nome">Nome:</label>
                <input type="text" name="nome" id="nome"
                       value="<?php echo htmlspecialchars($registroEdicao['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Machado de Assis" required>
            </div>

            <div class="campo-grupo">
                <label for="email">E-mail:</label>
                <input type="email" name="email" id="email"
                       value="<?php echo htmlspecialchars($registroEdicao['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="autor@email.com" required>
            </div>

            <div class="campo-grupo">
                <label for="id_classificacao">Classificação:</label>
                <select name="id_classificacao" id="id_classificacao" required>
                    <option value="">Selecione uma classificação...</option>
                    <?php foreach ($listaClassificacoes as $class): ?>
                        <option value="<?php echo $class['id']; ?>"
                            <?php echo (isset($registroEdicao['id_classificacao']) && $registroEdicao['id_classificacao'] == $class['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <button type="submit">
                    <?php echo ($registroEdicao !== null) ? 'Salvar Alterações' : 'Cadastrar Autor'; ?>
                </button>
                <?php if ($registroEdicao !== null): ?>
                    <a href="pagina_autor.php" class="btn-cancelar">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <h2>Autores cadastrados</h2>

        <?php if (count($autores) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Classificação / Papel</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($autores as $autor):
                        switch (strtolower($autor['classificacao_nome'])) {
                            case 'coautor': $descricaoTipo = 'Coautor (Participa como coautor)'; break;
                            case 'revisor': $descricaoTipo = 'Revisor (Participa como revisor)'; break;
                            case 'autor principal': $descricaoTipo = 'Autor Principal (Responsável pela obra)'; break;
                            default: $descricaoTipo = $autor['classificacao_nome'];
                        }
                    ?>
                        <tr>
                            <td><?php echo $autor['id']; ?></td>
                            <td><?php echo htmlspecialchars($autor['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($autor['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($descricaoTipo, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="acoes">
                                <a href="?editar=<?php echo $autor['id']; ?>" class="btn-acao btn-editar">Editar</a>
                                <a href="?excluir=<?php echo $autor['id']; ?>" class="btn-acao btn-excluir"
                                   onclick="return confirm('Deseja realmente excluir este autor?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum autor cadastrado ainda.</p>
        <?php endif; ?>
    </div>
</body>
</html>