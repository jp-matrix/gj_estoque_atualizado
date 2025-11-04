<?php
// #######################################################
// 1. INÍCIO DA SESSÃO E INCLUSÕES
// session_start() deve ser a primeira instrução PHP.
session_start();
require_once 'config.php';
// #######################################################

// Definição das variáveis de feedback
$mensagem = '';
$tipo_mensagem = '';

// 2. Verifica ID e validação inicial
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Se o ID for inválido, define a mensagem de erro e redireciona.
    $mensagem = "ID da Venda inválido ou não fornecido para cancelamento.";
    $tipo_mensagem = 'danger';
    $_SESSION['mensagem_historico'] = ['texto' => $mensagem, 'tipo' => $tipo_mensagem];
    header("Location: ?pagina=historico");
    exit;
}

$id_venda = $_GET['id'];

// 3. Busca os dados essenciais para o estorno
// Usamos a tabela 'vendas' diretamente, não a view.
// Assume que a coluna 'Estoque' está na tabela 'produtos' e as outras colunas estão em 'vendas'.
$sql_select = "SELECT ID_Produto, Quantidade_Venda, Status_Venda FROM vendas WHERE ID_Venda = ?";
$stmt_select = $conexao->prepare($sql_select);
// Assume que o bind_param na view_vendas_lucro foi corrigido para 'id_produto' e 'quantidade_venda'
// Mas aqui estamos usando o nome da coluna na tabela 'vendas'.
// É crucial que a coluna ID_Produto exista em vendas!
$stmt_select->bind_param("i", $id_venda);
$stmt_select->execute();
$res_select = $stmt_select->get_result();

if ($res_select->num_rows !== 1) {
    $mensagem = "Venda #{$id_venda} não encontrada ou já processada.";
    $tipo_mensagem = 'danger';
    $_SESSION['mensagem_historico'] = ['texto' => $mensagem, 'tipo' => $tipo_mensagem];
    header("Location: ?pagina=historico");
    exit;
}

$venda_dados = $res_select->fetch_assoc();
$id_produto = $venda_dados['ID_Produto'];
$quantidade_estorno = $venda_dados['Quantidade_Venda'];
$status_atual = $venda_dados['Status_Venda'] ?? 'Concluída'; 

$stmt_select->close();

if ($status_atual === 'Cancelada') {
    // Venda já cancelada. Define a mensagem de AVISO.
    $mensagem = "A Venda #{$id_venda} já está cancelada. Nenhuma ação foi tomada.";
    $tipo_mensagem = 'warning';
} else {
    // 4. Inicia a Transação e Processa o Estorno
    $conexao->begin_transaction();

    try {
        // A. Devolve a Quantidade ao Estoque
        $sql_update_estoque = "UPDATE produtos SET Estoque = Estoque + ? WHERE ID_Produto = ?";
        $stmt_estoque = $conexao->prepare($sql_update_estoque);
        $stmt_estoque->bind_param("ii", $quantidade_estorno, $id_produto);
        $stmt_estoque->execute();
        $stmt_estoque->close();

        // B. Marca a Venda como Cancelada
        $sql_update_venda = "UPDATE vendas SET Status_Venda = 'Cancelada' WHERE ID_Venda = ?";
        $stmt_venda = $conexao->prepare($sql_update_venda);
        $stmt_venda->bind_param("i", $id_venda);
        $stmt_venda->execute();
        $stmt_venda->close();
        
        // Finaliza a transação com sucesso
        $conexao->commit();
        $mensagem = "Venda #{$id_venda} cancelada com sucesso! Estoque de {$quantidade_estorno} unidades devolvido.";
        $tipo_mensagem = 'success';

    } catch (Exception $e) {
        // Em caso de erro, desfaz todas as alterações
        $conexao->rollback();
        $mensagem = "Erro crítico ao processar o cancelamento da venda: " . $e->getMessage();
        $tipo_mensagem = 'danger';
    }
}

// 5. Redireciona de volta ao histórico, salvando a mensagem na sessão
$_SESSION['mensagem_historico'] = ['texto' => $mensagem, 'tipo' => $tipo_mensagem];
header("Location: ?pagina=historico");
exit;