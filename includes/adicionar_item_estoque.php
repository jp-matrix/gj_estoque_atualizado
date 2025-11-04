<?php
include('config.php');

// Verifica se a conexão está disponível
if (!isset($conexao)) {
    die("Erro: A variável \$conexao não está definida. Verifique seu arquivo config.php.");
}

// Busca todos os nomes de produtos para o dropdown
$nomes = explode(', ', mysqli_fetch_assoc(mysqli_query($conexao, "SELECT BuscarNomesDeProdutos() AS nomes"))['nomes']);

// NOVO CÓDIGO: Busca a lista de fornecedores
$sql_fornecedores = "SELECT id_fornecedor, nome_fornecedor FROM fornecedores ORDER BY nome_fornecedor";
$res_fornecedores = mysqli_query($conexao, $sql_fornecedores);
$fornecedores = [];
while ($row = mysqli_fetch_assoc($res_fornecedores)) {
    $fornecedores[] = $row;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Adicionar Item ao Estoque | GJ Estoque Digital</title>
<link rel="stylesheet" href="style.css">
<style>
.container { display: flex; padding: 30px; }
.left { flex: 1; display: flex; justify-content: center; align-items: center; }
.left img { max-width: 80%; border-radius: 20px; }
.right { flex: 1; background-color: #f5f5f5; padding: 25px; border-radius: 15px; }
select, input { width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc; }
button { padding: 10px 15px; border: none; border-radius: 8px; cursor: pointer; margin-right: 10px; }
.salvar { background-color: #28a745; color: white; }
.cancelar { background-color: #dc3545; color: white; }
</style>
</head>
<body>


<div class="container">
    <div class="left">
        <img src="Imagens/caracteristicas.png" alt="Características">
    </div>

    <div class="right">
        <h2>Adicionar Item ao Estoque</h2>
        <form method="POST">
            <label>Nome:</label>
            <select id="nome" name="nome" required>
                <option value="">Selecione o produto</option>
                <?php foreach ($nomes as $n) echo "<option value='$n'>$n</option>"; ?>
            </select>

            <label>Marca:</label>
            <select id="marca" name="marca" required>
                <option value="">Selecione a marca</option>
            </select>

            <label>Fornecedor:</label>
            <select name="id_fornecedor" required>
                <option value="">Selecione o Fornecedor</option>
                <?php
                foreach ($fornecedores as $forn) {
                    // O valor é o id_fornecedor, o texto é o nome
                    echo "<option value='{$forn['id_fornecedor']}'>{$forn['nome_fornecedor']}</option>";
                }
                ?>
            </select>
            <label>Quantidade:</label>
            <input type="number" name="quantidade" placeholder="Quantidade" required>
            
            <label>Valor de Compra:</label>
            <input type="number" step="0.01" name="valor_compra" placeholder="Valor de Compra (R$)" required>
            
            <label>Data de Validade:</label>
            <input type="date" name="validade" required>

            <button type="submit" name="salvar" class