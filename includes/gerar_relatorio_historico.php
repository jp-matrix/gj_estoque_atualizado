<?php
ob_start(); // Inicia buffer de saída — impede envio precoce de dados

// Define o fuso horário para o Brasil (São Paulo/Brasília)
date_default_timezone_set('America/Sao_Paulo'); 

require_once __DIR__ . '/../config.php'; // Sobe um nível para config.php
require_once __DIR__ . '/../TCPDF-main/tcpdf.php'; // Sobe um nível para TCPDF

$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

// Definir informações do documento
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistema de Estoque');
$pdf->SetTitle('Relatório de Histórico de Vendas - GJ | EMBALAGENS');
$pdf->SetSubject('Relatório de Vendas');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Configura a fonte padrão para o título
$pdf->SetFont('helvetica', '', 20);

$pdf->AddPage();

// Buscar dados do banco
$conexao = require __DIR__ . '/../config.php';
$query = "SELECT 
            ID_Venda, 
            Nome, 
            Quantidade_Venda, 
            Marca, 
            Data_Compra, 
            Valor_Compra, 
            Valor_Venda, 
            Data_Venda, 
            Lucro
          FROM 
            view_vendas_lucro 
          ORDER BY 
            Data_Venda DESC, ID_Venda DESC";
$resultado = $conexao->query($query);

// 1. ESTILOS CSS - Copiado e adaptado do Relatório de Estoque
$style = '
    <style>
        h1 {
            color: #1a73e8; /* Azul principal */
            font-size: 24pt;
            padding-bottom: 0; 
            text-align: center; 
            margin-bottom: 5px; 
        }
        .linha-separacao {
            border: 0;
            border-top: 3px solid #1a73e8; 
            height: 0;
            margin-top: 5px; 
            margin-bottom: 10px; 
        }
        .data-relatorio {
            color: #666;
            font-size: 10pt;
            margin-top: 5px; 
            text-align: right; 
        }
        .table-header {
            background-color: #e6e6e6; /* Cor de fundo do cabeçalho */
            font-weight: bold;
            font-size: 8pt; 
            text-align: center;
        }
        .row-odd {
            background-color: #ffffff; /* Linha clara */
        }
        .row-even {
            background-color: #f5f5f5; /* Linha escura (zebra striping) */
        }
        /* Estilos para o Resumo */
        .resumo-box {
            border: 1px solid #ccc; 
            padding: 10px; 
            background-color: #f9f9f9;
            margin-top: 20px;
        }
        .resumo-box h3 {
            color: #1a73e8;
            font-size: 14pt;
            border-bottom: 1px dashed #ccc;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .resumo-box p {
            font-size: 10pt;
            line-height: 1.5;
        }
        .resumo-box strong {
            font-weight: bold;
            color: #333;
        }
        td {
            font-size: 7.5pt; 
            vertical-align: middle;
        }
    </style>
';

// Conteúdo do relatório
$html = $style;
$html .= '<h1>Relatório de Histórico de Vendas - GJ | EMBALAGENS</h1>';

// Estrutura de Título/Data Centralizados (copiada do Relatório de Estoque)
$html .= '<table border="0" cellpadding="0" cellspacing="0" style="width:100%;">
            <tr>
                <td style="width: 70%;"></td> 
                <td class="data-relatorio" style="width: 30%; text-align: right;">
                    <strong>Data do Relatório:</strong> ' . date('d/m/Y H:i:s') . '
                </td>
            </tr>
            <tr>
                <td colspan="2"><hr class="linha-separacao"></td>
            </tr>
          </table>';

// Início da Tabela
$html .= '<table border="0.5" cellpadding="3" style="width:100%; border-collapse:collapse;">';
$html .= '<thead>
             <tr class="table-header">
                 <th style="width:6%; text-align:center;">ID Venda</th>
                 <th style="width:18%; text-align:left;">Nome</th>
                 <th style="width:6%; text-align:center;">Qtd</th>
                 <th style="width:10%; text-align:left;">Marca</th>
                 <th style="width:10%; text-align:center;">Data Compra</th>
                 <th style="width:10%; text-align:right;">Valor Compra (Unit.)</th>
                 <th style="width:10%; text-align:right;">Valor Venda (Unit.)</th>
                 <th style="width:10%; text-align:center;">Data Venda</th>
                 <th style="width:10%; text-align:right;">Lucro</th>
             </tr>
           </thead>';
