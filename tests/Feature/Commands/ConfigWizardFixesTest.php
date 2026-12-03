<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Commands;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\CrudConfig;
use Ptah\Support\ModelKey;
use Ptah\Tests\TestCase;

class WizardFixStub extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status', 'amount'];
}

/**
 * O assistente interativo do `ptah:config`: terminar sem interacao (-n) e nao
 * apagar o que a secao de permissoes ja tinha.
 */
class ConfigWizardFixesTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return CrudConfig::where('model', ModelKey::canonical(WizardFixStub::class))->first()?->config ?? [];
    }

    #[Test]
    public function the_wizard_ends_without_interaction_instead_of_looping_on_the_column_prompt(): void
    {
        // Sem opcoes de declarativo e com --no-interaction: confirm() devolve o
        // padrao (true) e o assistente de coluna devolve null (nome vazio).
        // Antes disto o laco "Configure a column?" nunca acabava.
        // Artisan::call (saida real): o artisan() de teste simula as perguntas.
        $exit = Artisan::call('ptah:config', ['model' => WizardFixStub::class, '--no-interaction' => true]);

        $this->assertSame(0, $exit);
    }

    #[Test]
    public function the_permissions_wizard_merges_with_the_section_it_finds(): void
    {
        CrudConfig::create([
            'model' => ModelKey::canonical(WizardFixStub::class),
            'route' => '',
            'config' => [
                'cols' => [['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text']],
                'permissions' => [
                    'permissionIdentifier' => 'items.manage',
                    'showCreateButton' => false,
                    'delete' => 'items.remove',
                ],
            ],
        ]);

        $this->artisan('ptah:config', ['model' => WizardFixStub::class, '--only' => ['permissions']])
            ->expectsConfirmation('Configure permissions?', 'yes')
            ->expectsConfirmation("Set permission for 'create' action?", 'yes')
            ->expectsQuestion('Permission string', 'items.add')
            ->expectsConfirmation("Set permission for 'edit' action?", 'no')
            ->expectsConfirmation("Set permission for 'delete' action?", 'no')
            ->expectsConfirmation("Set permission for 'export' action?", 'no')
            ->expectsConfirmation("Set permission for 'restore' action?", 'no')
            ->expectsConfirmation('Add custom permission?', 'no')
            ->assertExitCode(0);

        $permissions = $this->stored()['permissions'];
        $this->assertSame('items.add', $permissions['create']);
        $this->assertSame('items.manage', $permissions['permissionIdentifier'], 'O identificador sumia.');
        $this->assertFalse($permissions['showCreateButton'], 'O botao desligado voltava a aparecer.');
        $this->assertSame('items.remove', $permissions['delete'], 'Uma acao nao respondida mantem o gate.');
    }
}
