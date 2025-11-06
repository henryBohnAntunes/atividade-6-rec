<?php
require_once __DIR__ . '/db.php';

$posicoes = ['GOL', 'ZAG', 'LAT', 'MEI', 'ATA'];
$mensagem = '';
$lim = 10;
$pagina = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($pagina - 1) * $lim;

$filtro_nome = trim($_GET['nome'] ?? '');
$filtro_pos = trim($_GET['posicao'] ?? '');
$filtro_time = intval($_GET['time_id'] ?? 0);

$pdo = getPDO();

if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && isset($_GET['time_id'])) {
    $tid = intval($_GET['time_id']);
    $s = $pdo->prepare('SELECT nome, numero_camisa FROM jogadores WHERE time_id = ? ORDER BY nome');
    $s->execute([$tid]);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($s->fetchAll());
    exit;
}

$times = $pdo->query('SELECT id, nome FROM times ORDER BY nome')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $nome = trim($_POST['nome'] ?? '');
    $pos = $_POST['posicao'] ?? '';
    $num = intval($_POST['numero_camisa'] ?? 0);
    $time_id = intval($_POST['time_id'] ?? 0);

    if ($nome === '' || !in_array($pos, $posicoes) || $num < 1 || $num > 99 || $time_id < 1) {
        $mensagem = 'Preencha todos os campos corretamente!';
    } else {
        try {
            $st = $pdo->prepare('INSERT INTO jogadores (nome, posicao, numero_camisa, time_id) VALUES (?, ?, ?, ?)');
            $st->execute([$nome, $pos, $num, $time_id]);
            $mensagem = 'Jogador cadastrado!';
        } catch (Exception $e) {
            $mensagem = 'Erro ao cadastrar jogador.';
        }
    }
}

if (isset($_POST['edit_id'])) {
    $id = intval($_POST['edit_id']);
    $nome = trim($_POST['edit_nome'] ?? '');
    $pos = $_POST['edit_posicao'] ?? '';
    $num = intval($_POST['edit_numero_camisa'] ?? 0);
    $time_id = intval($_POST['edit_time_id'] ?? 0);

    if ($nome === '' || !in_array($pos, $posicoes) || $num < 1 || $num > 99 || $time_id < 1) {
        $mensagem = 'Preencha todos os campos corretamente!';
    } else {
        try {
            $st = $pdo->prepare('UPDATE jogadores SET nome=?, posicao=?, numero_camisa=?, time_id=? WHERE id=?');
            $st->execute([$nome, $pos, $num, $time_id, $id]);
            $mensagem = 'Jogador atualizado!';
        } catch (Exception $e) {
            $mensagem = 'Erro ao atualizar jogador.';
        }
    }
}

if (isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    try {
        $st = $pdo->prepare('DELETE FROM jogadores WHERE id=?');
        $st->execute([$id]);
        $mensagem = 'Jogador excluído!';
    } catch (Exception $e) {
        $mensagem = 'Erro ao excluir jogador.';
    }
}

$where = [];
$params = [];

if ($filtro_nome !== '') {
    $where[] = 'j.nome LIKE ?';
    $params[] = "%$filtro_nome%";
}

if ($filtro_pos !== '' && in_array($filtro_pos, $posicoes)) {
    $where[] = 'j.posicao = ?';
    $params[] = $filtro_pos;
}

