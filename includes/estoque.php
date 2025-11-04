<?php
require_once 'config.php';

// Inicializa variáveis de filtro
$filtro_nome_marca_fornecedor = '';
$filtro_data_compra_inicio = '';
$filtro_data_compra_fim = '';
$filtro_validade_inicio = '';
$filtro_validade_fim = '';

// Captura e sanitiza os dados do formulário
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET)) {
    // Filtro de texto (Nome/Marca/Fornecedor)
    if (isset($_GET['produto_marca_fornecedor']) && $_GET['produto_marca_fornecedor'] !== '') {
        $filtro_nome_marca_fornecedor = $conexao->real_escape_string($_GET['produto_marca_fornecedor']);
    }

    // Filtro de Data de Compra (Início)
    if (isset($_GET['data_compra_inicio']) && $_GET['data_compra_inicio'] !== '') {
        $filtro_data_compra_inicio = $conexao->real_escape_string($_GET['data_compra_inicio']);
    }

    // Filtro de Data de Compra (Fim)
    if (isset($_GET['data_compra_fim']) && $_GET['data_compra_fim'] !== '') {
        $filtro_data_compra_fim = $conexao->real_escape_string($_GET['data_compra_fim']);
    }

    // Filtro de Data de Validade (Início - Sugestão de Coluna Adicional)
    if (isset($_GET['data_validade_inicio']) && $_GET['data_validade_inicio'] !== '') {
        $filtro_validade_inicio = $conexao->real_escape_string($_GET['data_validade_inicio']);
    }

    // Filtro de Data de Validade (Fim - Sugestão de Coluna Adicional)
    if (isset($_GET['data_validade_fim']) && $_GET['data_validade_fim'] !== '') {
        $filtro_validade_fim = $conexao->real_escape_string($_GET['data_validade_fim']);
    }
}

// Constrói a cláusula WHERE
$where = " WHERE 1=1 ";

if ($filtro_nome_marca_fornecedor !== '') {
    $where .= " AND (Nome LIKE '%{$filtro_nome_marca_fornecedor}%' OR Marca LIKE '%{$filtro_nome_marca_fornecedor}%' OR Fornecedor LIKE '%{$filtro_nome_marca_fornecedor}%') ";
}

if ($filtro_data_compra_inicio !== '') {
    // Converte de dd/mm/aaaa para aaaa-mm-dd (Formato do MySQL)
    $data_compra_inicio_mysql = implode('-', array_reverse(explode('/', $filtro_data_compra_inicio)));
    $where .= " AND Data_Compra >= '{$data_compra_inicio_mysql}' ";
}

if ($filtro_data_compra_fim !== '') {
    // Converte de dd/mm/aaaa para aaaa-mm-dd
    $data_compra_fim_mysql = implode('-', array_reverse(explode('/', $filtro_data_compra_fim)));
    $where .= " AND Data_Compra <= '{$data_compra_fim_mysql}' ";
}

// Filtro adicional de Validade
if ($filtro_validade_inicio !== '') {
    // Converte de dd/mm/aaaa para aaaa-mm-dd
    $data_validade_inicio_mysql = implode('-', array_reverse(explode('/', $filtro_validade_inicio)));
    $where .= " AND Data_de_Validade >= '{$data_validade_inicio_mysql}' ";
}

