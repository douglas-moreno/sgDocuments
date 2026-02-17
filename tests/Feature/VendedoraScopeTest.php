<?php

declare(strict_types=1);

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\User;
use App\Models\Vendedora;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Criar admin (sem vendedora)
    $this->admin = User::factory()->create();

    // Criar vendedora1 e associar usuário1
    $this->vendedora1 = Vendedora::factory()->create();
    $this->user1 = User::factory()->create();
    $this->vendedora1->user()->associate($this->user1)->save();

    // Criar vendedora2 e associar usuário2
    $this->vendedora2 = Vendedora::factory()->create();
    $this->user2 = User::factory()->create();
    $this->vendedora2->user()->associate($this->user2)->save();

    // Criar clientes para cada vendedora
    $this->clienteV1 = Cliente::factory()->for($this->vendedora1)->create();
    $this->clienteV2 = Cliente::factory()->for($this->vendedora2)->create();

    // Criar documentos para cada cliente
    $this->docV1 = Documento::factory()->for($this->clienteV1)->create();
    $this->docV2 = Documento::factory()->for($this->clienteV2)->create();
});

test('admin vê todos os clientes', function () {
    $this->actingAs($this->admin);

    $clientes = Cliente::all();

    expect($clientes)->toHaveCount(2)
        ->and($clientes->pluck('id')->toArray())->toContain($this->clienteV1->id, $this->clienteV2->id);
});

test('vendedor vê apenas seus clientes', function () {
    $this->actingAs($this->user1);

    $clientes = Cliente::all();

    expect($clientes)->toHaveCount(1)
        ->and($clientes->first()->id)->toBe($this->clienteV1->id);

    $this->actingAs($this->user2);

    $clientes = Cliente::all();

    expect($clientes)->toHaveCount(1)
        ->and($clientes->first()->id)->toBe($this->clienteV2->id);
});

test('admin vê todos os documentos', function () {
    $this->actingAs($this->admin);

    $documentos = Documento::all();

    expect($documentos)->toHaveCount(2)
        ->and($documentos->pluck('id')->toArray())->toContain($this->docV1->id, $this->docV2->id);
});

test('vendedor vê apenas documentos dos seus clientes', function () {
    $this->actingAs($this->user1);

    $documentos = Documento::all();

    expect($documentos)->toHaveCount(1)
        ->and($documentos->first()->id)->toBe($this->docV1->id);

    $this->actingAs($this->user2);

    $documentos = Documento::all();

    expect($documentos)->toHaveCount(1)
        ->and($documentos->first()->id)->toBe($this->docV2->id);
});

test('política de cliente permite admin acessar qualquer cliente', function () {
    $this->actingAs($this->admin);

    expect($this->admin->can('view', $this->clienteV1))->toBeTrue()
        ->and($this->admin->can('update', $this->clienteV1))->toBeTrue()
        ->and($this->admin->can('delete', $this->clienteV1))->toBeTrue()
        ->and($this->admin->can('view', $this->clienteV2))->toBeTrue()
        ->and($this->admin->can('update', $this->clienteV2))->toBeTrue()
        ->and($this->admin->can('delete', $this->clienteV2))->toBeTrue();
});

test('política de cliente restringe vendedor aos seus clientes', function () {
    $this->actingAs($this->user1);

    expect($this->user1->can('view', $this->clienteV1))->toBeTrue()
        ->and($this->user1->can('update', $this->clienteV1))->toBeTrue()
        ->and($this->user1->can('delete', $this->clienteV1))->toBeTrue()
        ->and($this->user1->can('view', $this->clienteV2))->toBeFalse()
        ->and($this->user1->can('update', $this->clienteV2))->toBeFalse()
        ->and($this->user1->can('delete', $this->clienteV2))->toBeFalse();
});

test('política de documento permite admin acessar qualquer documento', function () {
    $this->actingAs($this->admin);

    expect($this->admin->can('view', $this->docV1))->toBeTrue()
        ->and($this->admin->can('update', $this->docV1))->toBeTrue()
        ->and($this->admin->can('delete', $this->docV1))->toBeTrue()
        ->and($this->admin->can('view', $this->docV2))->toBeTrue()
        ->and($this->admin->can('update', $this->docV2))->toBeTrue()
        ->and($this->admin->can('delete', $this->docV2))->toBeTrue();
});

test('política de documento restringe vendedor aos documentos dos seus clientes', function () {
    $this->actingAs($this->user1);

    expect($this->user1->can('view', $this->docV1))->toBeTrue()
        ->and($this->user1->can('update', $this->docV1))->toBeTrue()
        ->and($this->user1->can('delete', $this->docV1))->toBeTrue()
        ->and($this->user1->can('view', $this->docV2))->toBeFalse()
        ->and($this->user1->can('update', $this->docV2))->toBeFalse()
        ->and($this->user1->can('delete', $this->docV2))->toBeFalse();
});

test('criação de cliente por vendedor define automaticamente vendedora_id', function () {
    // Este teste depende do Filament, será implementado posteriormente
    // Por enquanto, testamos a lógica do formulário
    $this->markTestIncomplete('Teste de criação via Filament pendente');
});

test('filtro de clientes no formulário de documento para vendedor', function () {
    // Este teste depende do Filament, será implementado posteriormente
    $this->markTestIncomplete('Teste de filtro no formulário pendente');
});
