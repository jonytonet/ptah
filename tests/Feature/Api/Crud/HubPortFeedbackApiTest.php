<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Api\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class HubCredential extends Model
{
    protected $table = 'hub_credentials';

    public $timestamps = false;

    protected $fillable = ['name', 'kind', 'secret'];
}

/**
 * 1.69.2 — what a port of a real app to the Rust package found on the PHP side
 * of the React/Vue API: a password's hash in the listing's `value`, and a text
 * `colsSelect` that gave a select with no options.
 */
class HubPortFeedbackApiTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(new GenericUser(['id' => 9]));

        Schema::create('hub_credentials', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kind')->default('api');
            $table->string('secret')->nullable();
        });

        CrudScreen::register('hub-credentials', HubCredential::class);
        CrudConfig::updateOrCreate(['model' => HubCredential::class, 'route' => ''], ['config' => [
            'crud' => HubCredential::class,
            'displayName' => 'Credenciais',
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'kind', 'colsNomeLogico' => 'Tipo', 'colsTipo' => 'select', 'colsSelect' => 'api:Chave de API,oauth:OAuth', 'colsGravar' => true],
                ['colsNomeFisico' => 'secret', 'colsNomeLogico' => 'Segredo', 'colsTipo' => 'password', 'colsGravar' => true],
            ],
            'permissions' => [],
        ]]);

        HubCredential::create(['name' => 'OpenAI', 'kind' => 'api', 'secret' => 'cifrado-xyz']);
    }

    #[Test]
    public function a_password_column_never_sends_its_stored_value_in_the_listing(): void
    {
        $cell = $this->getJson('/ptah/api/crud/hub-credentials')->assertOk()->json('data.0.cells.secret');

        $this->assertNotNull($cell, 'the column is listed');
        $this->assertNull($cell['value']);
        $this->assertStringNotContainsString('cifrado-xyz', (string) $cell['html']);
    }

    #[Test]
    public function a_text_col_select_gives_the_form_field_its_options(): void
    {
        $fields = collect($this->getJson('/ptah/api/crud/hub-credentials/schema')->assertOk()->json('form'))->keyBy('field');

        $this->assertSame(
            [['label' => 'Chave de API', 'value' => 'api'], ['label' => 'OAuth', 'value' => 'oauth']],
            $fields['kind']['options'],
        );
    }
}
