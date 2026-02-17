<?php

declare(strict_types=1);

use App\Models\Cliente;
use App\Models\User;
use App\Models\Vendedora;
use App\Policies\ClientePolicy;

uses(Tests\TestCase::class);
uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->policy = new ClientePolicy();

    // Criar admin (sem vendedora)
    $this->admin = User::factory()->create();

    // Criar vendedora e associar usuário
    $this->vendedora = Vendedora::factory()->create();
    $this->vendedorUser = User::factory()->create();
    $this->vendedora->user()->associate($this->vendedorUser)->save();

    // Criar cliente da vendedora
    $this->clienteDaVendedora = Cliente::factory()->for($this->vendedora)->create();

    // Criar outra vendedora e cliente
    $this->outraVendedora = Vendedora::factory()->create();
    $this->clienteOutraVendedora = Cliente::factory()->for($this->outraVendedora)->create();
});

test('admin pode visualizar qualquer cliente', function () {
    expect($this->policy->view($this->admin, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->view($this->admin, $this->clienteOutraVendedora))->toBeTrue();
});

test('vendedor pode visualizar apenas seus clientes', function () {
    expect($this->policy->view($this->vendedorUser, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->view($this->vendedorUser, $this->clienteOutraVendedora))->toBeFalse();
});

test('admin pode atualizar qualquer cliente', function () {
    expect($this->policy->update($this->admin, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->update($this->admin, $this->clienteOutraVendedora))->toBeTrue();
});

test('vendedor pode atualizar apenas seus clientes', function () {
    expect($this->policy->update($this->vendedorUser, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->update($this->vendedorUser, $this->clienteOutraVendedora))->toBeFalse();
});

test('admin pode deletar qualquer cliente', function () {
    expect($this->policy->delete($this->admin, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->delete($this->admin, $this->clienteOutraVendedora))->toBeTrue();
});

test('vendedor pode deletar apenas seus clientes', function () {
    expect($this->policy->delete($this->vendedorUser, $this->clienteDaVendedora))->toBeTrue()
        ->and($this->policy->delete($this->vendedorUser, $this->clienteOutraVendedora))->toBeFalse();
});

test('qualquer usuário autenticado pode criar cliente', function () {
    expect($this->policy->create($this->admin))->toBeTrue()
        ->and($this->policy->create($this->vendedorUser))->toBeTrue();
});

test('qualquer usuário autenticado pode visualizar lista de clientes', function () {
    expect($this->policy->viewAny($this->admin))->toBeTrue()
        ->and($this->policy->viewAny($this->vendedorUser))->toBeTrue();
});
