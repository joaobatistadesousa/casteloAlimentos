<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Importados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .table thead {
            background-color: #343a40;
            color: #fff;
        }
        .btn-import {
            width: 150px;
        }
        .btn-truncate {
            width: 200px;
        }
        .alert {
            border-radius: 8px;
            white-space: pre-line; /* Permite quebras de linha nas mensagens */
        }
        .alert-success {
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            border-left: 4px solid #dc3545;
        }
        .alert-warning {
            border-left: 4px solid #ffc107;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
        }
        .file-input-wrapper input[type=file] {
            font-size: 14px;
        }
        .validation-errors {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .validation-errors ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
    </style>
</head>
<body>
<div class="container mt-5">

    <div class="card p-4">
        <h2 class="mb-4 text-center">Pedidos Importados</h2>

        <!-- Mensagens de Sucesso -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Mensagens de Erro -->
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Mensagens de Aviso -->
        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Erros de Validação -->
        @if($errors->any())
            <div class="validation-errors">
                <h6 class="text-danger mb-3">❌ Erros de Validação:</h6>
                <ul class="text-danger">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-wrap gap-3 mb-4">
            <!-- Formulário de importação -->
            <form action="{{ route('pedidos.import') }}" method="POST" enctype="multipart/form-data" accept=".csv" class="flex-grow-1">
                @csrf
                <div class="input-group">
                    <div class="file-input-wrapper flex-grow-1">
                        <input type="file" 
                               name="file" 
                               class="form-control @error('file') is-invalid @enderror" 
                               required
                               accept=".csv,.xlsx,.txt">
                    </div>
                    <button class="btn btn-primary btn-import" type="submit">
                        <i class="fas fa-upload me-1"></i>
                        Importar
                    </button>
                </div>
                <small class="form-text text-muted mt-1">
                    Formatos aceitos: CSV (máximo 2MB)
                </small>
            </form>

            <!-- Botão de truncate -->
            <form action="{{ route('pedidos.truncate') }}" method="POST" onsubmit="return confirm('⚠️ ATENÇÃO!\n\nTem certeza que deseja apagar TODOS os pedidos?\n\nEsta ação não pode ser desfeita.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-truncate">
                    <i class="fas fa-trash-alt me-1"></i>
                    Limpar Todos os Pedidos
                </button>
            </form>
        </div>

        <!-- Instruções para o usuário -->
        <div class="alert alert-info" role="alert">
            <h6 class="alert-heading">📋 Instruções para importação:</h6>
            <p class="mb-2">O arquivo CSV deve conter as seguintes colunas obrigatórias:</p>
            <small>
                <code>data, filial, pedido, item, qt, vltot, nota, unidade_medida, tipo_frete, situacao_credito, situacao_desconto_politica, agendado, liberado_fat, data_agendamento</code>
            </small>
            <hr class="my-2">
            <small class="mb-0">
            </small>
        </div>

        @if(isset($pedidos) && count($pedidos) > 0)
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">📊 Últimos registros ({{ count($pedidos) }})</h5>
                <small class="text-muted">Exibindo os 30 registros mais recentes</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th style="min-width: 60px;">ID</th>
                            <th style="min-width: 100px;">Data</th>
                            <th style="min-width: 80px;">Filial</th>
                            <th style="min-width: 100px;">Pedido</th>
                            <th style="min-width: 80px;">Item</th>
                            <th style="min-width: 60px;">Qt</th>
                            <th style="min-width: 120px;">Valor Total</th>
                            <th style="min-width: 80px;">Nota</th>
                            <th style="min-width: 100px;">Un. Medida</th>
                            <th style="min-width: 100px;">Tipo Frete</th>
                            <th style="min-width: 120px;">Situação Crédito</th>
                            <th style="min-width: 150px;">Situação Desc. Política</th>
                            <th style="min-width: 100px;">Agendado</th>
                            <th style="min-width: 100px;">Liberado Fat</th>
                            <th style="min-width: 120px;">Data Agendamento</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pedidos as $pedido)
                            <tr>
                                <td><span class="badge bg-secondary">{{ $pedido->id }}</span></td>
                                <td>{{ $pedido->data ? date('d/m/Y', strtotime($pedido->data)) : '-' }}</td>
                                <td>{{ $pedido->filial }}</td>
                                <td><strong>{{ $pedido->pedido }}</strong></td>
                                <td>{{ $pedido->item }}</td>
                                <td><span class="badge bg-info">{{ $pedido->qt }}</span></td>
                                <td class="text-end">
                                    <strong class="text-success">
                                        R$ {{ number_format($pedido->vltot, 2, ',', '.') }}
                                    </strong>
                                </td>
                                <td>{{ $pedido->nota ?: '-' }}</td>
                                <td>{{ $pedido->unidade_medida ?: '-' }}</td>
                                <td>{{ $pedido->tipo_frete ?: '-' }}</td>
                                <td>{{ $pedido->situacao_credito ?: '-' }}</td>
                                <td>{{ $pedido->situacao_desconto_politica ?: '-' }}</td>
                                <td>
                                    @if($pedido->agendado)
                                        <span class="badge bg-success">✅ Sim</span>
                                    @else
                                        <span class="badge bg-secondary">❌ Não</span>
                                    @endif
                                </td>
                                <td>
                                    @if($pedido->liberado_fat)
                                        <span class="badge bg-success">✅ Sim</span>
                                    @else
                                        <span class="badge bg-secondary">❌ Não</span>
                                    @endif
                                </td>
                                <td>{{ $pedido->data_agendamento ? date('d/m/Y', strtotime($pedido->data_agendamento)) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center mt-5 mb-5">
                <div class="display-1 text-muted mb-3">📄</div>
                <h5 class="text-muted">Nenhum pedido importado ainda</h5>
                <p class="text-muted">Faça o upload de um arquivo CSV para começar</p>
            </div>
        @endif
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>