if ($filtro_time > 0) {
    $where[] = 'j.time_id = ?';
    $params[] = $filtro_time;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = $pdo->prepare("SELECT COUNT(*) FROM jogadores j $whereSQL");
$total->execute($params);
$totalRows = $total->fetchColumn();

$sql = "SELECT j.*, t.nome as time_nome FROM jogadores j JOIN times t ON j.time_id = t.id $whereSQL ORDER BY j.nome LIMIT $lim OFFSET $off";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jogadores = $stmt->fetchAll();
$totalPages = $totalRows ? ceil($totalRows / $lim) : 1;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Jogadores</title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background: #eee; }
        .msg { color: red; }
    </style>
    <script>
        function carregarJogadores() {
            var timeId = document.getElementById('time_id').value;
            var jogadorSelect = document.getElementById('jogador_nome');
            jogadorSelect.innerHTML = '<option value="">Carregando...</option>';
            if (!timeId) {
                jogadorSelect.innerHTML = '<option value="">Selecione o jogador</option>';
                return;
            }
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'players.php?ajax=1&time_id=' + timeId, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    var jogadores = JSON.parse(xhr.responseText);
                    var options = '<option value="">Selecione o jogador</option>';
                    for (var i = 0; i < jogadores.length; i++) {
                        var n = jogadores[i].nome.replace(/"/g, '&quot;');
                        options += '<option value="' + n + '">' + jogadores[i].nome + ' (Camisa ' + jogadores[i].numero_camisa + ')</option>';
                    }
                    jogadorSelect.innerHTML = options;
                } else {
                    jogadorSelect.innerHTML = '<option value="">Erro ao carregar</option>';
                }
            };
            xhr.send();
        }
    </script>
</head>
<body>

    <h1>Jogadores</h1>

    <?php if ($mensagem): ?>
        <p class="msg"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <form method="get">
        <input type="text" name="nome" placeholder="Filtrar por nome" value="<?= htmlspecialchars($filtro_nome) ?>">
        <select name="posicao">
            <option value="">Todas posições</option>
            <?php foreach ($posicoes as $p): ?>
                <option value="<?= $p ?>"<?= $filtro_pos === $p ? ' selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
        </select>
        <select name="time_id">
            <option value="0">Todos os times</option>
            <?php foreach ($times as $t): ?>
                <option value="<?= $t['id'] ?>"<?= $filtro_time == $t['id'] ? ' selected' : '' ?>><?= htmlspecialchars($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filtrar</button>
    </form>

    <h2>Cadastrar novo jogador</h2>
    <form method="post" id="cadastroJogador">
        <select name="time_id" id="time_id" required onchange="carregarJogadores()">
            <option value="">Selecione o time</option>
            <?php foreach ($times as $t): ?>
                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="nome" id="jogador_nome" required>
            <option value="">Selecione o jogador</option>
        </select>

        <select name="posicao" required>
            <option value="">Posição</option>
            <?php foreach ($posicoes as $p): ?>
                <option value="<?= $p ?>"><?= $p ?></option>
            <?php endforeach; ?>
        </select>

        <input type="number" name="numero_camisa" min="1" max="99" placeholder="Nº Camisa" required>
        <button type="submit" name="add">Cadastrar</button>
    </form>

    <h2>Lista de jogadores</h2>

    <table>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Posição</th>
            <th>Nº</th>
            <th>Time</th>
            <th>Ações</th>
        </tr>
        <?php foreach ($jogadores as $j): ?>
            <tr>
                <form method="post">
                    <td><?= $j['id'] ?></td>
                    <td><input type="text" name="edit_nome" value="<?= htmlspecialchars($j['nome']) ?>" required></td>
                    <td>
                        <select name="edit_posicao" required>
                            <?php foreach ($posicoes as $p): ?>
                                <option value="<?= $p ?>"<?= $j['posicao'] === $p ? ' selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="edit_numero_camisa" min="1" max="99" value="<?= $j['numero_camisa'] ?>" required></td>
                    <td>
                        <select name="edit_time_id" required>
                            <?php foreach ($times as $t): ?>
                                <option value="<?= $t['id'] ?>"<?= $j['time_id'] == $t['id'] ? ' selected' : '' ?>><?= htmlspecialchars($t['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <button type="submit" name="edit_id" value="<?= $j['id'] ?>">Salvar</button>
                        <button type="submit" name="delete_id" value="<?= $j['id'] ?>" onclick="return confirm('Excluir este jogador?')">Excluir</button>
                    </td>
                </form>
            </tr>
        <?php endforeach; ?>
    </table>

    <div>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&nome=<?= urlencode($filtro_nome) ?>&posicao=<?= urlencode($filtro_pos) ?>&time_id=<?= $filtro_time ?>"<?= $i === $pagina ? ' style="font-weight:bold"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </div>

</body>
</html>