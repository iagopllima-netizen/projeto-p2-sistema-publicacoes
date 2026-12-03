<?php
require_once __DIR__ . '/../banco/conexao.php';
require_once __DIR__ . '/../classes/classe_divulgacao.php';
require_once __DIR__ . '/../classes/funcoes.php';

$mensagem = '';
$tipoAlerta = 'sucesso';
$registroEdicao = null;

// 1. DELEÇÃO (DELETE)
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $conexao->prepare("DELETE FROM divulgacao WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Divulgação excluída com sucesso!';
    } catch (PDOException $e) {
        $mensagem = 'Não foi possível excluir esta divulgação.';
        $tipoAlerta = 'erro';
    }
}

// 2. CARREGAR REGISTRO PARA EDIÇÃO
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conexao->prepare("SELECT * FROM divulgacao WHERE id = :id");
    $stmt->execute([':id' => $idEditar]);
    $registroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3. INSERÇÃO (INSERT) OU ATUALIZAÇÃO (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nome = limpar_texto($_POST['nome'] ?? '');
    $dataEvento = limpar_texto($_POST['data_evento'] ?? '');
    $localEvento = limpar_texto($_POST['local_evento'] ?? '');
    $detalhes = limpar_texto($_POST['detalhes'] ?? '');
    $idConvidados = isset($_POST['id_convidados']) ? (int) $_POST['id_convidados'] : 0;

    if ($nome === '' || $dataEvento === '' || $localEvento === '' || $idConvidados <= 0) {
        $mensagem = 'Preencha todos os campos obrigatórios e selecione um convidado.';
        $tipoAlerta = 'erro';
    } else {
        $objeto = new Divulgacao($nome, $dataEvento, $localEvento);

        if ($id > 0) {
            $sql = "UPDATE divulgacao 
                    SET nome = :nome, data_evento = :data_evento, local_evento = :local_evento, detalhes = :detalhes, id_convidados = :id_convidados 
                    WHERE id = :id";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':data_evento' => $objeto->data,
                ':local_evento' => $objeto->local,
                ':detalhes' => $detalhes,
                ':id_convidados' => $idConvidados,
                ':id' => $id
            ]);
            $mensagem = 'Divulgação atualizada com sucesso!';
        } else {
            $sql = "INSERT INTO divulgacao (nome, data_evento, local_evento, detalhes, id_convidados) 
                    VALUES (:nome, :data_evento, :local_evento, :detalhes, :id_convidados)";
            $stmt = $conexao->prepare($sql);
            $stmt->execute([
                ':nome' => $objeto->nome,
                ':data_evento' => $objeto->data,
                ':local_evento' => $objeto->local,
                ':detalhes' => $detalhes,
                ':id_convidados' => $idConvidados
            ]);
            $mensagem = 'Divulgação cadastrada no banco com sucesso!';
        }
    }
}

// Busca convidados cadastrados para preencher o <select> (Chave Estrangeira)
$listaConvidados = $conexao->query("SELECT id, nome FROM convidados ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// 4. LEITURA DE REGISTROS COM JOIN (SELECT)
$sqlLista = "SELECT d.id, d.nome, d.data_evento, d.local_evento, d.detalhes, c.nome AS convidado_nome
             FROM divulgacao d
             INNER JOIN convidados c ON d.id_convidados = c.id
             ORDER BY d.id DESC";
$divulgacoes = $conexao->query($sqlLista)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Divulgação</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1><?php echo ($registroEdicao !== null) ? 'Editar Divulgação' : 'Cadastro de Divulgação'; ?></h1>

        <nav class="menu-links">
            <a href="../main.php">Início</a>
            <a href="pagina_autor.php">Autor</a>
            <a href="pagina_classificacao.php">Classificação</a>
            <a href="pagina_convidado.php">Convidado</a>
            <a href="pagina_publicacao.php">Publicação</a>
        </nav>

        <hr>

        <?php echo renderizar_alerta($mensagem, $tipoAlerta); ?>

        <?php if (count($listaConvidados) === 0): ?>
            <div class="alerta alerta-erro">
                Cadastre pelo menos um <strong>Convidado</strong> antes de registrar uma divulgação.
            </div>
        <?php endif; ?>

        <form method="post" action="pagina_divulgacao.php">
            <input type="hidden" name="id" value="<?php echo $registroEdicao['id'] ?? 0; ?>">

            <div class="campo-grupo">
                <label for="nome">Nome do Evento:</label>
                <input type="text" name="nome" id="nome"
                       value="<?php echo htmlspecialchars($registroEdicao['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Lançamento na Bienal do Livro" required>
            </div>

            <div class="campo-grupo">
                <label for="data_evento">Data do Evento:</label>
                <input type="date" name="data_evento" id="data_evento"
                       value="<?php echo htmlspecialchars($registroEdicao['data_evento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="campo-grupo">
                <label for="local_evento">Local:</label>
                <input type="text" name="local_evento" id="local_evento"
                       value="<?php echo htmlspecialchars($registroEdicao['local_evento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Ex: Auditório Central, Livraria Cultura..." required>
            </div>

            <div class="campo-grupo">
                <label for="id_convidados">Convidado Principal:</label>
                <select name="id_convidados" id="id_convidados" required>
                    <option value="">Selecione um convidado...</option>
                    <?php foreach ($listaConvidados as $conv): ?>
                        <option value="<?php echo $conv['id']; ?>"
                            <?php echo (isset($registroEdicao['id_convidados']) && $registroEdicao['id_convidados'] == $conv['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($conv['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo-grupo">
                <label for="detalhes">Detalhes (opcional):</label>
                <textarea name="detalhes" id="detalhes" rows="3" placeholder="Informações adicionais sobre o evento..."><?php echo htmlspecialchars($registroEdicao['detalhes'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div>
                <button type="submit">
                    <?php echo ($registroEdicao !== null) ? 'Salvar Alterações' : 'Cadastrar Divulgação'; ?>
                </button>
                <?php if ($registroEdicao !== null): ?>
                    <a href="pagina_divulgacao.php" class="btn-cancelar">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <h2>Divulgações cadastradas</h2>

        <?php
        $i = 0;
        $total = count($divulgacoes);
        if ($total > 0):
        ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Evento</th>
                        <th>Data</th>
                        <th>Local</th>
                        <th>Convidado</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Do-while percorre os registros vindos do banco.
                    do {
                        $divulgacao = $divulgacoes[$i];
                    ?>
                        <tr>
                            <td><?php echo $divulgacao['id']; ?></td>
                            <td><?php echo htmlspecialchars($divulgacao['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo formatar_data_br($divulgacao['data_evento']); ?></td>
                            <td><?php echo htmlspecialchars($divulgacao['local_evento'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($divulgacao['convidado_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="acoes">
                                <a href="?editar=<?php echo $divulgacao['id']; ?>" class="btn-acao btn-editar">Editar</a>
                                <a href="?excluir=<?php echo $divulgacao['id']; ?>" class="btn-acao btn-excluir"
                                   onclick="return confirm('Deseja realmente excluir esta divulgação?');">Excluir</a>
                            </td>
                        </tr>
                    <?php
                        $i++;
                    } while ($i < $total);
                    ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhuma divulgação cadastrada ainda.</p>
        <?php endif; ?>
    </div>
</body>
</html>