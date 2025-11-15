<?php
require_once 'config.php';

// Certifique-se de que a conexão ($conexao) está disponível a partir de 'config.php'
// E que os campos 'estoque_minimo' e 'estoque_maximo' existem no banco de dados.

// 1. LÓGICA DE FILTRO (PHP)
$termo_pesquisa = '';
$where_sql = '';

// Verifica se a pesquisa foi submetida
if (isset($_GET['pesquisa']) && !empty($_GET['pesquisa'])) {
    // Limpa o termo de pesquisa para evitar injeção SQL
    $termo_pesquisa = $conexao->real_escape_string($_GET['pesquisa']);
    
    // Constrói a cláusula WHERE para procurar no Nome ou na Marca
    $where_sql = " WHERE nome LIKE '%$termo_pesquisa%' OR marca LIKE '%$termo_pesquisa%'";
}

?>

<style>
.alerta-minimo {
    background-color: #fce8e8; /* Vermelho Suave / Rosa - Estoque abaixo ou igual ao mínimo */
}

.alerta-atencao {
    background-color: #fff9e6; /* Laranja Suave / Amarelo - Estoque próximo do mínimo */
}

.alerta-maximo {
    background-color: #e6f3ff; /* Azul Suave - Estoque acima do máximo (Capital parado) */
}
/* Estilos para o formulário de filtro */
.filtro-produtos-container {
    background-color: #f8f9fa; /* Fundo levemente cinza */
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border: 1px solid #dee2e6;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Produtos</h2>
    <div>
        <a href="?pagina=adicionar_produto" class="btn btn-success me-2">Adicionar Produto</a>
        <a href="includes/gerar_relatorio_produtos.php" class="btn btn-secondary">Gerar Relatório</a>
    </div>
</div>

<div class="filtro-produtos-container">
    <form action="" method="get" class="row g-3 align-items-end">
        <input type="hidden" name="pagina" value="produtos"> 
        
        <div class="col-md-5">
            <label for="inputPesquisa" class="form-label visually-hidden">Nome ou Marca</label>
            <input type="text" class="form-control" id="inputPesquisa" name="pesquisa" 
                   placeholder="Nome ou Marca do Produto" value="<?php echo htmlspecialchars($termo_pesquisa); ?>">
        </div>
        
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filtrar</button>
        </div>
        
        <?php if (!empty($termo_pesquisa)): ?>
            <div class="col-auto">
                <a href="?pagina=produtos" class="btn btn-warning">Limpar</a>
            </div>
        <?php endif; ?>
    </form>
</div>
<div class="p-3 rounded" style="background-color: #f2f2f2;">
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Quantidade</th>
                    <th>Est. Mínimo</th> 
                    <th>Est. Máximo</th>
                    <th>Marca</th>
                    <th>Valor Venda</th>
                    <th>Capac./Peso</th> 
                    <th>Tipo da Embalagem</th>
                    <th>Material</th>
                    <th>Descrição</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // 2. CONSULTA SQL: Adiciona a cláusula WHERE do filtro
                $sql = "SELECT id_produto, nome, quantidade, estoque_minimo, estoque_maximo, marca, valor_venda, descricao, capacidade_peso, tipo_embalagem, material 
                        FROM produtos" . $where_sql . " ORDER BY nome ASC";
                
                // Assumindo que $conexao é a sua conexão mysqli
                $res = $conexao->query($sql);
                
                if ($res->num_rows > 0) {
                    while ($linha = $res->fetch_assoc()) {
                        
                        // 3. LÓGICA DO ALERTA (PHP) - MANTIDA
                        $classe_alerta = '';
                        // Garante que os valores são tratados como inteiros para comparação numérica
                        $quantidade_atual = (int)$linha['quantidade'];
                        $estoque_minimo = (int)$linha['estoque_minimo'];
                        $estoque_maximo = (int)$linha['estoque_maximo'];

                        // Alerta CRÍTICO: Quantidade abaixo ou igual ao Mínimo
                        if ($quantidade_atual <= $estoque_minimo) {
                            $classe_alerta = 'alerta-minimo'; // Ativa o vermelho/rosa
                        } 
                        // Alerta ATENÇÃO: Quantidade está perto do Mínimo (ex: menos de 20% acima do mínimo)
                        else if ($quantidade_atual < ($estoque_minimo * 1.2)) { 
                            $classe_alerta = 'alerta-atencao'; // Ativa o amarelo
                        }
                        // Alerta EXCESSO: Quantidade está acima do Máximo definido (apenas se Est. Máximo > 0)
                        else if ($estoque_maximo > 0 && $quantidade_atual > $estoque_maximo) {
                             $classe_alerta = 'alerta-maximo'; // Ativa o azul suave
                        }
                        
                        // 4. EXIBIÇÃO DA LINHA COM A CLASSE DE ALERTA - MANTIDA
                        echo "<tr class='{$classe_alerta}'>
                                 <td>{$linha['id_produto']}</td>
                                 <td>{$linha['nome']}</td>
                                 <td>{$linha['quantidade']}</td>
                                 <td>{$linha['estoque_minimo']}</td>
                                 <td>{$linha['estoque_maximo']}</td>
                                 <td>{$linha['marca']}</td>
                                 <td>R$ " . number_format($linha['valor_venda'], 2, ',', '.') . "</td>
                                 <td>{$linha['capacidade_peso']}</td> 
                                 <td>{$linha['tipo_embalagem']}</td>
                                 <td>{$linha['material']}</td>
                                 <td>{$linha['descricao']}</td>
                                 <td class='text-center'>
                                     <div class='btn-group' role='group'>
                                         <a href='?pagina=editar_produto&id_produto={$linha['id_produto']}' 
                                             class='btn btn-sm btn-outline-primary me-1' 
                                             title='Editar Produto'>
                                             <img src='Imagens/editar.png' alt='Editar' style='width: 16px; height: 16px;'>
                                         </a>
                                         <button type='button' 
                                                 class='btn btn-sm btn-outline-danger' 
                                                 onclick='confirmarExclusao({$linha['id_produto']})'
                                                 title='Excluir Produto'>
                                             <img src='Imagens/excluir.png' alt='Excluir' style='width: 16px; height: 16px;'>
                                         </button>
                                     </div>
                                 </td>
                             </tr>";
                    }
                } else {
                    // Colspan ajustado para 12 colunas
                    $mensagem = !empty($termo_pesquisa) ? "Nenhum produto encontrado com o termo **'{$termo_pesquisa}'**." : "Nenhum produto encontrado.";
                    echo "<tr><td colspan='12' class='text-center'>{$mensagem}</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function confirmarExclusao(idProduto) {
    if (confirm('Tem certeza que deseja excluir este produto? Esta ação não pode ser desfeita.')) {
        window.location.href = 'includes/excluir_produto.php?id_produto=' + idProduto;
    }
}
</script>