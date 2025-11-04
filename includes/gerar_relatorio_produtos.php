<?php
ob_start();

// Define o fuso horário para o Brasil (São Paulo/Brasília)
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../TCPDF-main/tcpdf.php';

// Orientação para Paisagem ('L') para acomodar mais colunas
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

// ... (Configurações do Documento)

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistema de Estoque');
$pdf->SetTitle('Relatório de Produtos - GJ | EMBALAGENS');
$pdf->SetSubject('Relatório de Produtos');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// Buscar dados do banco
$conexao = require __DIR__ . '/../config.php';
$query = "SELECT * FROM view_produtos_completos ORDER BY Nome, Marca";
$resultado = $conexao->query($query);

// MELHORIA VISUAL: Estilos CSS padronizados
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
        /* Estilos para o Resumo Padronizado */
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
$html .= '<h1>Relatório de Produtos - GJ | EMBALAGENS</h1>';

// Estrutura de Título/Data Centralizados (PADRONIZADO)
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

$html .= '<thead>
            <tr class="table-header">
                <th style="width:5%">ID</th>
                <th style="width:18%">Nome</th>
                <th style="width:6%">Qtd</th>
                <th style="width:6%">Est. Mín.</th>
                <th style="width:6%">Est. Máx.</th>
                <th style="width:10%">Marca</th>
                <th style="width:9%">Valor Venda</th>
                <th style="width:8%">Capac./Peso</th>
                <th style="width:8%">Tipo Emb.</th>
                <th style="width:8%">Material</th>
                <th style="width:16%">Descrição</th>
            </tr>
        </thead>';
$html .= '<tbody>';

$totalProdutos = 0;
$valorBrutoTotal = 0.00; 
$contador = 0;
$produtosEstoqueCritico = 0; // Contador para o resumo

if($resultado && $resultado->num_rows > 0) {
    while($row = $resultado->fetch_assoc()) {
        $contador++;
        $rowClass = ($contador % 2 == 0) ? 'row-even' : 'row-odd';
        
        $qtdAtual = $row['Quantidade_Produto'];
        $valorVenda = (float)$row['Valor_Venda'];
        $estoqueMinimo = (int)($row['Estoque_Minimo'] ?? 0);
        
        // CÁLCULO: Adiciona o valor total (Quantidade * Valor de Venda) ao totalizador
        $valorBrutoTotal += ($qtdAtual * $valorVenda);
        
        $rowStyle = '';
        if ($qtdAtual < $estoqueMinimo && $estoqueMinimo > 0) {
            $rowStyle = 'background-color:#ffe0b2;'; // Alerta de Estoque Crítico (Laranja Claro)
            $produtosEstoqueCritico++;
        }
        
        $html .= '<tr class="' . $rowClass . '" style="' . $rowStyle . '">';
        
        // Colunas
        $html .= '<td style="width:5%; text-align:center;">' . $row['ID_Produto'] . '</td>';
        $html .= '<td style="width:18%">' . htmlspecialchars($row['Nome']) . '</td>';
        $html .= '<td style="width:6%; text-align:center;">' . $qtdAtual . '</td>';
        
        $html .= '<td style="width:6%; text-align:center;">' . ($row['Estoque_Minimo'] ?? '-') . '</td>';
        $html .= '<td style="width:6%; text-align:center;">' . ($row['Estoque_Maximo'] ?? '-') . '</td>';
        
        $html .= '<td style="width:10%">' . htmlspecialchars($row['Marca']) . '</td>';
        $html .= '<td style="width:9%; text-align:right;">R$ ' . number_format($valorVenda, 2, ',', '.') . '</td>';
        
        $html .= '<td style="width:8%; text-align:center;">' . htmlspecialchars($row['Capac_Peso'] ?? '-') . '</td>';
        $html .= '<td style="width:8%; text-align:center;">' . htmlspecialchars($row['Tipo_Embalagem'] ?? '-') . '</td>';
        $html .= '<td style="width:8%; text-align:center;">' . htmlspecialchars($row['Material'] ?? '-') . '</td>';

        $html .= '<td style="width:16%">' . htmlspecialchars(substr($row['Descricao'], 0, 80)) . '</td>';
        $html .= '</tr>';
        
        $totalProdutos += $qtdAtual;
    }
} else {
    $html .= '<tr class="row-odd"><td colspan="11" style="text-align:center;">Nenhum produto cadastrado</td></tr>';
}

$html .= '</tbody></table><br>';

// 4. RESUMO - Aplicando o estilo .resumo-box (PADRONIZADO)
$html .= '<div class="resumo-box">';
$html .= '<h3>Resumo do Cadastro de Produtos</h3>';

// Total de Produtos
$html .= '<p><strong>Total de Produtos em Estoque (Unidades):</strong> ' . number_format($totalProdutos, 0, ',', '.') . '</p>';

// Valor Bruto Total de Venda
$html .= '<p><strong>Valor Total de Venda (Estoque Bruto):</strong> <span style="color:#1a73e8; font-weight:bold;">R$ ' . number_format($valorBrutoTotal, 2, ',', '.') . '</span></p>';

// Destaque de Produtos em Estoque Crítico
$html .= '<p><strong>Produtos Abaixo do Estoque Mínimo:</strong> <span style="color:#ff9800; font-weight:bold;">' . $produtosEstoqueCritico . '</span></p>';

$html .= '</div>';

$pdf->writeHTML($html, true, false, true, false, '');

ob_end_clean();

$pdf->Output('relatorio_produtos_' . date('Y-m-d') . '.pdf', 'I');

exit;
?>