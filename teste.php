<?php
session_start();
// Redireciona para o login se não for um admin ou colaborador
if (!isset($_SESSION['usuario_logado']) || !in_array($_SESSION['tipo_usuario'], ['admin', 'colaborador'])) {
    header("Location: Login.php");
    exit();
}
// Carrega as permissões do usuário
$permissoes = $_SESSION['permissoes'] ?? [];
$tipo_usuario = $_SESSION['tipo_usuario'] ?? 'colaborador';

// Função para verificar se o usuário tem permissão para ver ou editar um módulo
function temPermissao($modulo, $acao, $permissoes, $tipo_usuario) {
    if ($tipo_usuario === 'admin') return true; // Admin pode tudo
    return in_array("{$modulo}_{$acao}", $permissoes);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Gestão - Solstice Mix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/painel.css">
</head>
<body>
    <div class="sidebar">
        <h3><i class="fas fa-coffee"></i> Solstice Mix</h3>
        <a href="#dashboard" class="nav-link active"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
        <?php if (temPermissao('pedidos', 'ver', $permissoes, $tipo_usuario)): ?><a href="#pedidos" class="nav-link"><i class="fas fa-receipt me-2"></i>Pedidos</a><?php endif; ?>
        <?php if (temPermissao('cardapio', 'ver', $permissoes, $tipo_usuario)): ?><a href="#cardapio" class="nav-link"><i class="fas fa-book-open me-2"></i>Cardápio</a><?php endif; ?>
        <?php if (temPermissao('estoque', 'ver', $permissoes, $tipo_usuario)): ?><a href="#estoque" class="nav-link"><i class="fas fa-boxes me-2"></i>Estoque</a><?php endif; ?>
        <?php if (temPermissao('clientes', 'ver', $permissoes, $tipo_usuario)): ?><a href="#clientes" class="nav-link"><i class="fas fa-users me-2"></i>Clientes</a><?php endif; ?>
        <?php if (temPermissao('financeiro', 'ver', $permissoes, $tipo_usuario)): ?><a href="#financeiro" class="nav-link"><i class="fas fa-chart-line me-2"></i>Financeiro</a><?php endif; ?>
        <?php if (temPermissao('financeiro', 'ver', $permissoes, $tipo_usuario)): ?><a href="#analytics" class="nav-link"><i class="fas fa-chart-pie me-2"></i>Análises</a><?php endif; ?>
        <?php if (temPermissao('colaboradores', 'ver', $permissoes, $tipo_usuario)): ?><a href="#colaboradores" class="nav-link"><i class="fas fa-users-cog me-2"></i>Colaboradores</a><?php endif; ?>
        <?php if (temPermissao('cupons', 'ver', $permissoes, $tipo_usuario)): ?><a href="#cupons" class="nav-link"><i class="fas fa-ticket-alt me-2"></i>Cupons</a><?php endif; ?>
        <?php if (temPermissao('configuracoes', 'ver', $permissoes, $tipo_usuario)): ?><a href="#configuracoes" class="nav-link"><i class="fas fa-cog me-2"></i>Configurações</a><?php endif; ?>
        <hr>
        <a href="Index.php" class="nav-link"><i class="fas fa-home me-2"></i>Ir para o site</a>
        <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-2"></i>Sair</a>
    </div>

    <div class="main-content">
        <div id="dashboard" class="content-section">
            <h2>Dashboard</h2>
            <div class="row mb-4">
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6 text-muted">Vendas Hoje</h4><p id="kpi-sales-today" class="h3 mb-0">R$ 0,00</p></div></div>
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6 text-muted">Pedidos Pendentes</h4><p id="kpi-pending-orders" class="h3 mb-0">0</p></div></div>
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6 text-muted">Novos Clientes (Mês)</h4><p id="kpi-new-customers" class="h3 mb-0">0</p></div></div>
            </div>
            <div class="row">
                <div class="col-lg-7 mb-4">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3">Vendas nos Últimos 7 Dias</h5>
                        <div class="chart-container"><canvas id="salesChart"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-5 mb-4">
                     <div class="card p-3 h-100">
                        <h5 class="mb-3">Últimos Pedidos</h5>
                        <div id="recent-orders-container" class="table-responsive"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="pedidos" class="content-section" style="display: none;">
            <h2>Pedidos Recebidos</h2>
            <div id="listaPedidos" class="grid-itens mt-4"></div>
        </div>

        <div id="cardapio" class="content-section" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gerenciar Cardápio</h2>
                <?php if (temPermissao('cardapio', 'editar', $permissoes, $tipo_usuario)): ?>
                    <button id="btnNovoItemCardapio" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Adicionar Item</button>
                <?php endif; ?>
            </div>
            <input type="text" id="pesquisaCardapio" class="form-control w-50 mb-4" placeholder="Pesquisar por nome ou categoria...">
            <div id="listaItensCardapio" class="grid-itens"></div>
            <div id="formularioCardapioContainer" class="mt-5" style="display: none;">
                <h3 id="formTituloCardapio"></h3>
                <form id="formCardapio" class="card card-body">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label">Nome do Item</label><input type="text" name="nome" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Categoria</label><input type="text" name="categoria" class="form-control" list="categorias-list" placeholder="Digite ou selecione"><datalist id="categorias-list"></datalist></div>
                        <div class="col-12"><label class="form-label">Descrição</label><textarea name="descricao" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-4"><label class="form-label">Preço de Venda (R$)</label><input type="number" name="preco_venda" class="form-control" step="0.01" required></div>
                        <div class="col-md-4"><label class="form-label">Custo do Item (R$)</label><input type="number" name="custo_item" class="form-control" step="0.01"></div>
                        <div class="col-md-4"><label class="form-label">URL da Imagem</label><input type="text" name="imagem_url" class="form-control"></div>
                    </div>
                    <div class="form-check my-3"><input type="checkbox" name="disponivel" class="form-check-input" value="1" checked><label class="form-check-label">Item Disponível</label></div>
                    <div class="d-flex gap-2"><button type="submit" class="btn btn-success">Salvar</button><button type="button" id="btnCancelarCardapio" class="btn btn-secondary">Cancelar</button></div>
                </form>
            </div>
        </div>

        <div id="estoque" class="content-section" style="display: none;">
             <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gerenciar Estoque</h2>
                <?php if (temPermissao('estoque', 'editar', $permissoes, $tipo_usuario)): ?>
                    <button id="btnNovoProduto" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Adicionar Produto</button>
                <?php endif; ?>
            </div>
            <input type="text" id="pesquisaEstoque" class="form-control w-50 mb-4" placeholder="Pesquisar por nome ou categoria...">
            <div id="listaEstoque" class="grid-itens"></div>
            <div id="formularioEstoqueContainer" class="mt-5" style="display: none;">
                <h3 id="formTituloEstoque"></h3>
                <form id="formEstoque" class="card card-body">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label">Nome do Produto</label><input type="text" name="item" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Categoria</label><input type="text" name="categoria" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Descrição</label><textarea name="descricao" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-4"><label class="form-label">Quantidade em Estoque</label><input type="number" name="quantidade" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Custo Unitário (R$)</label><input type="number" name="custo_unitario" class="form-control" step="0.01" required></div>
                         <div class="col-md-4"><label class="form-label">Data de Validade</label><input type="date" name="data_validade" class="form-control"></div>
                    </div>
                    <div class="d-flex gap-2 mt-4"><button type="submit" class="btn btn-success">Salvar Produto</button><button type="button" id="btnCancelarEstoque" class="btn btn-secondary">Cancelar</button></div>
                </form>
            </div>
        </div>

        <div id="clientes" class="content-section" style="display: none;">
            <h2>Gerenciar Clientes</h2>
            <input type="text" id="pesquisaClientes" class="form-control w-50 mb-4" placeholder="Pesquisar por nome ou email...">
            <div id="listaClientes" class="table-responsive"></div>
        </div>
        
        <div id="financeiro" class="content-section" style="display: none;">
            <h2>Visão Geral Financeira</h2>
             <div class="row mb-4">
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6">Receita Bruta (Últimos 30 dias)</h4><p id="summary-revenue" class="h3 mb-0">R$ 0,00</p></div></div>
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6">Despesas (Últimos 30 dias)</h4><p id="summary-expenses" class="h3 mb-0">R$ 0,00</p></div></div>
                <div class="col-lg-4"><div class="card text-center p-3"><h4 class="h6">Lucro (Últimos 30 dias)</h4><p id="summary-profit" class="h3 mb-0">R$ 0,00</p></div></div>
            </div>

            <div class="card p-3 mb-4">
                <h5><i class="fas fa-file-invoice-dollar me-2"></i>Gerar Relatório Financeiro</h5>
                <form id="report-form" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="report-start-date" class="form-label">Data de Início</label>
                        <input type="date" id="report-start-date" name="inicio" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label for="report-end-date" class="form-label">Data de Fim</label>
                        <input type="date" id="report-end-date" name="fim" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Gerar</button>
                    </div>
                </form>
            </div>

            <div class="row mb-4">
                <div class="col-lg-12"><div class="card p-3"><h5 class="mb-3">Receita por Dia (Últimos 15 dias)</h5><div class="chart-container"><canvas id="revenueChart"></canvas></div></div></div>
            </div>
             <?php if (temPermissao('financeiro', 'editar', $permissoes, $tipo_usuario)): ?>
            <div class="card p-3 mb-4">
                <h5><i class="fas fa-plus-circle me-2"></i>Adicionar Nova Despesa</h5>
                <form id="expense-form">
                    <div class="form-field"><label for="expense-description" class="form-label">Descrição</label><input type="text" id="expense-description" name="descricao" class="form-control" required></div>
                    <div class="form-field"><label for="expense-amount" class="form-label">Valor (R$)</label><input type="number" id="expense-amount" name="valor" class="form-control" step="0.01" required></div>
                    <div class="form-field"><label for="expense-date" class="form-label">Data</label><input type="date" id="expense-date" name="data_despesa" class="form-control" required></div>
                    <div class="form-field"><label for="expense-category" class="form-label">Categoria</label><input type="text" id="expense-category" name="categoria" class="form-control" placeholder="Ex: Fornecedor, Salário"></div>
                    <button type="submit" class="btn btn-success">Adicionar</button>
                </form>
            </div>
            <?php endif; ?>
            <div class="card p-3">
                 <h5><i class="fas fa-history me-2"></i>Histórico de Transações</h5>
                 <div class="table-responsive" id="transactions-container"></div>
            </div>
        </div>

        <div id="analytics" class="content-section" style="display: none;">
            <h2>Análises de Desempenho</h2>
            <div class="row mb-4">
                <div class="col-lg-4">
                    <div class="card text-center p-3 h-100">
                        <h4 class="h6 text-muted">Valor Médio por Pedido</h4>
                        <p id="analytics-avg-order" class="h3 mb-0">R$ 0,00</p>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3">Produtos Mais Vendidos</h5>
                        <div id="analytics-best-sellers" class="table-responsive"></div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3">Horários de Pico de Pedidos</h5>
                        <div class="chart-container"><canvas id="peakHoursChart"></canvas></div>
                    </div>
                </div>
                 <div class="col-lg-12 mb-4">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3">Clientes Mais Fiéis (Top 10 por valor gasto)</h5>
                        <div id="analytics-loyal-customers" class="table-responsive"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="colaboradores" class="content-section" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gerenciar Colaboradores</h2>
                 <?php if (temPermissao('colaboradores', 'editar', $permissoes, $tipo_usuario)): ?>
                    <button id="btnNovoColaborador" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Adicionar Colaborador</button>
                <?php endif; ?>
            </div>
            <div id="listaColaboradores" class="table-responsive"></div>
            <div id="formularioColaboradorContainer" class="mt-5" style="display: none;">
                <h3 id="formTituloColaborador"></h3>
                <form id="formColaborador" class="card card-body">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nome</label><input type="text" name="nome" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Cargo</label><input type="text" name="cargo" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Login</label><input type="text" name="login" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Senha</label><input type="password" name="senha" class="form-control" placeholder="Deixe em branco para não alterar"><small class="form-text text-muted">Mínimo de 4 caracteres.</small></div>
                    </div>
                    <hr class="my-4">
                    <h5>Permissões</h5>
                    <div id="permissoes-container" class="row"></div>
                    <div class="d-flex gap-2 mt-4"><button type="submit" class="btn btn-success">Salvar</button><button type="button" id="btnCancelarColaborador" class="btn btn-secondary">Cancelar</button></div>
                </form>
            </div>
        </div>

        <div id="cupons" class="content-section" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Gerenciar Cupons de Desconto</h2>
                <?php if (temPermissao('cupons', 'editar', $permissoes, $tipo_usuario)): ?>
                    <button id="btnNovoCupom" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Adicionar Cupom</button>
                <?php endif; ?>
            </div>
            <div id="listaCupons" class="table-responsive"></div>
            <div id="formularioCupomContainer" class="mt-5" style="display: none;">
                <h3 id="formTituloCupom"></h3>
                <form id="formCupom" class="card card-body">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Código do Cupom</label><input type="text" name="codigo" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label class="form-label">Tipo de Desconto</label><select name="tipo_desconto" class="form-select"><option value="percentual">Percentual (%)</option><option value="fixo">Valor Fixo (R$)</option></select></div>
                        <div class="col-md-6"><label class="form-label">Valor do Desconto</label><input type="number" name="valor" class="form-control" step="0.01" required></div>
                        <div class="col-md-6"><label class="form-label">Data de Validade (opcional)</label><input type="date" name="data_validade" class="form-control"></div>
                    </div>
                    <div class="form-check my-3"><input type="checkbox" name="ativo" class="form-check-input" value="1" checked><label class="form-check-label">Cupom Ativo</label></div>
                    <div class="d-flex gap-2"><button type="submit" class="btn btn-success">Salvar Cupom</button><button type="button" id="btnCancelarCupom" class="btn btn-secondary">Cancelar</button></div>
                </form>
            </div>
        </div>
        
        <div id="configuracoes" class="content-section" style="display: none;">
            <h2>Configurações da Cafeteria</h2>
            <div class="card">
                <div class="card-body">
                    <form id="formConfiguracoes">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="config-nome-cafeteria" class="form-label">Nome da Cafeteria</label>
                                <input type="text" class="form-control" id="config-nome-cafeteria" name="nome_cafeteria">
                            </div>
                            <div class="col-md-6">
                                <label for="config-telefone" class="form-label">Telefone de Contato</label>
                                <input type="text" class="form-control" id="config-telefone" name="telefone_contato">
                            </div>
                            <div class="col-12">
                                <label for="config-endereco" class="form-label">Local de Funcionamento / Endereço</label>
                                <textarea class="form-control" id="config-endereco" name="local_funcionamento" rows="2"></textarea>
                            </div>
                             <div class="col-md-6">
                                <label for="config-horario-seg-sex" class="form-label">Horário (Segunda a Sexta)</label>
                                <input type="text" class="form-control" id="config-horario-seg-sex" name="horario_seg_sex" placeholder="Ex: 07:00 - 20:00">
                            </div>
                             <div class="col-md-6">
                                <label for="config-horario-sab-dom" class="form-label">Horário (Sábado e Domingo)</label>
                                <input type="text" class="form-control" id="config-horario-sab-dom" name="horario_sab_dom" placeholder="Ex: 08:00 - 22:00">
                            </div>
                        </div>
                        <?php if (temPermissao('configuracoes', 'editar', $permissoes, $tipo_usuario)): ?>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Salvar Configurações</button>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

    </div>
    
    <script>
        // Injeta as permissões do PHP para o JavaScript
        const USER_PERMISSIONS = <?php echo json_encode($permissoes); ?>;
        const USER_TYPE = '<?php echo $tipo_usuario; ?>';
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/painel.js"></script>
</body>
</html>