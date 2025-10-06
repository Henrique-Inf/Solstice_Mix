<?php
session_start();
// Impede o acesso direto se não estiver logado como admin ou colaborador
if (!isset($_SESSION['usuario_logado']) || !in_array($_SESSION['tipo_usuario'], ['admin', 'colaborador'])) {
    die("Acesso negado. Você não tem permissão para visualizar esta página.");
}
require_once 'conexao.php';

// Define as datas padrão (mês atual) se não forem fornecidas na URL
$data_inicio = $_GET['inicio'] ?? date('Y-m-01');
$data_fim = $_GET['fim'] ?? date('Y-m-t');

try {
    // 1. Busca o total de receitas (apenas de pedidos com status 'Finalizado')
    $stmt_receitas = $pdo->prepare("SELECT SUM(valor_total) as total FROM pedidos WHERE status = 'Finalizado' AND DATE(data_pedido) BETWEEN ? AND ?");
    $stmt_receitas->execute([$data_inicio, $data_fim]);
    $receita_total = $stmt_receitas->fetchColumn() ?: 0;

    // 2. Busca o total de despesas
    $stmt_despesas = $pdo->prepare("SELECT SUM(valor) as total FROM despesas WHERE data_despesa BETWEEN ? AND ?");
    $stmt_despesas->execute([$data_inicio, $data_fim]);
    $despesa_total = $stmt_despesas->fetchColumn() ?: 0;

    // 3. Busca todas as transações (receitas e despesas) para detalhamento
    $sql_transacoes = "(SELECT 'Receita' as tipo, p.data_pedido as data, CONCAT('Pedido #', p.id) as detalhes, p.valor_total as valor FROM pedidos p WHERE p.status = 'Finalizado' AND DATE(p.data_pedido) BETWEEN ? AND ?) UNION ALL (SELECT 'Despesa' as tipo, d.data_despesa as data, d.descricao as detalhes, -d.valor as valor FROM despesas d WHERE d.data_despesa BETWEEN ? AND ?) ORDER BY data ASC";
    $stmt_transacoes = $pdo->prepare($sql_transacoes);
    $stmt_transacoes->execute([$data_inicio, $data_fim, $data_inicio, $data_fim]);
    $transacoes = $stmt_transacoes->fetchAll(PDO::FETCH_ASSOC);

    // 4. Calcula o lucro
    $lucro = $receita_total - $despesa_total;

} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados para gerar o relatório: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Financeiro - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none; }
            body { -webkit-print-color-adjust: exact; } /* Garante que as cores de fundo sejam impressas */
        }
        .valor-positivo { color: #198754; }
        .valor-negativo { color: #dc3545; }
        #report-content { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3 no-print">
            <div>
                <h1 class="h3 mb-0">Visualização de Relatório</h1>
                <p class="text-muted mb-0">Solstice Mix</p>
            </div>
            <div class="d-flex gap-2">
                <a href="../teste.php#financeiro" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Voltar</a>
                <button onclick="window.print()" class="btn btn-info"><i class="fas fa-print me-2"></i>Imprimir</button>
                <button id="download-txt" class="btn btn-outline-primary"><i class="fas fa-file-alt me-2"></i>Baixar TXT</button>
                <button id="download-pdf" class="btn btn-primary"><i class="fas fa-file-pdf me-2"></i>Baixar PDF</button>
            </div>
        </div>

        <div id="report-content">
            <div class="text-center mb-4 d-none d-print-block"> <h1 class="h3 mb-0">Relatório Financeiro</h1>
                 <p class="text-muted mb-0">Solstice Mix</p>
            </div>

            <div class="card p-3 mb-4 bg-light border-0">
                <h4>Período: de <?php echo date("d/m/Y", strtotime($data_inicio)); ?> a <?php echo date("d/m/Y", strtotime($data_fim)); ?></h4>
            </div>

            <div class="row text-center mb-4">
                <div class="col-md-4"><div class="card p-3 h-100"><h5 class="h6 text-muted">Total de Receitas</h5><h4 class="valor-positivo mb-0">R$ <?php echo number_format($receita_total, 2, ',', '.'); ?></h4></div></div>
                <div class="col-md-4"><div class="card p-3 h-100"><h5 class="h6 text-muted">Total de Despesas</h5><h4 class="valor-negativo mb-0">R$ <?php echo number_format($despesa_total, 2, ',', '.'); ?></h4></div></div>
                <div class="col-md-4"><div class="card p-3 h-100"><h5 class="h6 text-muted">Lucro Líquido</h5><h4 class="<?php echo $lucro >= 0 ? 'valor-positivo' : 'valor-negativo'; ?> mb-0">R$ <?php echo number_format($lucro, 2, ',', '.'); ?></h4></div></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Detalhamento das Transações</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th class="text-end">Valor (R$)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transacoes)): ?>
                                <tr><td colspan="4" class="text-center p-4">Nenhuma transação encontrada no período selecionado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($transacoes as $t): ?>
                                    <tr>
                                        <td><?php echo date("d/m/Y", strtotime($t['data'])); ?></td>
                                        <td><span class="badge bg-<?php echo $t['tipo'] === 'Receita' ? 'success' : 'danger'; ?>"><?php echo $t['tipo']; ?></span></td>
                                        <td><?php echo htmlspecialchars($t['detalhes']); ?></td>
                                        <td class="text-end <?php echo $t['valor'] >= 0 ? 'valor-positivo' : 'valor-negativo'; ?> fw-bold"><?php echo number_format(abs($t['valor']), 2, ',', '.'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="text-center text-muted mt-4"><small>Relatório gerado em <?php echo date("d/m/Y H:i:s"); ?></small></p>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <script>
        document.getElementById('download-pdf').addEventListener('click', () => {
            const reportContent = document.getElementById('report-content');
            const { jsPDF } = window.jspdf;
            
            html2canvas(reportContent, { scale: 2 }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF({
                    orientation: 'p',
                    unit: 'mm',
                    format: 'a4'
                });
                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = (canvas.height * pdfWidth) / canvas.width;
                pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
                pdf.save("relatorio-financeiro-<?php echo $data_inicio; ?>-a-<?php echo $data_fim; ?>.pdf");
            });
        });

        document.getElementById('download-txt').addEventListener('click', () => {
            let textContent = `RELATÓRIO FINANCEIRO - SOLSTICE MIX\n`;
            textContent += `==================================================\n`;
            textContent += `Período: de <?php echo date("d/m/Y", strtotime($data_inicio)); ?> a <?php echo date("d/m/Y", strtotime($data_fim)); ?>\n`;
            textContent += `==================================================\n\n`;

            textContent += `RESUMO:\n`;
            textContent += `  - Total de Receitas: R$ <?php echo number_format($receita_total, 2, ',', '.'); ?>\n`;
            textContent += `  - Total de Despesas: R$ <?php echo number_format($despesa_total, 2, ',', '.'); ?>\n`;
            textContent += `  - Lucro Líquido:     R$ <?php echo number_format($lucro, 2, ',', '.'); ?>\n\n`;
            
            textContent += `DETALHAMENTO DAS TRANSAÇÕES:\n`;
            textContent += `--------------------------------------------------\n`;
            
            <?php if (empty($transacoes)): ?>
                textContent += `Nenhuma transação encontrada no período selecionado.\n`;
            <?php else: ?>
                textContent += `Data       | Tipo      | Descrição                               | Valor (R$)\n`;
                textContent += `--------------------------------------------------------------------------\n`;
                <?php foreach ($transacoes as $t): ?>
                    textContent += `<?php echo date("d/m/Y", strtotime($t['data'])); ?> | `
                               + `<?php echo str_pad($t['tipo'], 9); ?> | `
                               + `<?php echo str_pad(htmlspecialchars($t['detalhes']), 39); ?> | `
                               + `<?php echo str_pad(number_format(abs($t['valor']), 2, ',', '.'), 10, ' ', STR_PAD_LEFT); ?>\n`;
                <?php endforeach; ?>
            <?php endif; ?>
            
            textContent += `\n--------------------------------------------------\n`;
            textContent += `Relatório gerado em: <?php echo date("d/m/Y H:i:s"); ?>\n`;

            const blob = new Blob([textContent], { type: 'text/plain' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = "relatorio-financeiro-<?php echo $data_inicio; ?>-a-<?php echo $data_fim; ?>.txt";
            link.click();
            URL.revokeObjectURL(link.href);
        });
    </script>
</body>
</html>