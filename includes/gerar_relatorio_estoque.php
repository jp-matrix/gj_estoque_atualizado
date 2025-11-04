<?php
ob_start(); 

// Define o fuso horário para o Brasil (São Paulo/Brasília)
date_default_timezone_set('America/Sao_Paulo'); 

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../TCPDF-main/tcpdf.php';

// Mantemos a orientação Paisagem ('L')
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

// Definir informações do documento
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistema de Estoque');
$pdf->SetTitle('Relatório de Estoque Detalhado - GJ | EMBALAGENS');
$pdf->SetSubject('Relatório de Estoque');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// Buscar dados do banco
$conexao = require __DIR__ . '/../config.php';
// Mantenha a ordenação que é importante para o estoque: validade primeiro.
$query = "SELECT * FROM view_estoque_detalhado ORDER BY Data_de_Validade, Nome";
$resultado = $conexao->query($query);

// 1. ESTILOS CSS - Copiado do Relatório de Produtos
$style = '
    <style>
        h1 {
            color: #1a73e8; 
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
            background-color: #e6e6e6; 
            font-weight: bold;
            font-size: 8pt; 
            text-align: center;
        }
        .row-odd {
            background-color: #ffffff; 
        }
        .row-even {
            background-color: #f5f5f5; 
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

$html = $style;
$html .= '<h1>Relatório de Estoque Detalhado - GJ | EMBALAGENS</h1>';

// Estrutura de Título/Data Centralizados (copiada do Relatório de Produtos)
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

$html .= '<table border="0.5" cellpadding="3" style="width:100%; border-collapse:collapse;">';

// 2. CABEÇALHO DA TABELA - INCLUINDO "FORNECEDOR" E REAJUSTANDO LARGURAS
$html .= '<thead>
            <tr class="table-header">
                <th style="width:7%">ID Estoque</th>
                <th style="width:15%">Nome</th>
                <th style="width:6%">Qtd</th>
                <th style="width:11%">Marca</th>
                <th style="width:13%">Fornecedor</th> 
                <th style="width:11%">Data Compra</th>
                <th style="width:11%">Valor Compra</th>
                <th style="width:11%">Data Validade</th>
                <th style="width:15%">Status</th>
            </tr>
          </thead>';
$html .= '<tbody>';

$totalItens = 0;
$totalInvestimento = 0;
$hoje = new DateTime();
$vencidos = 0;
$proximos = 0;
$contador = 0; // Para Zebra Striping

if($resultado && $resultado->num_rows > 0) {
    while($row = $resultado->fetch_assoc()) {
        $contador++;
        $rowClass = ($contador % 2 == 0) ? 'row-even' : 'row-odd'; // Zebra Striping
        
        $dataValidade = new DateTime($row['Data_de_Validade']);
        $intervalo = $hoje->diff($dataValidade);
        $diasParaVencer = $intervalo->format('%R%a'); // Pega o número de dias com sinal (+ ou -)
        
        $rowStyle = '';

        if($dataValidade < $hoje && $diasParaVencer < 0) {
            $status = '<span style="color:red; font-weight:bold;">VENCIDO</span>';
            $vencidos++;
            $rowStyle = 'background-color:#fcecec;'; // Fundo vermelho clarinho para vencido
        } elseif($diasParaVencer >= 0 && $diasParaVencer <= 7) {
            $status = '<span style="color:orange; font-weight:bold;">PRÓXIMO</span>';
            $proximos++;
            $rowStyle = 'background-color:#fff7e6;'; // Fundo amarelo clarinho para próximo
        } else {
            $status = '<span style="color:green; font-weight:bold;">OK</span>';
        }
        
        $html .= '<tr class="' . $rowClass . '" style="' . $rowStyle . '">';
        
        // 3. CÉLULAS DE DADOS - INCLUINDO "FORNECEDOR"
        $html .= '<td style="width:7%; text-align:center;">' . $row['ID_Estoque'] . '</td>';
        $html .= '<td style="width:15%">' . htmlspecialchars($row['Nome']) . '</td>';
        $html .= '<td style="width:6%; text-align:center;">' . $row['Quantidade_Estoque'] . '</td>';
        $html .= '<td style="width:11%">' . htmlspecialchars($row['Marca']) . '</td>';
        $html .= '<td style="width:13%">' . htmlspecialchars($row['Fornecedor']) . '</td>'; // Nova Coluna
        $html .= '<td style="width:11%; text-align:center;">' . date('d/m/Y', strtotime($row['Data_Compra'])) . '</td>';
        $html .= '<td style="width:11%; text-align:right;">R$ ' . number_format($row['Valor_Compra'], 2, ',', '.') . '</td>';
        $html .= '<td style="width:11%; text-align:center;">' . date('d/m/Y', strtotime($row['Data_de_Validade'])) . '</td>';
        $html .= '<td style="width:15%; text-align:center;">' . $status . '</td>';
        $html .= '</tr>';
        
        $totalItens += $row['Quantidade_Estoque'];
        $totalInvestimento += ($row['Valor_Compra'] * $row['Quantidade_Estoque']);
    }
} else {
    $html .= '<tr><td colspan="9" style="text-align:center;">Nenhum item em estoque</td></tr>';
}

$html .= '</tbody></table><br>';

// 4. RESUMO - Aplicando o estilo .resumo-box
$html .= '<div class="resumo-box">';
$html .= '<h3>Resumo do Estoque</h3>';
$html .= '<p><strong>Total de Itens em Estoque:</strong> ' . number_format($totalItens, 0, ',', '.') . '</p>';
$html .= '<p><strong>Total Investido:</strong> R$ ' . number_format($totalInvestimento, 2, ',', '.') . '</p>';
// Destaques de Cor no Resumo
$html .= '<p><strong>Itens Vencidos:</strong> <span style="color:red; font-weight:bold;">' . $vencidos . '</span></p>';
$html .= '<p><strong>Itens com Validade Próxima (até 7 dias):</strong> <span style="color:orange; font-weight:bold;">' . $proximos . '</span></p>';
$html .= '</div>';

$pdf->writeHTML($html, true, false, true, false, '');

ob_end_clean(); 

$pdf->Output('relatorio_estoque_' . date('Y-m-d') . '.pdf', 'I');

exit; 
?>