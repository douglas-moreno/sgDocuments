<?php

declare(strict_types=1);

namespace App\DTOs;

final class ClienteImportDto
{
    public function __construct(
        public readonly ?string $codigoExterno,
        public readonly string $nome,
        public readonly ?string $cnpj,
        public readonly ?string $segmento,
        public readonly ?string $categoriaCliente,
        public readonly ?string $categoriaCliente2,
        public readonly ?string $nomeReduzido,
        public readonly ?string $observacoes,
        public readonly ?string $endereco,
        public readonly ?string $bairro,
        public readonly ?string $cidade,
        public readonly ?string $estado,
        public readonly ?string $cep,
        public readonly ?string $telefone,
        public readonly ?string $email,
        public readonly ?string $primeiraCompra,
        public readonly ?string $ultimaCompra,
        public readonly ?string $status,
        public readonly ?string $codigoVendedorExterno,
        public readonly ?string $nomeVendedor,
    ) {}

    public static function fromArray(array $data): self
    {
        // Função auxiliar para buscar chave case-insensitive
        $get = function (string $key) use ($data) {
            // Tenta exato, depois maiúsculas, depois minúsculas
            return $data[$key] ?? $data[mb_strtoupper($key)] ?? $data[mb_strtolower($key)] ?? null;
        };

        // Função para converter para string (mantém null)
        $str = fn ($val) => $val !== null ? (string) $val : null;

        return new self(
            codigoExterno: $str($get('A1_COD')),
            nome: $str($get('A1_NOME')) ?? '',
            cnpj: $str($get('A1_CGC')),
            segmento: $str($get('A1_X_SEGM')),
            categoriaCliente: $str($get('A1_XCATCLI')),
            categoriaCliente2: $str($get('A1_XCATCLI2')),
            nomeReduzido: $str($get('A1_NREDUZ')),
            observacoes: $str($get('A1_OBSERV')),
            endereco: $str($get('A1_END')),
            bairro: $str($get('A1_BAIRRO')),
            cidade: $str($get('A1_MUN')),
            estado: $str($get('A1_EST')),
            cep: $str($get('A1_CEP')),
            telefone: self::formatarTelefone($str($get('A1_DDD')), $str($get('A1_TEL'))),
            email: $str($get('A1_EMAIL')),
            primeiraCompra: $str($get('PRIMEIRA_COMPRA')),
            ultimaCompra: $str($get('ULTIMA_COMPRA')),
            status: $str($get('Status')),
            codigoVendedorExterno: $str($get('A3_COD')),
            nomeVendedor: $str($get('A3_NOME')),
        );
    }

    private static function formatarTelefone(?string $ddd, ?string $telefone): ?string
    {
        $ddd = mb_trim((string) $ddd);
        $telefone = mb_trim((string) $telefone);

        if (empty($telefone)) {
            return null;
        }

        if (! empty($ddd)) {
            return "({$ddd}) {$telefone}";
        }

        return $telefone;
    }
}
