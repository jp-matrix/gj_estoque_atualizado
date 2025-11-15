<?php
// #######################################################
// 1. INÍCIO DA SESSÃO E INCLUSÕES
// Deve ser a primeira coisa a ser executada.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';
// #######################################################


// #######################################################
// 2. LÓGICA DE FILTROS E CONSTRUÇÃO DA QUERY
// #######################################################

// Recebe os parâmetros de filtro da URL
$filtro_nome = $_GET['filtro_nome'] ?? '';
$filtro_data_inicio = $_GET['filtro_data_inicio'] ?? '';
$filtro_data_fim = $_GET['filtro_data_fim'] ?? '';

// Monta a cláusula WHERE
$where = "WHERE 1=1";
$params = [];
$tipos = '';

if (!empty($filtro_nome)) {
    // Busca por Nome OU Marca
    $where .= " AND (Nome LIKE ? OR Marca LIKE ?)";
    $params[] = "%{$filtro_nome}%";
    $params[] = "%{$filtro_nome}%";
    $tipos .= 'ss';
}

if (!empty($filtro_data_inicio)) {
    $where .= " AND Data_Venda >= ?";
    $params[] = $filtro_data_inicio;
    $tipos .= 's';
}

if (!empty($filtro_data_fim)) {
    $where .= " AND Data_Venda <= ?";
    $params[] = $filtro_data_fim;
    $tipos .= 's';
}

// Fim da Lógica de Filtro
// #######################################################
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-history me-2"></i> Histórico de Vendas</h2>
    <div>
        <a href="?pagina=nova_venda" class="btn btn-success me-2"><i class="fas fa-plus-circle me-1"></i> Nova Venda</a>
        <a href="includes/gerar_relatorio_historico.php" class="btn btn-secondary"><i class="fas fa-file-export me-1"></i> Gerar Relatório</a>
    </div>
</div>

<?php
if (isset($_SESSION['mensagem_historico'])) {
    $msg = $_SESSION['mensagem_historico'];
    echo "<div class='alert alert-{$msg['tipo']} alert-dismissible fade show mb-4' role='alert'>
            <strong>" . ($msg['tipo'] == 'success' ? 'Sucesso!' : 'Atenção!') . "</strong> {$msg['texto']}
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
          </div>";
    // Limpa a mensagem da sessão
    unset($_SESSION['mensagem_historico']);
}
?>

<div class="p-3 mb-4 rounded border" style="background-color: #e9ecef;">
    <form method="GET" action="?pagina=historico" class="row g-3 align-items-end">
        <input type="hidden" name="pagina" value="historico"> 

        <div class="col-md-4">
            <label for="filtro_nome" class="form-label fw-bold">Produto/Marca</label>
            <input type="text" class="form-control form-control-sm" id="filtro_nome" name="filtro_nome" 
                   value="<?php echo htmlspecialchars($filtro_nome); ?>" placeholder="Nome ou Marca">
        </div>
        <div class="col-md-3">
            <label for="filtro_data_inicio" class="form-label fw-bold">Data Início</label>
            <input type="date" class="form-control form-control-sm" id="filtro_data_inicio" name="filtro_data_inicio" 
                   value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
        </div>
        <div class="col-md-3">
            <label for="filtro_data_fim" class="form-label fw-bold">Data Fim</label>
            <input type="date" class="form-control form-control-sm" id="filtro_data_fim" name="filtro_data_fim" 
                   value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
        </div>
        <div class="col-md-2 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary btn-sm me-2"><i class="fas fa-filter"></i> Filtrar</button>
            <a href="?pagina=historico" class="btn btn-warning btn-sm"><i class="fas fa-times"></i> Limpar</a>
        </div>
    </form>
