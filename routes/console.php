<?php

declare(strict_types=1);

use App\Jobs\AtualizarStatusDocumentosJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Agendamento diário para atualizar status de documentos
Schedule::job(new AtualizarStatusDocumentosJob)->dailyAt('02:00');

// Comando para forçar atualização imediata
Artisan::command('documentos:atualizar-status', function () {
    $this->info('Atualizando status de documentos...');

    dispatch(new AtualizarStatusDocumentosJob);

    $this->info('Job de atualização de status despachado!');
})->purpose('Forçar atualização de status de documentos');
