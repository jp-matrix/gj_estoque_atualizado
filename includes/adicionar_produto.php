<?php
// Certifique-se de que 'config.php' inicia a conexão mysqli e a armazena em $conexao
include('config.php');

// Verifica se a conexão está disponível
if (!isset($conexao)) {
    die("Erro: A variável \$conexao não está definida. Verifique seu arquivo config.php.");
}

// Bloco de processamento PHP no início, idealmente antes do HTML para redirecionamento
if (isset($_POST['salvar'])) {
    // 1. Coleta e Saneamento dos Dados (PREVENÇÃO DE SQL INJECTION)
    $nome               = mysqli_real_escape_string($conexao, $_POST['nome']);
    $marca              = mysqli_real_escape_string($conexao, $_POST['marca']);
    $quantidade         = mysqli_real_escape_string($conexao, $_POST['quantidade']);
    $valor              = mysqli_real_escape_string($conexao, $_POST['valor_venda']);
    $descricao          = mysqli_real_escape_string($conexao, $_POST['descricao']);
    
    // Novos campos já existentes
    $capacidade_peso    = mysqli_real_escape_string($conexao, $_POST['capacidade_peso']);
    $tipo_embalagem     = mysqli_real_escape_string($conexao, $_POST['tipo_embalagem']);
    $material           = mysqli_real_escape_string($conexao, $_POST['material']);

    // NOVOS CAMPOS PARA ESTOQUE MÍNIMO E MÁXIMO
    $estoque_minimo     = mysqli_real_escape_string($conexao, $_POST['estoque_minimo']);
    $estoque_maximo     = mysqli_real_escape_string($conexao, $_POST['estoque_maximo']);

    // 2. Validação básica (verificando se os campos obrigatórios estão preenchidos)
    if ($nome && $marca && $quantidade && $valor && $descricao) {
        
        // 3. ATUALIZAÇÃO DA QUERY SQL: Inclusão das novas colunas e valores
        $sql = "INSERT INTO produtos (nome, marca, quantidade, valor_venda, descricao, capacidade_peso, tipo_embalagem, material, estoque_minimo, estoque_maximo)
                VALUES ('$nome', '$marca', '$quantidade', '$valor', '$descricao', '$capacidade_peso', '$tipo_embalagem', '$material', '$estoque_minimo', '$estoque_maximo')";
        
        if (mysqli_query($conexao, $sql)) {
            echo "<script>alert('Produto cadastrado com sucesso!'); window.location.href='?pagina=produtos';</script>";
        } else {
            echo "<script>alert('Erro ao cadastrar produto: " . mysqli_error($conexao) . "');</script>";
        }
    } else {
        // Nota: Você pode considerar tornar Est. Mínimo e Máximo obrigatórios (adicionando-os na condição if)
        echo "<script>alert('Por favor, preencha todos os campos obrigatórios.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Adicionar Produto | GJ Estoque Digital</title>
<link rel="stylesheet" href="style.css">
<style>
/* Estilos existentes... */
.container {
    display: flex;
    padding: 30px;
}
.left {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
}
.left img {
    max-width: 80%;
    border-radius: 20px;
}
.right {
    flex: 1;
    background-color: #f5f5f5;
    padding: 25px;
    border-radius: 15px;
}
input, textarea {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 5px;
    border: 1px solid #ccc;
}
button {
    padding: 10px 15px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    margin-right: 10px;
}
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
        <h2>Adicionar Novo Produto</h2>
        <form id="formProduto" method="POST">
            <label>Nome:</label>
            <input type="text" name="nome" placeholder="Nome" required>
            
            <label>Marca:</label>
            <input type="text" name="marca" placeholder="Marca" required>
            
            <label>Quantidade Inicial:</label>
            <input type="number" name="quantidade" placeholder="Quantidade Inicial em Estoque" required>
            
            <label>Valor de Venda:</label>
            <input type="number" step="0.01" name="valor_venda" placeholder="Valor de Venda (R$)" required>
            
            <hr>
            <label>Estoque Mínimo (Alerta de Recompra):</label>
            <input type="number" name="estoque_minimo" placeholder="Ex: 50">
            
            <label>Estoque Máximo (Limite de Capital):</label>
            <input type="number" name="estoque_maximo" placeholder="Ex: 200">
            <hr>
            <label>Capacidade/Peso Suportado:</label>
            <input type="text" name="capacidade_peso" placeholder="Ex: 5kg, 2 Litros, Máx 100kg">

            <label>Tipo de Embalagem:</label>
            <input type="text" name="tipo_embalagem" placeholder="Ex: Plástico, Caixa de Papelão, Saco, Unidade">

            <label>Material:</label>
            <input type="text" name="material" placeholder="Ex: Alumínio, Vidro, Borracha, Isopor">
            
            <label>Descrição:</label>
            <textarea name="descricao" placeholder="Descrição" rows="3" required></textarea>

            <button type="submit" name="salvar" class="salvar">Salvar</button>
            <button type="button" class="cancelar" onclick="cancelar()">Cancelar</button>
        </form>
    </div>
</div>

<script>
function cancelar() {
    if (confirm('Tem certeza que deseja cancelar o cadastro?')) {
        window.location.href = '?pagina=produtos';
    }
}
</script>

</body>
</html>