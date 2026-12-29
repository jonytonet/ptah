<?php

use Illuminate\Support\Facades\Route;
use Ptah\Http\Controllers\CrudPrintController;
use Ptah\Http\Controllers\ExportController;
use Ptah\Http\Controllers\GlobalSearchController;
use Ptah\Http\Controllers\PersonalMenuController;

/*
|--------------------------------------------------------------------------
| Rotas Ptah — Exportação
|--------------------------------------------------------------------------
|
| Rotas para exportação de dados do BaseCrud (Excel e PDF)
|
*/

Route::middleware(['web'])->prefix('ptah')->name('ptah.')->group(function () {

    // Download do export (lê o snapshot em cache gerado pelo BaseCrud::export/bulkExport:
    // ids já filtrados pela listagem; o model é resolvido no servidor, sem parâmetro do cliente).
    Route::get('/export/download/{token}', [ExportController::class, 'download'])
        ->name('export.download');

    // Download do arquivo gerado por um export em fila (Fase 3 — "grande volume").
    // Registro persistente (não um token efêmero) — gate de dono + allowlist/permissão
    // e status/expiração são checados no controller.
    Route::get('/export/file/{export}', [ExportController::class, 'file'])
        ->name('export.file');

    // Tela de impressão (lê o snapshot em cache gerado pelo BaseCrud::printView)
    Route::get('/print/{token}', [CrudPrintController::class, 'print'])
        ->name('print');

    // O menu pessoal (1.65.0): a ordem, os favoritos e as pastas do usuario logado.
    Route::put('/menu/personal', [PersonalMenuController::class, 'update'])
        ->middleware('auth:'.config('ptah.auth.guard', 'web'))
        ->name('menu.personal');

    // The search of the top bar (1.73.0): 404 while ptah.forge.global_search is off.
    Route::get('/search', GlobalSearchController::class)
        ->middleware('auth:'.config('ptah.auth.guard', 'web'))
        ->name('search');

});

/*
|--------------------------------------------------------------------------
| Ptah Forge — Demo de componentes
|--------------------------------------------------------------------------
| Adicione esta rota no seu routes/web.php durante o desenvolvimento:
|
|   Route::get('/ptah-forge-demo', fn() => view('ptah::forge-demo'))
|        ->name('ptah.forge.demo');
|
| Remova em produção ou proteja com middleware de auth/admin.
*/