$html .= '<tbody>';

// Variáveis para os totais
$totalLucro = 0;
$totalValorCompra = 0;
$totalValorVenda = 0;
$contador = 0; // Para Zebra Striping

if($resultado && $resultado->num_rows > 0) {
    while($row = $resultado->fetch_assoc()) {
        $contador++;
        $rowClass = ($contador % 2 == 0) ? 'row-even' : 'row-odd'; // Aplica a classe

        // Cálculo do total de custo e venda para o item vendido (Valor Unitário * Quantidade)
        $custoUnitario = (float) $row['Valor_Compra'];
        $valorVendaUnitario = (float) $row['Valor_Venda'];
        $quantidade = (int) $row['Quantidade_Venda'];

        // O custo e venda total por linha são usados para os totais no final
        $custoTotalItem = $custoUnitario * $quantidade;
        $vendaTotalItem = $valorVendaUnitario * $quantidade;

        // Acumulação dos totais (mantive a lógica de cálculo por item * quantidade)
        $totalLucro += (float) $row['Lucro'];
        $totalValorCompra += $custoTotalItem;
        $totalValorVenda += $vendaTotalItem;

        $html .= '<tr class="' . $rowClass . '">';
        $html .= '<td style="width:6%; text-align:center;">' . $row['ID_Venda'] . '</td>';
        $html .= '<td style="width:18%">' . htmlspecialchars($row['Nome']) . '</td>';
        $html .= '<td style="width:6%; text-align:center;">' . $row['Quantidade_Venda'] . '</td>';
        $html .= '<td style="width:10%">' . htmlspecialchars($row['Marca']) . '</td>';
        $html .= '<td style="width:10%; text-align:center;">' . date('d/m/Y', strtotime($row['Data_Compra'])) . '</td>';
        // Exibindo o Valor de Compra Unitário
        $html .= '<td style="width:10%; text-align:right;">R$ ' . number_format($custoUnitario, 2, ',', '.') . '</td>'; 
        // Exibindo o Valor de Venda Unitário
        $html .= '<td style="width:10%; text-align:right;">R$ ' . number_format($valorVendaUnitario, 2, ',', '.') . '</td>'; 
        $html .= '<td style="width:10%; text-align:center;">' . date('d/m/Y', strtotime($row['Data_Venda'])) . '</td>';
        $html .= '<td style="width:10%; text-align:right; font-weight:bold;">R$ ' . number_format($row['Lucro'], 2, ',', '.') . '</td>';
        $html .= '</tr>';
    }
} else {
    // Usando a classe row-odd para centralizar a mensagem de erro
    $html .= '<tr class="row-odd"><td colspan="9" style="text-align:center;">Nenhum registro encontrado</td></tr>';
}

$html .= '</tbody></table><br>';

// --- Seção de Resumo/Totais (Usando a classe .resumo-box) ---
$html .= '<div class="resumo-box">';
$html .= '<h3>Resumo das Vendas</h3>';

// Valor Total da Compra (Custo)
$html .= '<p><strong>Total do Custo (Compra) dos Itens Vendidos:</strong> R$ ' . number_format($totalValorCompra, 2, ',', '.') . '</p>';

// Valor Total da Venda
$html .= '<p><strong>Total de Vendas (Receita Bruta):</strong> R$ ' . number_format($totalValorVenda, 2, ',', '.') . '</p>';

// Lucro Total (Destaque em verde, se preferir)
$html .= '<p><strong>Total de Lucro:</strong> <span style="color:green; font-weight:bold;">R$ ' . number_format($totalLucro, 2, ',', '.') . '</span></p>';

$html .= '</div>';
// ------------------------------

$pdf->writeHTML($html, true, false, true, false, '');

ob_end_clean(); // Limpa o buffer antes de gerar o PDF

$pdf->Output('relatorio_historico_vendas_' . date('Y-m-d') . '.pdf', 'I');

exit; // Garante que nada mais será enviado
?>