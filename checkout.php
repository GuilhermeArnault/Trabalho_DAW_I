<br><br><br><br><br><br>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclui dependências
$headerPath = 'goodies/header.php';
if (file_exists($headerPath)) {
    require_once($headerPath);
} else {
    echo '<p style="color:red;">Erro interno do servidor: falha ao carregar cabeçalho.</p>';
    die();
}

$dbPath = 'goodies/DatabaseManager.php';
if (file_exists($dbPath)) {
    require_once($dbPath);
} else {
    echo '<p style="color:red;">Erro interno do servidor: falha ao carregar a base de dados.</p>';
    die();
}

// Conexão com a base de dados
$myDb = establishDbConnection();

// Função para validar as entradas
function validarEntradas($morada, $telefone, $metodo_pagamento, $payment_details, $total)
{
    if (empty($morada)) {
        return 'O campo "Morada" é obrigatório.';
    }
    if (empty($telefone)) {
        return 'O campo "Telefone" é obrigatório.';
    }
    if (empty($metodo_pagamento)) {
        return 'O campo "Método de Pagamento" é obrigatório.';
    }
    if ($total <= 0) {
        return 'O carrinho está vazio ou o total é inválido.';
    }
    if (!preg_match('/^\d{9}$/', $telefone)) {
        return 'Número de telefone inválido. Deve conter 9 dígitos.';
    }
    if ($metodo_pagamento === 'mbway') {
        if (empty($payment_details)) {
            return 'O campo "Número MB Way" é obrigatório.';
        }
        if (!preg_match('/^\d{9}$/', $payment_details)) {
            return 'Número MB Way inválido. Deve conter 9 dígitos.';
        }
    }
    if ($metodo_pagamento === 'paypal') {
        if (empty($payment_details)) {
            return 'O campo "Email PayPal" é obrigatório.';
        }
        if (!filter_var($payment_details, FILTER_VALIDATE_EMAIL)) {
            return 'Email PayPal inválido.';
        }
    }
    if ($metodo_pagamento !== 'mbway' && $metodo_pagamento !== 'paypal') {
        return 'Método de pagamento inválido.';
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $morada = isset($_POST['morada']) ? $_POST['morada'] : '';
    $telefone = isset($_POST['telefone']) ? $_POST['telefone'] : '';
    $metodo_pagamento = isset($_POST['metodo_pagamento']) ? $_POST['metodo_pagamento'] : '';
    $payment_details = isset($_POST['payment_details']) ? $_POST['payment_details'] : '';
    $cliente_id = isset($_SESSION['id_users']) ? $_SESSION['id_users'] : 1;

    // Calcula o total do carrinho
    $total = 0;
    if (isset($_SESSION['cart'])) {
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                if (isset($item['price']) && isset($item['quantity'])) {
                    $total += $item['price'] * $item['quantity'];
                }
            }
        }
    }

    // Validação
    $validacao = validarEntradas($morada, $telefone, $metodo_pagamento, $payment_details, $total);
    if ($validacao !== true) {
        echo '<br><br><br><br><br><br><p style="color:red; text-align:center;">' . htmlspecialchars($validacao) . '</p>';
        die();
    }

    // Insere a ordem
    $queryOrder = "INSERT INTO orders (ID_CLIENT, Data, Status, Morada, Telefone, metodo_pagamento, payment_details, Total) 
                   VALUES (?, NOW(), 'Pendente', ?, ?, ?, ?, ?)";
    $orderInsertResult = executeInsertQuery(
        $myDb,
        $queryOrder,
        ['i', 's', 's', 's', 's', 'd'],
        [$cliente_id, $morada, $telefone, $metodo_pagamento, $payment_details, $total]
    );

    if (!$orderInsertResult['success']) {
        echo '<p style="color:red; text-align:center;">Erro ao registrar a encomenda: ' . htmlspecialchars($orderInsertResult['error']) . '</p>';
        die();
    }

    $order_id = $orderInsertResult['insert_id'];

    // Processa os produtos no pedido
    if (isset($_SESSION['cart'])) {
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                if (isset($item['id']) && isset($item['quantity'])) {
                    $queryProductOrder = "INSERT INTO product_orders (ID_ORDERS, ID_PRODUCT, Quantidade) 
                                          VALUES (?, ?, ?)";
                    executeQuery($myDb, $queryProductOrder, ['i', 'i', 'i'], [$order_id, $item['id'], $item['quantity']]);

                    $queryUpdateStock = "UPDATE product SET Stock = Stock - ? WHERE ID_PRODUCT = ?";
                    executeQuery($myDb, $queryUpdateStock, ['i', 'i'], [$item['quantity'], $item['id']]);
                }
            }
        }
    }

    // Limpa o carrinho e confirma o pedido
    if (isset($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }
    echo '<p style="color:green; text-align:center;">Compra finalizada com sucesso!</p>';
}
?>

<!-- Formulário -->
<form method="POST" style="width: 50%; margin: auto;">
    <label>Morada:</label><br>
    <input type="text" name="morada" required style="width: 100%; margin-bottom: 10px;"><br>

    <label>Telefone:</label><br>
    <input type="text" name="telefone" required style="width: 100%; margin-bottom: 10px;"><br>

    <label>Método de Pagamento:</label><br>
    <input type="radio" name="metodo_pagamento" value="mbway" onclick="toggleMbwayInput(true); togglePaypalInput(false);" required> MB Way<br>
    <input type="radio" name="metodo_pagamento" value="paypal" onclick="togglePaypalInput(true); toggleMbwayInput(false);" required> PayPal<br>

    <input type="hidden" name="payment_details" id="paymentDetails">

    <div id="mbwayInput" style="display: none; margin-top: 10px;">
        <label>Insira o número MB Way:</label><br>
        <input type="text" id="mbwayNumber" style="width: 100%; margin-bottom: 10px;" oninput="updatePaymentDetails('mbway')">
    </div>

    <div id="paypalInput" style="display: none; margin-top: 10px;">
        <label>Insira o email PayPal:</label><br>
        <input type="text" id="paypalEmail" style="width: 100%; margin-bottom: 10px;" oninput="updatePaymentDetails('paypal')">
    </div>

    <button type="submit" style="margin-top: 10px; padding: 10px 20px; font-size: 16px;">Concluir Compra</button>
</form>

<a href="cart.php" style="display: block; text-align: center; margin-top: 20px;">← Voltar ao Carrinho</a>

<script>
function toggleMbwayInput(show) {
    if (show === true) {
        document.getElementById('mbwayInput').style.display = 'block';
    } else {
        if (show === false) {
            document.getElementById('mbwayInput').style.display = 'none';
        }
    }
}

function togglePaypalInput(show) {
    if (show === true) {
        document.getElementById('paypalInput').style.display = 'block';
    } else {
        if (show === false) {
            document.getElementById('paypalInput').style.display = 'none';
        }
    }
}


    function updatePaymentDetails(type) {
        const detailsField = document.getElementById('paymentDetails');
        if (type === 'mbway') {
            detailsField.value = document.getElementById('mbwayNumber').value;
        } else if (type === 'paypal') {
            detailsField.value = document.getElementById('paypalEmail').value;
        }
    }
</script>
