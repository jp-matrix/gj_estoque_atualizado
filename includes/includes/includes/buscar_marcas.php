<?php
// Certifique-se de que este caminho está correto para o seu config.php
include('../config.php'); 

// 1. Verifica se o nome do produto foi enviado
if (!isset($_GET['nome']) || empty($_GET['nome'])) {
    echo "<option value=''>Selecione o produto primeiro</option>";
    exit();
}

$nome_produto = mysqli_real_escape_string($conexao, $_GET['nome']);

// 2. Busca todas as marcas associadas a esse nome de produto
// OBS: Assumimos que a tabela 'produtos' tem a coluna 'marca'
$sql = "SELECT DISTINCT marca FROM produtos 
        WHERE nome = '$nome_produto' 
        ORDER BY marca ASC";

$resultado = mysqli_query($conexao, $sql);

$marcas_encontradas = false;

// 3. Loop para gerar as opções HTML
if ($resultado && mysqli_num_rows($resultado) > 0) {
    echo "<option value=''>Selecione a marca</option>";
    while ($linha = mysqli_fetch_assoc($resultado)) {
        // Usa o nome da marca tanto no value quanto no texto
        echo "<option value='" . htmlspecialchars($linha['marca']) . "'>" . htmlspecialchars($linha['marca']) . "</option>";
        $marcas_encontradas = true;
    }
} 

// 4. Se nenhuma marca foi encontrada (embora o produto exista), exibe uma opção padrão
if (!$marcas_encontradas) {
    echo "<option value=''>Nenhuma marca encontrada</option>";
}

// 5. Fecha a conexão, se necessário (o script termina logo em seguida)
mysqli_close($conexao);
?>