if ($filtro_validade_fim !== '') {
    // Converte de dd/mm/aaaa para aaaa-mm-dd
    $data_validade_fim_mysql = implode('-', array_reverse(explode('/', $filtro_validade_fim)));
    $where .= " AND Data_de_Validade <= '{$data_validade_fim_mysql}' ";
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Estoque</h2>
    <div>
        <a href="?pagina=adicionar_item_estoque" class="btn btn-success me-2">Adicionar Item</a>
        <a href="includes/gerar_relatorio_estoque.php" class="btn btn-secondary">Gerar Relatório</a>
    </div>
</div>

<div class="p-3 rounded mb-4" style="background-color: #f2f2f2;">
    <form method="GET" action="?pagina=estoque">
        <input type="hidden" name="pagina" value="estoque">
        <div class="row align-items-end">
            
            <div class="col-md-3 mb-3">
                <label for="produto_marca_fornecedor" class="form-label fw-bold">Produto / Marca / Fornecedor</label>
                <input type="text" class="form-control" id="produto_marca_fornecedor" name="produto_marca_fornecedor" placeholder="Nome, Marca ou Fornecedor" value="<?php echo htmlspecialchars($filtro_nome_marca_fornecedor); ?>">
            </div>

            <div class="col-md-2 mb-3">
                <label for="data_compra_inicio" class="form-label fw-bold">Data Compra Início</label>
                <input type="text" class="form-control" id="data_compra_inicio" name="data_compra_inicio" placeholder="dd/mm/aaaa" value="<?php echo htmlspecialchars($filtro_data_compra_inicio); ?>">
            </div>

            <div class="col-md-2 mb-3">
                <label for="data_compra_fim" class="form-label fw-bold">Data Compra Fim</label>
                <input type="text" class="form-control" id="data_compra_fim" name="data_compra_fim" placeholder="dd/mm/aaaa" value="<?php echo htmlspecialchars($filtro_data_compra_fim); ?>">
            </div>
            
             <div class="col-md-2 mb-3">
                <label for="data_validade_fim" class="form-label fw-bold">Validade Até</label>
                <input type="text" class="form-control" id="data_validade_fim" name="data_validade_fim" placeholder="dd/mm/aaaa" value="<?php echo htmlspecialchars($filtro_validade_fim); ?>">
            </div>

            <div class="col-md-3 mb-3 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                <a href="?pagina=estoque" class="btn btn-warning">Limpar</a>
            </div>
        </div>
    </form>
</div>
<div class="p-3 rounded" style="background-color: #f2f2f2;">
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="table-light">
                <tr>
                    <th>ID_Estoque</th>
                    <th>Nome</th>
                    <th>Quantidade_Estoque</th>
                    <th>Marca</th>
                    <th>Fornecedor</th> 
                    <th>Data_Compra</th>
                    <th>Valor_Compra</th>
                    <th>Data_de_Validade</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Aplica a cláusula WHERE na consulta SQL
                $sql = "SELECT * FROM view_estoque_detalhado" . $where; 
                $res = $conexao->query($sql);
                
                $num_colunas = 9; 
                
                if ($res->num_rows > 0) {
                    while ($linha = $res->fetch_assoc()) {
                        
                        // FORMATANDO AS DATAS AQUI:
                        $data_compra_formatada = date('d/m/Y', strtotime($linha['Data_Compra']));
                        $data_validade_formatada = date('d/m/Y', strtotime($linha['Data_de_Validade']));

                        echo "<tr>
                                <td>{$linha['ID_Estoque']}</td>
                                <td>{$linha['Nome']}</td>
                                <td>{$linha['Quantidade_Estoque']}</td>
                                <td>{$linha['Marca']}</td>
                                <td>{$linha['Fornecedor']}</td> 
                                
                                <td>{$data_compra_formatada}</td>
                                
                                <td>R$ " . number_format($linha['Valor_Compra'], 2, ',', '.') . "</td>
                                
                                <td>{$data_validade_formatada}</td>
                                
                                <td class='text-center'>
                                    <div class='btn-group' role='group'>
                                        <a href='?pagina=editar_item_estoque&id_estoque={$linha['ID_Estoque']}' 
                                            class='btn btn-sm btn-outline-primary me-1' 
                                            title='Editar Item'>
                                             <img src='Imagens/editar.png' alt='Editar' style='width: 16px; height: 16px;'>
                                        </a>
                                        <button type='button' 
                                                class='btn btn-sm btn-outline-danger' 
                                                onclick='confirmarExclusaoEstoque({$linha['ID_Estoque']})'
                                                title='Excluir Item'>
                                             <img src='Imagens/excluir.png' alt='Excluir' style='width: 16px; height: 16px;'>
                                        </button>
                                    </div>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='{$num_colunas}' class='text-center'>Nenhum produto em estoque encontrado com estes filtros.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function confirmarExclusaoEstoque(idEstoque) {
    if (confirm('Tem certeza que deseja excluir este item do estoque? Esta ação não pode ser desfeita.')) {
        window.location.href = 'includes/excluir_estoque.php?id_estoque=' + idEstoque;
    }
}

// Esta função garante que o campo 'data' só aceite o formato dd/mm/aaaa.
// Seria ideal integrar com um Datepicker (como o jQuery UI Datepicker)
document.addEventListener('DOMContentLoaded', function() {
    function formatarData(input) {
        input.addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, ''); // Remove tudo que não é dígito
            let formatado = '';
            
            if (valor.length > 0) {
                formatado += valor.substring(0, 2); // Dia
            }
            if (valor.length >= 3) {
                formatado += '/' + valor.substring(2, 4); // Mês
            }
            if (valor.length >= 5) {
                formatado += '/' + valor.substring(4, 8); // Ano
            }
            
            e.target.value = formatado;
        });

        // Limita o tamanho máximo para 10 caracteres (dd/mm/aaaa)
        input.setAttribute('maxlength', 10);
    }
    
    const dataCompraInicio = document.getElementById('data_compra_inicio');
    const dataCompraFim = document.getElementById('data_compra_fim');
    const dataValidadeFim = document.getElementById('data_validade_fim');

    if(dataCompraInicio) formatarData(dataCompraInicio);
    if(dataCompraFim) formatarData(dataCompraFim);
    if(dataValidadeFim) formatarData(dataValidadeFim);
});
</script>