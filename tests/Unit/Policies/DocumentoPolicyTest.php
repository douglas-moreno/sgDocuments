<?php

declare(strict_types=1);

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\User;
use App\Models\Vendedora;
use App\Policies\DocumentoPolicy;

uses(Tests\TestCase::class);
uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->policy = new DocumentoPolicy();

    // Criar admin (sem vendedora)
    $this->admin = User::factory()->create();

    // Criar vendedora e associar usuário
    $this->vendedora = Vendedora::factory()->create();
    $this->vendedorUser = User::factory()->create();
    $this->vendedora->user()->associate($this->vendedorUser)->save();

    // Criar cliente da vendedora e documento
    $this->clienteDaVendedora = Cliente::factory()->for($this->vendedora)->create();
    $this->documentoDaVendedora = Documento::factory()->for($this->clienteDaVendedora)->create();

    // Criar outra vendedora, cliente e documento
    $this->outraVendedora = Vendedora::factory()->create();
    $this->clienteOutraVendedora = Cliente::factory()->for($this->outraVendedora)->create();
    $this->documentoOutraVendedora = Documento::factory()->for($this->clienteOutraVendedora)->create();
});

test('admin pode visualizar qualquer documento', function () {
    expect($this->policy->view($this->admin, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->view($this->admin, $this->documentoOutraVendedora))->toBeTrue();
});

test('vendedor pode visualizar apenas documentos dos seus clientes', function () {
    expect($this->policy->view($this->vendedorUser, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->view($this->vendedorUser, $this->documentoOutraVendedora))->toBeFalse();
});

test('admin pode atualizar qualquer documento', function () {
    expect($this->policy->update($this->admin, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->update($this->admin, $this->documentoOutraVendedora))->toBeTrue();
});

test('vendedor pode atualizar apenas documentos dos seus clientes', function () {
    expect($this->policy->update($this->vendedorUser, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->update($this->vendedorUser, $this->documentoOutraVendedora))->toBeFalse();
});

test('admin pode deletar qualquer documento', function () {
    expect($this->policy->delete($this->admin, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->delete($this->admin, $this->documentoOutraVendedora))->toBeTrue();
});

test('vendedor pode deletar apenas documentos dos seus clientes', function () {
    expect($this->policy->delete($this->vendedorUser, $this->documentoDaVendedora))->toBeTrue()
        ->and($this->policy->delete($this->vendedorUser, $this->documentoOutraVendedora))->toBeFalse();
});

test('qualquer usuário autenticado pode criar documento', function () {
    expect($this->policy->create($this->admin))->toBeTrue()
        ->and($this->policy->create($this->vendedorUser))->toBeTrue();
});

test('qualquer usuário autenticado pode visualizar lista de documentos', function () {
    expect($this->policy->viewAny($this->admin))->toBeTrue()
        ->and($this->policy->viewAny($this->vendedorUser))->toBeTrue();
});
