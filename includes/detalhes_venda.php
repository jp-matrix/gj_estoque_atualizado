<?php
require_once 'config.php';

// 1. Verifica se o ID da Venda foi passado
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID da Venda inválido ou não fornecido.");
}

$id_venda = $_GET['id'];
$venda = null;

// 2. Prepara e executa a consulta para buscar os detalhes
$sql = "SELECT * FROM view_vendas_lucro WHERE ID_Venda = ?";
$stmt = $conexao->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $id_venda);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $venda = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$venda) {
    die("Venda não encontrada.");
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Detalhes da Venda #<?php echo $venda['ID_Venda']; ?></title>
    </head>
<body>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-receipt me-2"></i> Detalhes da Venda #<?php echo $venda['ID_Venda']; ?></h2>
        <a href="?pagina=historico" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Voltar ao Histórico</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            Informações do Item e Transação
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Produto:</strong> <?php echo $venda['Nome']; ?></p>
                    <p><strong>Marca:</strong> <?php echo $venda['Marca']; ?></p>
                    <p><strong>Quantidade Vendida:</strong> <?php echo $venda['Quantidade_Venda']; ?></p>
                    <p><strong>Status:</strong> 
                        <?php 
                        // Exemplo de como você pode verificar o status (se você adicionar uma coluna de status na sua view/tabela)
                        // echo $venda['Status'] == 'Cancelada' ? '<span class="badge bg-danger">Cancelada</span>' : '<span class="badge bg-success">Concluída</span>'; 
                        echo '<span class="badge bg-success">Concluída</span>'; // Valor padrão para este exemplo
                        ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p><strong>Data da Venda:</strong> <?php echo date('d/m/Y', strtotime($venda['Data_Venda'])); ?></p>
                    <p><strong>Valor Unitário de Venda:</strong> R$ <?php echo number_format($venda['Valor_Venda'], 2, ',', '.'); ?></p>
                    <p><strong>Valor Total Vendido:</strong> R$ <?php echo number_format($venda['Valor_Venda'] * $venda['Quantidade_Venda'], 2, ',', '.'); ?></p>
                </div>
            </div>
            
            <h5 class="mt-4 border-top pt-3">Informações de Custo (Interno)</h5>
             <div class="row">
                <div class="col-md-6">
                    <p><strong>Data da Compra/Entrada:</strong> <?php echo date('d/m/Y', strtotime($venda['Data_Compra'])); ?></p>
                    <p><strong>Custo Unitário (no momento da Venda):</strong> R$ <?php echo number_format($venda['Valor_Compra'], 2, ',', '.'); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Custo Total (da Venda):</strong> R$ <?php echo number_format($venda['Valor_Compra'] * $venda['Quantidade_Venda'], 2, ',', '.'); ?></p>
                    <p class="fs-4 text-success"><strong>Lucro Total:</strong> R$ <?php echo number_format($venda['Lucro'], 2, ',', '.'); ?></p>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="?pagina=editar_venda&id=<?php echo $venda['ID_Venda']; ?>" class="btn btn-warning me-2"><i class="fas fa-edit me-1"></i> Editar Venda</a>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCancelarVenda" data-id="<?php echo $venda['ID_Venda']; ?>">
                <i class="fas fa-times-circle me-1"></i> Cancelar Venda
            </button>
            </div>
    </div>
</div>
</body>
</html>