<?php
// Carrega o cabeçalho
$path = 'goodies/header.php';
if (file_exists($path)) {
    require_once($path);
} else {
    die('Erro interno do servidor: por favor, tente novamente mais tarde (Código: 8).');
}

// Verifica permissões de administrador
if (!isset($_SESSION['username']) || $_SESSION['Tipo_USER'] !== 'Admin') {
    die('Acesso negado. Apenas administradores podem acessar esta página.');
}



if(!empty($_POST)){
	// Inclui o arquivo DatabaseManager.php
	$path = 'goodies/DatabaseManager.php';
	if (file_exists($path)) {
		require_once($path);
	} else {
		die('Erro interno do servidor: por favor, tente novamente mais tarde (Código: 11).');
	}

	// Conecta ao banco de dados
	$myDb = establishDbConnection();
	if (is_string($myDb)) {
		die('A aplicação web não está a funcionar corretamente no momento. Por favor, tente novamente mais tarde.');
	}
	if (!empty($_POST) && isset($_POST['id_users'], $_POST['user_type'])) {
    $userId = intval($_POST['id_users']); // Garante que é um número inteiro
    $userType = in_array($_POST['user_type'], ['Client', 'Admin', 'Client,Admin']) ? $_POST['user_type'] : 'Client';

    // Impede que o administrador remova seu próprio privilégio
    if ($userId === $_SESSION['id_users'] && $userType !== 'Admin' && $userType !== 'Client,Admin') {
        echo "<p class='error-message'>Não pode remover seu próprio privilégio de administrador!</p>";
    } else {
        //  Prepara e executa a query manualmente
        $query = "UPDATE user SET Tipo_USER = ? WHERE id_users = ?";
        $stmt = mysqli_prepare($myDb, $query);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $userType, $userId);
            $execute = mysqli_stmt_execute($stmt);

            // Validação com `mysqli_stmt_affected_rows`
            if ($execute) {
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    echo "<p class='success-message'>Tipo de utilizador atualizado com sucesso!</p>";

                    // Atualiza a sessão se o usuário atual alterou seu próprio tipo
                    if ($userId === $_SESSION['id_users']) {
                        $_SESSION['Tipo_USER'] = $userType;
                    }
                } else {
                    echo "<p class='warning-message'>Nenhuma alteração foi feita. O tipo de utilizador já estava definido como '$userType'.</p>";
                }
            } else {
                echo "<p class='error-message'>Erro ao executar a query de atualização. Erro: " . mysqli_stmt_error($stmt) . "</p>";
            }

            mysqli_stmt_close($stmt);
        } else {
            echo "<p class='error-message'>Falha ao preparar a query: " . mysqli_error($myDb) . "</p>";
        }
    }
}

// Redefine `$result` para listar os utilizadores
$query = "SELECT id_users, username, email, Tipo_USER FROM user";
$result = executeQuery($myDb, $query, [], []);

if (!$result || is_string($result)) {
    die("<p class='error-message'>Erro ao carregar os utilizadores. Por favor, tente novamente mais tarde.</p>");
}

// Fecha a conexão com o banco de dados
endDbConnection($myDb);
}



?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestão de Utilizadores</title>
    <style>
        .success-message {
            color: green;
            margin-top: 10px;
        }

        .error-message {
            color: red;
            margin-top: 10px;
        }

        .warning-message {
            color: orange;
            margin-top: 10px;
        }

        table {
            width: 80%;
            margin: 20px auto;
            border-collapse: collapse;
        }

        table, th, td {
            border: 1px solid #ccc;
        }

        th, td {
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: #f4f4f4;
        }

        form {
            margin: 0;
        }

        select {
            padding: 5px;
        }

        button {
            margin-top: 5px;
            padding: 5px 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>
<h1>Gestão de Utilizadores</h1>
<p>Aqui, pode visualizar e alterar os tipos de utilizador.</p>

<table>
    <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Email</th>
        <th>Tipo de Utilizador</th>
        <th>Ação</th>
    </tr>
    <?php while ($user = mysqli_fetch_assoc($result)) : ?>
        <tr>
            <td><?= htmlspecialchars($user['id_users']) ?></td>
            <td><?= htmlspecialchars($user['username']) ?></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td><?= htmlspecialchars($user['Tipo_USER']) ?></td>
            <td>
                <form action="" method="POST">
                    <input type="hidden" name="id_users" value="<?= htmlspecialchars($user['id_users']) ?>">
                    <select name="user_type">
                        <option value="Client" <?= $user['Tipo_USER'] === 'Client' ? 'selected' : '' ?>>Client</option>
                        <option value="Admin" <?= $user['Tipo_USER'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="Client,Admin" <?= $user['Tipo_USER'] === 'Client,Admin' ? 'selected' : '' ?>>Client,Admin</option>
                    </select>
                    <button type="submit">Atualizar</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
