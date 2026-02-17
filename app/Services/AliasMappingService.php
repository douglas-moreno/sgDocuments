<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TipoDocumento;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class AliasMappingService
{
    /**
     * Cache de tipos de documentos com seus aliases
     */
    private ?Collection $tiposDocumentos = null;

    /**
     * Mapeia um nome de arquivo para um tipo de documento
     *
     * @param  string  $nomeArquivo  Nome do arquivo (sem caminho)
     * @return TipoDocumento|null Tipo de documento encontrado ou null
     */
    public function mapearParaTipoDocumento(string $nomeArquivo): ?TipoDocumento
    {
        $nomeNormalizado = $this->normalizarNome($nomeArquivo);

        foreach ($this->getTiposDocumentos() as $tipoDocumento) {
            if ($this->correspondeAoAlias($nomeNormalizado, $tipoDocumento)) {
                return $tipoDocumento;
            }
        }

        return null;
    }

    /**
     * Extrai o ano de referência do nome do arquivo ou caminho
     *
     * @param  string  $nomeArquivo  Nome do arquivo ou caminho completo
     * @return int|null Ano encontrado ou null
     */
    public function extrairAnoReferencia(string $nomeArquivo): ?int
    {
        // Procura por padrão de 4 dígitos (ano)
        if (preg_match('/(?:^|[^\d])(20\d{2})(?:$|[^\d])/', $nomeArquivo, $matches)) {
            $ano = (int) $matches[1];
            // Valida se é um ano plausível (ex: entre 2000 e 2100)
            if ($ano >= 2000 && $ano <= 2100) {
                return $ano;
            }
        }

        return null;
    }

    /**
     * Extrai a data de validade do nome do arquivo (se presente)
     *
     * @param  string  $nomeArquivo  Nome do arquivo
     * @return \Carbon\Carbon|null Data de validade encontrada ou null
     */
    public function extrairDataValidade(string $nomeArquivo): ?\Carbon\Carbon
    {
        // Padrões comuns de data: DD-MM-YYYY, DD/MM/YYYY, YYYY-MM-DD
        $padroes = [
            '/(\d{2})[-.\/](\d{2})[-.\/](\d{4})/', // DD-MM-YYYY
            '/(\d{4})[-.\/](\d{2})[-.\/](\d{2})/', // YYYY-MM-DD
        ];

        foreach ($padroes as $padrao) {
            if (preg_match($padrao, $nomeArquivo, $matches)) {
                try {
                    if (mb_strlen($matches[1]) === 4) {
                        // YYYY-MM-DD
                        $data = \Carbon\Carbon::createFromDate($matches[1], $matches[2], $matches[3]);
                    } else {
                        // DD-MM-YYYY
                        $data = \Carbon\Carbon::createFromDate($matches[3], $matches[2], $matches[1]);
                    }

                    // Retorna a data encontrada (pode ser passado ou futuro)
                    return $data;
                } catch (Exception $e) {
                    continue;
                }
            }
        }

        return null;
    }

    /**
     * Identifica o tipo de documento e extrai metadados do nome do arquivo
     *
     * @param  string  $nomeArquivo  Nome do arquivo
     * @return array Resultado com 'tipo_documento', 'ano_referencia', 'data_validade'
     */
    public function analisarArquivo(string $nomeArquivo): array
    {
        return [
            'tipo_documento' => $this->mapearParaTipoDocumento($nomeArquivo),
            'ano_referencia' => $this->extrairAnoReferencia($nomeArquivo),
            'data_validade' => $this->extrairDataValidade($nomeArquivo),
            'nome_original' => $nomeArquivo,
        ];
    }

    /**
     * Obtém todos os tipos de documentos ativos com seus aliases
     */
    private function getTiposDocumentos(): Collection
    {
        if ($this->tiposDocumentos === null) {
            $this->tiposDocumentos = TipoDocumento::where('ativo', true)->get();
        }

        return $this->tiposDocumentos;
    }

    /**
     * Normaliza o nome do arquivo para comparação
     */
    private function normalizarNome(string $nome): string
    {
        // Remove extensão
        $nome = pathinfo($nome, PATHINFO_FILENAME);

        // Converte para minúsculas
        $nome = Str::lower($nome);

        // Remove caracteres especiais e acentos
        $nome = Str::ascii($nome);

        // Remove espaços extras
        $nome = mb_trim($nome);

        return $nome;
    }

    /**
     * Verifica se o nome normalizado corresponde a algum alias do tipo de documento
     */
    private function correspondeAoAlias(string $nomeNormalizado, TipoDocumento $tipoDocumento): bool
    {
        // Verifica aliases configurados no tipo de documento
        $aliases = $tipoDocumento->aliases;
        if (is_array($aliases)) {
            foreach ($aliases as $alias) {
                if (Str::contains($nomeNormalizado, Str::lower($alias))) {
                    return true;
                }
            }
        }

        // Verifica aliases padrão da configuração
        $aliasesPadrao = config('documentos.aliases_padrao.'.$tipoDocumento->codigo, []);
        foreach ($aliasesPadrao as $alias) {
            if (Str::contains($nomeNormalizado, Str::lower($alias))) {
                return true;
            }
        }

        // Verifica se o código do tipo de documento está no nome
        if (Str::contains($nomeNormalizado, Str::lower($tipoDocumento->codigo))) {
            return true;
        }

        // Verifica se o nome do tipo de documento está no nome
        if (Str::contains($nomeNormalizado, Str::lower($tipoDocumento->nome))) {
            return true;
        }

        return false;
    }
}
