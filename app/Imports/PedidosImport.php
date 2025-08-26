<?php

namespace App\Imports;

use App\Models\Pedido;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Validation\Rule;

class PedidosImport implements ToModel, WithHeadingRow, WithChunkReading, WithValidation
{
    /**
     * Colunas esperadas no CSV
     */
    private $expectedColumns = [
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
        'data_agendamento'
    ];

    public function model(array $row)
    {
        // Debug: vamos ver as colunas que chegaram
        \Log::info('Colunas encontradas no CSV:', array_keys($row));
        
        // Valida se todas as colunas necessárias existem
        try {
            $this->validateColumns($row);
        } catch (\Exception $e) {
            \Log::error('Erro de validação de colunas: ' . $e->getMessage());
            throw $e;
        }

        // Converte datas
        $data = $this->convertDate($row['data']);
        $dataAgendamento = $this->convertDate($row['data_agendamento']);

        // Converte valor monetário para decimal
        $vltot = $this->convertCurrency($row['vltot']);

        // Define critérios únicos para identificar o registro
        $uniqueFields = [
            'pedido' => $row['pedido'] ?? null,
            'item' => $row['item'] ?? null,
            'filial' => $row['filial'] ?? null,
        ];

        // Dados para atualizar ou criar
        $updateData = [
            'data' => $data,
            'qt' => $this->sanitizeNumber($row['qt']),
            'vltot' => $vltot,
            'nota' => $row['nota'] ?? null,
            'unidade_medida' => $row['unidade_medida'] ?? null,
            'tipo_frete' => $row['tipo_frete'] ?? null,
            'situacao_credito' => $row['situacao_credito'] ?? null,
            'situacao_desconto_politica' => $row['situacao_desconto_politica'] ?? null,
            'agendado' => $this->convertBoolean($row['agendado']),
            'liberado_fat' => $this->convertBoolean($row['liberado_fat']),
            'data_agendamento' => $dataAgendamento,
        ];

        // Usa updateOrCreate para atualizar se existir ou criar se não existir
        return Pedido::updateOrCreate($uniqueFields, $updateData);
    }

    /**
     * Valida se as colunas necessárias existem no CSV
     */
    private function validateColumns(array $row)
    {
        $missingColumns = [];
        $availableColumns = array_keys($row);
        
        // Normaliza nomes das colunas (remove espaços, converte para minúsculas)
        $normalizedAvailable = array_map(function($col) {
            return strtolower(trim(str_replace(' ', '_', $col)));
        }, $availableColumns);
        
        $normalizedExpected = array_map(function($col) {
            return strtolower(trim($col));
        }, $this->expectedColumns);
        
        foreach ($normalizedExpected as $expectedCol) {
            if (!in_array($expectedCol, $normalizedAvailable)) {
                $missingColumns[] = $expectedCol;
            }
        }

        if (!empty($missingColumns)) {
            $errorMessage = "❌ COLUNAS OBRIGATÓRIAS NÃO ENCONTRADAS:\n" .
                          "➤ Faltando: " . implode(', ', $missingColumns) . "\n" .
                          "➤ Encontradas: " . implode(', ', $availableColumns) . "\n" .
                          "➤ Certifique-se que o CSV possui EXATAMENTE estas colunas: " . implode(', ', $this->expectedColumns);
                          
            \Log::error('Erro de validação de colunas: ' . $errorMessage);
            throw new \Exception($errorMessage);
        }
        
        // Se chegou até aqui, cria um mapeamento normalizado
        $this->createColumnMapping($row, $availableColumns, $normalizedAvailable);
    }
    
    /**
     * Cria mapeamento de colunas normalizadas
     */
    private function createColumnMapping(array &$row, array $originalColumns, array $normalizedColumns)
    {
        $newRow = [];
        
        foreach ($originalColumns as $index => $originalCol) {
            $normalizedCol = $normalizedColumns[$index];
            
            // Mapeia para o nome esperado
            if (in_array($normalizedCol, array_map('strtolower', $this->expectedColumns))) {
                $expectedCol = $this->expectedColumns[array_search($normalizedCol, array_map('strtolower', $this->expectedColumns))];
                $newRow[$expectedCol] = $row[$originalCol];
            }
        }
        
        // Substitui o array original pelo normalizado
        $row = $newRow;
    }

    /**
     * Converte data do formato brasileiro para formato banco
     */
    private function convertDate($dateString)
    {
        if (empty($dateString)) {
            return null;
        }

        try {
            // Tenta diferentes formatos de data
            if (strpos($dateString, '/') !== false) {
                // Formato brasileiro: dd/mm/yyyy
                return Carbon::createFromFormat('d/m/Y', $dateString)->format('Y-m-d');
            } elseif (strpos($dateString, '-') !== false) {
                // Formato ISO: yyyy-mm-dd
                return Carbon::createFromFormat('Y-m-d', $dateString)->format('Y-m-d');
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Converte valor monetário para decimal
     */
    private function convertCurrency($value)
    {
        if (empty($value)) {
            return 0;
        }

        // Remove símbolos monetários e espaços
        $value = str_replace(['R$', '$', ' '], '', $value);
        
        // Se tem vírgula como separador decimal (formato brasileiro)
        if (strpos($value, ',') !== false) {
            // Remove pontos (separadores de milhar) e troca vírgula por ponto
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return (float) $value;
    }

    /**
     * Converte valor para número inteiro
     */
    private function sanitizeNumber($value)
    {
        if (empty($value)) {
            return 0;
        }

        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Converte valores para boolean
     */
    private function convertBoolean($value)
    {
        if (empty($value)) {
            return false;
        }

        // Converte diferentes representações para boolean
        $value = strtolower(trim($value));
        
        return in_array($value, ['1', 'true', 'sim', 'yes', 'verdadeiro', 'on']);
    }

    /**
     * Validação dos dados
     */
    public function rules(): array
    {
        return [
            'pedido' => 'required',
            'item' => 'required',
            'filial' => 'required',
        ];
    }

    /**
     * Mensagens de erro personalizadas
     */
    public function customValidationMessages()
    {
        return [
            'pedido.required' => 'O campo pedido é obrigatório.',
            'item.required' => 'O campo item é obrigatório.',
            'filial.required' => 'O campo filial é obrigatório.',
        ];
    }

    public function chunkSize(): int
    {
        return 500; // Reduzido para melhor controle
    }
}