<?php

namespace App\Http\Controllers;

use App\Imports\PedidosImport;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Illuminate\Validation\ValidationException as LaravelValidationException;

class PedidoImportController extends Controller
{
    public function showForm()
    {
        // Busca todos os pedidos para exibição inicial (opcional, pode limitar com paginate)
        $pedidos = Pedido::orderBy('id', 'desc')->limit(50)->get();

        return view('pedidos.import', compact('pedidos'));
    }

    public function import(Request $request)
    {
        try {
            // Validação do arquivo
            $request->validate([
                'file' => 'required|mimes:csv,xlsx,txt|max:2048',
            ], [
                'file.required' => 'Por favor, selecione um arquivo.',
                'file.mimes' => 'O arquivo deve ser do tipo CSV, XLSX ou TXT.',
                'file.max' => 'O arquivo deve ter no máximo 2MB.',
            ]);

            $file = $request->file('file');

            // Tenta fazer a importação
            Excel::import(new PedidosImport, $file);

            // Busca os últimos registros importados para exibir na tabela
            $pedidos = Pedido::orderBy('id', 'desc')->limit(50)->get();

            return view('pedidos.import', compact('pedidos'))
                ->with('success', '✅ CSV importado com sucesso! ' . $pedidos->count() . ' registros processados.');

        } catch (LaravelValidationException $e) {
            // Erro de validação do Laravel (arquivo)
            return redirect()->route('pedidos.import.form')
                ->withErrors($e->validator->errors())
                ->withInput();

        } catch (ValidationException $e) {
            // Erro de validação do Excel (dados do CSV)
            $failures = $e->failures();
            $errorMessages = [];
            
            foreach ($failures as $failure) {
                $errorMessages[] = "Linha {$failure->row()}: " . implode(', ', $failure->errors());
            }
            
            $errorMessage = "❌ ERRO DE VALIDAÇÃO DOS DADOS:\n" . implode("\n", array_slice($errorMessages, 0, 10));
            if (count($errorMessages) > 10) {
                $errorMessage .= "\n... e mais " . (count($errorMessages) - 10) . " erros.";
            }
            
            \Log::error('Erro de validação Excel: ', $errorMessages);
            
            return redirect()->route('pedidos.import.form')
                ->with('error', $errorMessage);

        } catch (\Maatwebsite\Excel\Exceptions\NoTypeDetectedException $e) {
            // Erro de tipo de arquivo não detectado
            $errorMessage = "❌ ERRO DE FORMATO DE ARQUIVO:\nNão foi possível detectar o tipo do arquivo. Certifique-se de que é um arquivo CSV, XLSX ou TXT válido.";
            
            \Log::error('Erro de tipo de arquivo: ' . $e->getMessage());
            
            return redirect()->route('pedidos.import.form')
                ->with('error', $errorMessage);

        } catch (\PhpOffice\PhpSpreadsheet\Exception $e) {
            // Erro do PhpSpreadsheet (arquivo corrompido, etc.)
            $errorMessage = "❌ ERRO NO ARQUIVO:\nO arquivo parece estar corrompido ou em um formato inválido. Tente salvá-lo novamente como CSV.";
            
            \Log::error('Erro PhpSpreadsheet: ' . $e->getMessage());
            
            return redirect()->route('pedidos.import.form')
                ->with('error', $errorMessage);

        } catch (\Exception $e) {
            // Captura erros personalizados da classe PedidosImport (como validação de colunas)
            $errorMessage = $e->getMessage();
            
            // Se a mensagem já contém emojis e formatação, mantém como está
            if (strpos($errorMessage, '❌') !== false) {
                \Log::error('Erro customizado: ' . $errorMessage);
                
                return redirect()->route('pedidos.import.form')
                    ->with('error', $errorMessage);
            }
            
            // Caso contrário, formata a mensagem
            $formattedError = "❌ ERRO DURANTE A IMPORTAÇÃO:\n" . $errorMessage;
            
            \Log::error('Erro genérico na importação: ' . $errorMessage);
            
            return redirect()->route('pedidos.import.form')
                ->with('error', $formattedError);

        } catch (\Throwable $th) {
            // Erro inesperado/crítico
            $errorMessage = "❌ ERRO CRÍTICO:\nOcorreu um erro inesperado durante a importação. Tente novamente ou contate o suporte.\n\nDetalhes técnicos: " . $th->getMessage();
            
            \Log::error('Erro crítico na importação: ' . $th->getMessage() . "\nStack: " . $th->getTraceAsString());
            
            return redirect()->route('pedidos.import.form')
                ->with('error', $errorMessage);
        }
    }

    public function truncate()
    {
        try {
            $count = Pedido::count();
            
            if ($count == 0) {
                return redirect()->route('pedidos.import.form')
                    ->with('warning', '⚠️ Não há pedidos para apagar.');
            }
            
            \DB::table('pedidos')->truncate();
            
            \Log::info("Todos os pedidos foram apagados. Total: {$count} registros.");
            
            return redirect()->route('pedidos.import.form')
                ->with('success', "✅ Todos os pedidos foram apagados com sucesso! ({$count} registros removidos)");
                
        } catch (\Exception $e) {
            \Log::error('Erro ao apagar pedidos: ' . $e->getMessage());
            
            return redirect()->route('pedidos.import.form')
                ->with('error', '❌ Erro ao apagar os pedidos. Tente novamente.');
        }
    }
}