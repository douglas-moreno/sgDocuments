<?php

declare(strict_types=1);

namespace App\DTOs;

final class VendedoraImportDto
{
    public function __construct(
        public readonly ?string $codigoExterno,
        public readonly string $nome,
        public readonly ?string $email,
        public readonly ?string $telefone,
        public readonly ?string $dataNascimento,
        public readonly ?string $endereco,
    ) {}

    public static function fromArray(array $data): self
    {
        // Função auxiliar para buscar chave case-insensitive
        $get = function (string $key) use ($data) {
            return $data[$key] ?? $data[mb_strtoupper($key)] ?? $data[mb_strtolower($key)] ?? null;
        };

        $str = fn ($val) => $val !== null ? (string) $val : null;

        return new self(
            codigoExterno: $str($get('A3_COD')),
            nome: $str($get('A3_NOME')) ?? '',
            email: $str($get('A3_EMAIL')), // Nota: não há email no Excel, mas podemos gerar
            telefone: $str($get('A3_TELEFONE')), // Não há telefone separado, mas podemos usar outro campo
            dataNascimento: null, // Não há data de nascimento no Excel
            endereco: null, // Não há endereço separado
        );
    }

    public static function fromClienteImportDto(ClienteImportDto $clienteDto): self
    {
        // Cria uma vendedora a partir dos dados do cliente (quando não há vendedora específica)
        return new self(
            codigoExterno: $clienteDto->codigoVendedorExterno,
            nome: $clienteDto->nomeVendedor ?? 'Não Informado',
            email: self::gerarEmail($clienteDto->nomeVendedor, $clienteDto->codigoVendedorExterno),
            telefone: null,
            dataNascimento: null,
            endereco: null,
        );
    }

    private static function gerarEmail(?string $nome, ?string $codigoExterno): string
    {
        $base = $codigoExterno ?? mb_strtolower(mb_ereg_replace('[^a-zA-Z0-9]', '', $nome ?? 'vendedor'));

        return $base.'@empresa.com';
    }
}
