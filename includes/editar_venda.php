<?php
require_once 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID da Venda inválido.");
}

$id_venda = $_GET['id'];
$venda = null;
$mensagem = '';
$tipo_mensagem = '';

// 1. Lógica para buscar os dados atuais (mesma lógica do detalhes)
// ... (Copie a lógica de SELECT do arquivo detalhes_venda.php aqui) ...
$sql_select = "SELECT * FROM view_vendas_lucro WHERE ID_Venda = ?";
// ... (Execução da query e obtenção de $venda) ...
$stmt_select = $conexao->prepare($sql_select);
$stmt_select->bind_param("i", $id_venda);
$stmt_select->execute();
$res_select = $stmt_select->get_result();
$venda = $res_select->fetch_assoc();
$stmt_select->close();

if (!$venda) {
    die("Venda não encontrada.");
}

// 2. Processamento do Formulário (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova_quantidade = $_POST['quantidade'];
    $novo_valor_venda = str_replace(',', '.', $_POST['valor_venda']); // Converte formato R$ para float

    $quantidade_original = $venda['Quantidade_Venda'];
    $id_produto = $venda['ID_Produto']; // Sua view/tabela precisa ter o ID do produto para ajustar o estoque

    // Calculo da diferença para ajustar o estoque
    $diferenca_quantidade = $nova_quantidade - $quantidade_original;
    
    // Inicia a transação
    $conexao->begin_transaction();

    try {
        // A. Atualiza o registro da Venda
        $sql_update_venda = "UPDATE vendas SET Quantidade_Venda = ?, Valor_Venda = ?, Lucro = ( ( ? - Valor_Compra ) * ? ) WHERE ID_Venda = ?";
        // A lógica do Lucro pode ser complexa. Depende de onde o Valor_Compra é buscado.
        // Se a coluna Lucro for calculada na VIEW, você só precisa atualizar Quantidade_Venda e Valor_Venda
        
        // Assumindo que Lucro é calculado na VIEW (como no seu caso com `view_vendas_lucro`):
        $sql_update_venda_simples = "UPDATE vendas SET Quantidade_Venda = ?, Valor_Venda = ? WHERE ID_Venda = ?";
        $stmt_venda = $conexao->prepare($sql_update_venda_simples);
        $stmt_venda->bind_param("idi", $nova_quantidade, $novo_valor_venda, $id_venda);
        $stmt_venda->execute();
        $stmt_venda->close();


        // B. Ajusta o estoque
        // Se a nova quantidade for MAIOR, subtrai mais do estoque: (nova - original) é positivo -> subtrai
        // Se a nova quantidade for MENOR, devolve ao estoque: (nova - original) é negativo -> subtrai um negativo = soma
        $sql_update_estoque = "UPDATE produtos SET Estoque = Estoque - ? WHERE ID_Produto = ?";
        $stmt_estoque = $conexao->prepare($sql_update_estoque);
        $stmt_estoque->bind_param("ii", $diferenca_quantidade, $id_produto);
        $stmt_estoque->execute();
        $stmt_estoque->close();

        $conexao->commit();
        $mensagem = "Venda #{$id_venda} atualizada com sucesso! Estoque ajustado em {$diferenca_quantidade}.";
        $tipo_mensagem = 'success';
        
        // Recarregar os dados atualizados
        header("Location: ?pagina=historico");
        exit;

    } catch (Exception $e) {
        $conexao->rollback();
        $mensagem = "Erro ao atualizar a venda: " . $e->getMessage();
        $tipo_mensagem = 'danger';
    }
}
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i> Editar Venda #<?php echo $venda['ID_Venda']; ?></h2>
        <a href="?pagina=historico" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Voltar ao Histórico</a>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>" role="alert">
            <?php echo $mensagem; ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="id_venda" value="<?php echo $venda['ID_Venda']; ?>">
                
                <p><strong>Produto:</strong> <?php echo $venda['Nome']; ?></p>
                <p><strong>Marca:</strong> <?php echo $venda['Marca']; ?></p>

                <div class="mb-3">
                    <label for="quantidade" class="form-label">Quantidade Vendida</label>
                    <input type="number" class="form-control" id="quantidade" name="quantidade" 
                           value="<?php echo $venda['Quantidade_Venda']; ?>" required min="1">
                </div>

                <div class="mb-3">
                    <label for="valor_venda" class="form-label">Valor Unitário de Venda (R$)</label>
                    <input type="text" class="form-control" id="valor_venda" name="valor_venda" 
                           value="<?php echo number_format($venda['Valor_Venda'], 2, ',', '.'); ?>" required>
                </div>

                <div class="alert alert-warning small mt-4">
                    **ATENÇÃO:** A alteração da quantidade irá automaticamente **ajustar o estoque** do produto. Confirme se os novos valores estão corretos.
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Salvar Alterações</button>
            </form>
        </div>
    </div>
</div>