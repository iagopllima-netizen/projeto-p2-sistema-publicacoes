<?php
require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/../classes/classe_publicacao.php';
require_once __DIR__ . '/../classes/funcoes.php';

$mensagem = '';
$tipoAlerta = 'sucesso';
$registroEdicao = null;

// 1. DELEÇÃO (DELETE)
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $conexao->prepare("DELETE FROM publicacao WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Publicação excluída com sucesso!';
    } catch (PDOException $e) {
        $mensagem = 'Erro ao excluir publicação.';
        $tipoAlerta = 'erro';
    }
}

// 2. CARREGAR REGISTRO PARA EDIÇÃO
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conexao->prepare("SELECT * FROM publicacao WHERE id = :id");
    $stmt->execute([':id' => $idEditar]);
    $registroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. INSERÇÃO (INSERT) OU ATUALIZAÇÃO (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $titulo = limpar_texto($_POST['titulo'] ?? '');
    $ano = isset($_POST['ano']) ? (int) $_POST['ano'] : 0;
    $idTipo = isset($_POST['id_tipo_publicacao']) ? (int) $_POST['id_tipo_publicacao'] : 0;
    $idAutor = isset($_POST['id_autores']) ? (int) $_POST['id_autores'] : 0;
    $idDivulgacao = isset($_POST['id_divulgacao']) ? (int) $_POST['id_divulgacao'] : 0;

    if ($titulo !== '' && $ano > 0 && $idTipo > 0 && $idAutor > 0 && $idDivulgacao > 0) {
        $objeto = new Publicacao($titulo, $idTipo, $ano);

        if ($id > 0) {
            $sql = "UPDATE publicacao 
                    SET titulo = :titulo, ano = :ano, id_divulgacao = :id_divulgacao, id_autores = :id_autores, id_tipo_publicacao = :id_tipo_publicacao 
                    WHERE id = :id";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':titulo' => $objeto->titulo,
                ':ano' => $objeto->data,
                ':id_divulgacao' => $idDivulgacao,
                ':id_autores' => $idAutor,
                ':id_tipo_publicacao' => $objeto->tipo,
                ':id' => $id
            ]);
            $mensagem = 'Publicação atualizada com sucesso!';
        } else {
            $sql = "INSERT INTO publicacao (titulo, ano, id_divulgacao, id_autores, id_tipo_publicacao) 
                    VALUES (:titulo, :ano, :id_divulgacao, :id_autores, :id_tipo_publicacao)";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':titulo' => $objeto->titulo,
                ':ano' => $objeto->data,
                ':id_divulgacao' => $idDivulgacao,
                ':id_autores' => $idAutor,
                ':id_tipo_publicacao' => $objeto->tipo
            ]);
            $mensagem = 'Publicação cadastrada no banco com sucesso!';
        }
    } else {
        $mensagem = 'Preencha todos os campos e selecione o tipo, o autor e a divulgação.';
        $tipoAlerta = 'erro';
    }
}

