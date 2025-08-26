<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    // Nome da tabela (opcional, o Laravel infere automaticamente pelo plural da Model)
    protected $table = 'pedidos';

    // Campos que podem ser preenchidos em massa (mass assignment)
    protected $fillable = [
        'data',
        'filial',
        'pedido',
        'item',
        'qt',
        'vltot',
        'nota',
        'unidade_medida',
        'tipo_frete',
        'situacao_credito',
        'situacao_desconto_politica',
        'agendado',
        'liberado_fat',
        'data_agendamento',
    ];

    // Casts para tipos corretos
    protected $casts = [
        'data' => 'date',
        'qt' => 'integer',
        'vltot' => 'decimal:2',
        'agendado' => 'string',
        'liberado_fat' => 'string',
        'data_agendamento' => 'date',
    ];
}