</div>
<div class="p-3 rounded" style="background-color: #f2f2f2;">
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm">
            <thead class="table-light">
                <tr>
                    <th>ID_Venda</th>
                    <th>Nome</th>
                    <th>Qtd.</th>
                    <th>Marca</th>
                    <th>Data_Venda</th>
                    <th>Valor_Venda</th>
                    <th>Lucro</th>
                    <th class="text-center">Ações</th> 
                </tr>
            </thead>
            <tbody>
                <?php
                // Prepara a consulta SQL com a cláusula WHERE
                $sql = "SELECT * FROM view_vendas_lucro {$where} ORDER BY Data_Venda DESC";
                
                // Prepara a query (usando prepared statements para segurança)
                if ($stmt = $conexao->prepare($sql)) {
                    
                    // Se houver parâmetros, bind nos tipos e nos parâmetros
                    if (!empty($params)) {
                        
                        // Método moderno com operador splat
                        if (version_compare(PHP_VERSION, '5.6.0', '>=')) {
                           $stmt->bind_param($tipos, ...$params);
                        } else {
                            // Método antigo para compatibilidade máxima 
                            $bind_names[] = $tipos;
                            for ($i=0; $i<count($params);$i++) {
                                $bind_name = 'bind' . $i;
                                $$bind_name = $params[$i];
                                $bind_names[] = &$$bind_name;
                            }
                            call_user_func_array(array($stmt, 'bind_param'), $bind_names);
                        }
                    }

                    $stmt->execute();
                    $res = $stmt->get_result();

                    if ($res->num_rows > 0) {
                        while ($linha = $res->fetch_assoc()) {
                            echo "<tr>
                                <td>{$linha['ID_Venda']}</td>
                                <td>
                                    {$linha['Nome']} 
                                    " . ($linha['Status_Venda'] == 'Cancelada' ? '<span class="badge bg-danger ms-2">CANCELADA</span>' : '') . "
                                </td>
                                <td>{$linha['Quantidade_Venda']}</td>
                                <td>{$linha['Marca']}</td>
                                <td>" . date('d/m/Y', strtotime($linha['Data_Venda'])) . "</td>
                                <td>R$ " . number_format($linha['Valor_Venda'], 2, ',', '.') . "</td>
                                <td>R$ " . number_format($linha['Lucro'], 2, ',', '.') . "</td>
                                <td class='text-center'>
                                    <div class='btn-group btn-group-sm' role='group'>
                                        <a href='?pagina=detalhes_venda&id={$linha['ID_Venda']}' class='btn btn-info' title='Visualizar Detalhes'>
                                            <i class='fas fa-eye'></i>
                                        </a>
                                        <a href='?pagina=editar_venda&id={$linha['ID_Venda']}' 
                                           class='btn btn-warning " . ($linha['Status_Venda'] == 'Cancelada' ? 'disabled' : '') . "' title='Editar Venda (Ajuste)'>
                                            <i class='fas fa-edit'></i>
                                        </a>
                                        <button type='button' class='btn btn-danger' title='Cancelar/Estornar Venda' 
                                                data-bs-toggle='modal' data-bs-target='#modalCancelarVenda' data-id='{$linha['ID_Venda']}'
                                                " . ($linha['Status_Venda'] == 'Cancelada' ? 'disabled' : '') . ">
                                            <i class='fas fa-times-circle'></i>
                                        </button>
                                    </div>
                                </td>
                              </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='8' class='text-center'>Nenhuma venda encontrada com os filtros aplicados.</td></tr>";
                    }

                    $stmt->close();
                } else {
                     echo "<tr><td colspan='8' class='text-center text-danger'>Erro na preparação da consulta: " . $conexao->error . "</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalCancelarVenda" tabindex="-1" aria-labelledby="modalCancelarVendaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalCancelarVendaLabel"><i class="fas fa-exclamation-triangle"></i> Confirmação de Cancelamento/Estorno</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Você tem certeza que deseja **CANCELAR/ESTORNAR** a venda de ID: <strong id="vendaIdParaCancelar"></strong>?</p>
                <p class="text-danger small">⚠️ Esta ação irá:</p>
                <ul>
                    <li>**Ajustar o Estoque:** A quantidade vendida será devolvida ao estoque.</li>
                    <li>**Manter o Registro:** A venda será marcada como 'Cancelada' no sistema.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Manter Venda</button>
                <a href="#" id="linkCancelarVenda" class="btn btn-danger"><i class="fas fa-check"></i> Sim, Cancelar Venda</a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalCancelarVenda = document.getElementById('modalCancelarVenda');
        if (modalCancelarVenda) {
            modalCancelarVenda.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget; 
                const vendaId = button.getAttribute('data-id');

                const modalBodyInput = modalCancelarVenda.querySelector('#vendaIdParaCancelar');
                modalBodyInput.textContent = vendaId;

                const linkCancelar = modalCancelarVenda.querySelector('#linkCancelarVenda');
                
                // CORREÇÃO FINAL: Aponta diretamente para o arquivo PHP de processamento,
                // usando o nome exato do arquivo que está no seu diretório raiz.
                linkCancelar.href = `processar_cancelamento.php?id=${vendaId}`; 
            });
        }
    });
</script>