// Busca registros das 3 tabelas estrangeiras para preencher os <select>
$listaTipos = $conexao->query("SELECT id, descricao FROM tipo_publicacao ORDER BY descricao ASC")->fetchAll(PDO::FETCH_ASSOC);
$listaAutores = $conexao->query("SELECT id, nome FROM autores ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$listaDivulgacoes = $conexao->query("SELECT id, nome FROM divulgacao ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// 4. LEITURA DE REGISTROS COM MÚLTIPLOS JOINS (SELECT)
$sqlLista = "SELECT p.id, p.titulo, p.ano,
                    t.descricao AS tipo_descricao,
                    a.nome AS autor_nome,
                    d.nome AS divulgacao_nome
             FROM publicacao p
             INNER JOIN tipo_publicacao t ON p.id_tipo_publicacao = t.id
             INNER JOIN autores a ON p.id_autores = a.id
             INNER JOIN divulgacao d ON p.id_divulgacao = d.id
             ORDER BY p.id DESC";
$publicacoes = $conexao->query($sqlLista)->fetchAll(PDO::FETCH_ASSOC);

$total = count($publicacoes);
$proximoNumero = $total + 1; // operador aritmético de adição
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Publicação</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1><?php echo ($registroEdicao !== null) ? 'Editar Publicação' : 'Cadastro de Publicação'; ?></h1>

        <nav class="menu-links">
            <a href="../main.php">Início</a>
            <a href="pagina_autor.php">Autor</a>
            <a href="pagina_classificacao.php">Classificação</a>
            <a href="pagina_convidado.php">Convidado</a>
            <a href="pagina_divulgacao.php">Divulgação</a>
        </nav>

        <hr>

        <?php echo renderizar_alerta($mensagem, $tipoAlerta); ?>

        <?php if (count($listaAutores) === 0 || count($listaDivulgacoes) === 0): ?>
            <div class="alerta alerta-erro">
                Certifique-se de ter pelo menos um <strong>Autor</strong> e uma <strong>Divulgação</strong> cadastrados antes de registrar uma publicação.
            </div>
        <?php endif; ?>

        <form method="post" action="pagina_publicacao.php">
            <input type="hidden" name="id" value="<?php echo $registroEdicao['id'] ?? 0; ?>">

            <div class="campo-grupo">
                <label for="titulo">Título da Publicação:</label>
                <input type="text" name="titulo" id="titulo"
                       value="<?php echo htmlspecialchars($registroEdicao['titulo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Dom Casmurro, Arquitetura de Software..." required>
            </div>

            <div class="campo-grupo">
                <label for="ano">Ano de Publicação:</label>
                <input type="number" name="ano" id="ano" min="1500" max="2100"
                       value="<?php echo htmlspecialchars($registroEdicao['ano'] ?? date('Y'), ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="campo-grupo">
                <label for="id_tipo_publicacao">Tipo de Publicação:</label>
                <select name="id_tipo_publicacao" id="id_tipo_publicacao" required>
                    <option value="">Selecione o tipo...</option>
                    <?php foreach ($listaTipos as $tipo): ?>
                        <option value="<?php echo $tipo['id']; ?>"
                            <?php echo (isset($registroEdicao['id_tipo_publicacao']) && $registroEdicao['id_tipo_publicacao'] == $tipo['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tipo['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo-grupo">
                <label for="id_autores">Autor:</label>
                <select name="id_autores" id="id_autores" required>
                    <option value="">Selecione o autor...</option>
                    <?php foreach ($listaAutores as $autor): ?>
                        <option value="<?php echo $autor['id']; ?>"
                            <?php echo (isset($registroEdicao['id_autores']) && $registroEdicao['id_autores'] == $autor['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($autor['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo-grupo">
                <label for="id_divulgacao">Evento de Divulgação:</label>
                <select name="id_divulgacao" id="id_divulgacao" required>
                    <option value="">Selecione o evento de divulgação...</option>
                    <?php foreach ($listaDivulgacoes as $div): ?>
                        <option value="<?php echo $div['id']; ?>"
                            <?php echo (isset($registroEdicao['id_divulgacao']) && $registroEdicao['id_divulgacao'] == $div['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($div['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <button type="submit">
                    <?php echo ($registroEdicao !== null) ? 'Salvar Alterações' : 'Cadastrar Publicação'; ?>
                </button>
                <?php if ($registroEdicao !== null): ?>
                    <a href="pagina_publicacao.php" class="btn-cancelar">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <h2>Publicações cadastradas</h2>
        <p><small>Total de publicações no banco: <?php echo $total; ?> | Próximo número: <?php echo $proximoNumero; ?></small></p>

        <?php if ($total > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Título</th>
                        <th>Ano</th>
                        <th>Tipo</th>
                        <th>Autor</th>
                        <th>Divulgação</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $numero = 0;
                    $faltamExibir = $total;
                    foreach ($publicacoes as $publicacao):
                        $numero++;
                    ?>
                        <tr>
                            <td><?php echo $numero; ?></td>
                            <td><?php echo htmlspecialchars($publicacao['titulo'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($publicacao['ano'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($publicacao['tipo_descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($publicacao['autor_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($publicacao['divulgacao_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="acoes">
                                <a href="?editar=<?php echo $publicacao['id']; ?>" class="btn-acao btn-editar">Editar</a>
                                <a href="?excluir=<?php echo $publicacao['id']; ?>" class="btn-acao btn-excluir"
                                   onclick="return confirm('Deseja realmente excluir esta publicação?');">Excluir</a>
                            </td>
                        </tr>
                    <?php
                        $faltamExibir--;
                    endforeach;
                    ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhuma publicação cadastrada ainda.</p>
        <?php endif; ?>
    </div>
</body>
</html>