<?php

declare(strict_types=1);

namespace App\Filament\Resources\Clientes\Pages;

use App\Filament\Resources\Clientes\ClienteResource;
use App\Services\ExcelImportService;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class ListClientes extends ListRecords
{
    protected static string $resource = ClienteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importar')
                ->label('Importar Clientes')
                ->icon('heroicon-o-document-arrow-up')
                ->color('success')
                ->modalHeading('Importar Clientes do Excel')
                ->modalDescription('Faça upload de um arquivo Excel/CSV com os dados dos clientes.')
                ->form([
                    Placeholder::make('info')
                        ->content('Faça upload de um arquivo Excel ou CSV com os dados dos clientes. O arquivo deve conter as seguintes colunas:')
                        ->columnSpanFull(),
                    Placeholder::make('colunas')
                        ->content(
                            "**Colunas obrigatórias:**\n".
                            "- A1_COD (código externo)\n".
                            "- A1_NOME (nome completo)\n".
                            "- A3_COD (código vendedor)\n".
                            "- A3_NOME (nome vendedor)\n\n".
                            "**Colunas opcionais:**\n".
                            "- A1_CGC (CNPJ)\n".
                            "- A1_XCATCLI (categoria)\n".
                            "- A1_X_SEGM (segmento)\n".
                            "- A1_NREDUZ (nome reduzido)\n".
                            "- A1_OBSERV (observações)\n".
                            "- A1_END (endereço)\n".
                            "- A1_BAIRRO (bairro)\n".
                            "- A1_MUN (cidade)\n".
                            "- A1_EST (estado)\n".
                            "- A1_CEP (CEP)\n".
                            "- A1_DDD (DDD telefone)\n".
                            "- A1_TEL (telefone)\n".
                            "- A1_EMAIL (email)\n".
                            "- PRIMEIRA_COMPRA (data)\n".
                            "- ULTIMA_COMPRA (data)\n".
                            '- Status (Ativo/Inativo)'
                        )
                        ->columnSpanFull(),
                    FileUpload::make('arquivo')
                        ->label('Arquivo Excel/CSV')
                        ->required()
                        ->acceptedFileTypes([
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'text/csv',
                            'application/csv',
                        ])
                        ->maxSize(10240) // 10MB
                        ->directory('importacoes')
                        ->preserveFilenames()
                        ->getUploadedFileNameForStorageUsing(
                            fn (TemporaryUploadedFile $file): string => 'import_clientes_'.now()->format('Ymd_His').'.'.$file->getClientOriginalExtension()
                        )
                        ->helperText('Formatos suportados: .xlsx, .xls, .csv. Tamanho máximo: 10MB.'),
                    Toggle::make('dry_run')
                        ->label('Modo de teste (Dry Run)')
                        ->helperText('Execute sem salvar no banco de dados')
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    try {
                        $arquivoPath = $data['arquivo'];
                        $dryRun = $data['dry_run'] ?? false;

                        if (! file_exists($arquivoPath)) {
                            throw new Exception('Arquivo não encontrado após upload.');
                        }

                        /** @var ExcelImportService $importService */
                        $importService = app(ExcelImportService::class);
                        $stats = $importService->importarClientes($arquivoPath, $dryRun);

                        // Construir mensagem de sucesso
                        $mensagem = 'Importação concluída! ';
                        $mensagem .= "Linhas processadas: {$stats['total_linhas']}. ";

                        if ($stats['clientes_criados'] > 0) {
                            $mensagem .= "Clientes criados: {$stats['clientes_criados']}. ";
                        }
                        if ($stats['clientes_atualizados'] > 0) {
                            $mensagem .= "Clientes atualizados: {$stats['clientes_atualizados']}. ";
                        }
                        if ($stats['vendedoras_criadas'] > 0) {
                            $mensagem .= "Vendedoras criadas: {$stats['vendedoras_criadas']}. ";
                        }
                        if ($stats['vendedoras_atualizadas'] > 0) {
                            $mensagem .= "Vendedoras atualizadas: {$stats['vendedoras_atualizadas']}. ";
                        }
                        if ($stats['erros'] > 0) {
                            $mensagem .= "Erros: {$stats['erros']}. ";
                        }

                        if ($dryRun) {
                            $mensagem .= ' (MODO DE TESTE - Nenhum dado foi salvo)';
                        }

                        Notification::make()
                            ->title($dryRun ? '✅ Teste de Importação Concluído' : '✅ Importação Concluída com Sucesso')
                            ->body($mensagem)
                            ->success()
                            ->send();

                        // Limpar arquivo temporário após processamento
                        if (file_exists($arquivoPath)) {
                            unlink($arquivoPath);
                        }

                    } catch (Exception $e) {
                        Log::error('Erro na importação via Filament: '.$e->getMessage(), [
                            'exception' => $e,
                        ]);

                        // Limpar arquivo temporário em caso de erro
                        if (isset($arquivoPath) && file_exists($arquivoPath)) {
                            unlink($arquivoPath);
                        }

                        Notification::make()
                            ->title('❌ Erro na Importação')
                            ->body('Ocorreu um erro durante a importação: '.$e->getMessage())
                            ->danger()
                            ->send();
                    }
                })
                ->modalSubmitActionLabel('Importar')
                ->modalCancelActionLabel('Cancelar')
                ->closeModalByClickingAway(false),
        ];
    }
}
