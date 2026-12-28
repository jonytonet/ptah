<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class ConflictCity extends Model
{
    protected $table = 'conflict_cities';

    protected $fillable = ['name'];
}

class ConflictClient extends Model
{
    protected $table = 'conflict_clients';

    protected $fillable = ['name', 'phone', 'credit', 'password', 'city_id', 'visit', 'updated_by'];

    public function city()
    {
        return $this->belongsTo(ConflictCity::class, 'city_id');
    }
}

/** Somebody else saves while the hooks of this save run. */
class ConflictLateCrud extends BaseCrud
{
    public static array $late = [];

    protected function beforeUpdate(array &$data, Model $record): void
    {
        DB::table('conflict_clients')->where('id', $record->getKey())->update(self::$late);
    }
}

/**
 * Two people editing the same record (1.72.0): before, the form sent every
 * field and the last save took the other person's changes back, in silence.
 */
class CrudConflictTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('conflict_cities', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('conflict_clients', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->decimal('credit', 10, 2)->nullable();
            $t->string('password')->nullable();
            $t->foreignId('city_id')->nullable();
            $t->date('visit')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
        });
        CrudScreen::register('clients', ConflictClient::class);
        $this->screen();
        $this->actingAs(new GenericUser(['id' => 1]));
    }

    private function screen(array $extra = []): void
    {
        CrudConfig::updateOrCreate(['model' => ConflictClient::class, 'route' => ''], ['config' => [
            'crud' => ConflictClient::class,
            'cols' => [
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsGravar' => true, 'colsRequired' => true],
                ['colsNomeFisico' => 'phone', 'colsNomeLogico' => 'Telefone', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'credit', 'colsNomeLogico' => 'Crédito', 'colsTipo' => 'text', 'colsMask' => 'money_brl', 'colsMaskTransform' => 'money_to_float', 'colsGravar' => true],
                ['colsNomeFisico' => 'password', 'colsNomeLogico' => 'Senha', 'colsTipo' => 'password', 'colsGravar' => true],
                ['colsNomeFisico' => 'city_id', 'colsNomeLogico' => 'Cidade', 'colsTipo' => 'searchdropdown', 'colsGravar' => true,
                    'colsRelacao' => 'city', 'colsRelacaoExibe' => 'name'],
                ['colsNomeFisico' => 'visit', 'colsNomeLogico' => 'Visita', 'colsTipo' => 'date', 'colsGravar' => true],
            ],
            'permissions' => [],
        ] + $extra]);
    }

    private function client(array $values = []): ConflictClient
    {
        return ConflictClient::create($values + ['name' => 'Ana', 'phone' => '111', 'credit' => 1234.5]);
    }

    private function other(ConflictClient $client, array $values): void
    {
        DB::table('conflict_clients')->where('id', $client->id)->update($values);
    }

    private function crud(string $component = BaseCrud::class)
    {
        return Livewire::test($component, ['model' => ConflictClient::class]);
    }

    // ── Livewire ────────────────────────────────────────────────────────────

    #[Test]
    public function the_other_persons_field_is_kept_and_announced(): void
    {
        $client = $this->client();
        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['phone' => '999']);

        $crud->set('formData.name', 'Ana Maria')->call('save')
            ->assertSet('showModal', false)
            ->assertDispatched('ptah-toast', title: trans('ptah::ui.crud_conflict_merged', ['fields' => 'Telefone']), color: 'info');

        $client->refresh();
        $this->assertSame(['Ana Maria', '999'], [$client->name, $client->phone]);
    }

    #[Test]
    public function the_same_field_stops_the_save_and_asks(): void
    {
        $client = $this->client();
        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['phone' => '999', 'name' => 'Bia']);

        $crud->set('formData.phone', '222')->call('save')
            ->assertSet('showModal', true)
            ->assertSet('formData.name', 'Bia')
            ->assertSee('data-ptah-form-conflicts', false)
            ->assertSee(trans('ptah::ui.crud_conflict_someone'));

        $conflicts = $crud->get('formConflicts');
        $this->assertSame(['phone'], array_keys($conflicts));
        $this->assertSame(['999', '222'], [$conflicts['phone']['theirs'], $conflicts['phone']['mine']]);
        $this->assertSame('999', $client->refresh()->phone);

        // Saving again without choosing asks again.
        $crud->call('save')->assertSet('showModal', true);

        $crud->call('resolveConflict', 'phone', 'mine')->assertSet('formErrors', [])->call('save')->assertSet('showModal', false);
        $client->refresh();
        $this->assertSame(['Bia', '222'], [$client->name, $client->phone]);
    }

    #[Test]
    public function using_the_saved_value_brings_it_to_the_form_with_its_label(): void
    {
        [$sul, $norte, $leste] = array_map(fn ($n) => ConflictCity::create(['name' => $n]), ['Sul', 'Norte', 'Leste']);
        $client = $this->client(['city_id' => $sul->id]);
        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['city_id' => $norte->id]);

        $crud->set('formData.city_id', $leste->id)->call('save');
        $conflict = $crud->get('formConflicts')['city_id'];
        $this->assertSame(['Norte', 'Leste'], [$conflict['theirs'], $conflict['mine']]);

        $crud->call('resolveConflict', 'city_id', 'theirs')
            ->assertSet('formData.city_id', $norte->id)
            ->assertSet('sdLabels.city_id', 'Norte')
            ->call('save')->assertSet('showModal', false);
        $this->assertEquals($norte->id, $client->refresh()->city_id);
    }

    #[Test]
    public function a_masked_field_that_only_came_back_formatted_is_not_a_change(): void
    {
        $client = $this->client();
        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['credit' => 2000]);

        $crud->set('formData.credit', 'R$ 1.234,50')->call('save')->assertSet('showModal', false);

        $this->assertEquals(2000, $client->refresh()->credit);
    }

    #[Test]
    public function the_same_value_from_both_is_not_a_conflict(): void
    {
        $client = $this->client();
        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['phone' => '555']);

        $crud->set('formData.phone', '555')->call('save')->assertSet('showModal', false);
    }

    #[Test]
    public function a_change_during_the_hooks_is_seen_too(): void
    {
        $client = $this->client();

        ConflictLateCrud::$late = ['phone' => '777'];
        $this->crud(ConflictLateCrud::class)->call('openEdit', $client->id)
            ->set('formData.name', 'Ana Maria')->call('save')->assertSet('showModal', false);
        $client->refresh();
        $this->assertSame(['Ana Maria', '777'], [$client->name, $client->phone]);

        ConflictLateCrud::$late = ['name' => 'Bia'];
        $this->crud(ConflictLateCrud::class)->call('openEdit', $client->id)
            ->set('formData.name', 'Carla')->call('save')->assertSet('showModal', true);
        $this->assertSame('Bia', $client->refresh()->name);
    }

    #[Test]
    public function a_deleted_record_says_so(): void
    {
        $client = $this->client();
        $crud = $this->crud()->call('openEdit', $client->id);
        $client->delete();

        $crud->set('formData.name', 'X')->call('save')
            ->assertSet('showModal', true)->assertSet('formErrors._general', trans('ptah::ui.crud_record_gone'));
    }

    #[Test]
    public function the_last_editor_is_named_and_another_window_is_recognized(): void
    {
        config(['auth.providers.users.model' => ConflictCity::class, 'ptah.permissions.user_model' => ConflictCity::class]);
        ConflictCity::create(['name' => 'Eu']);
        $bruno = ConflictCity::create(['name' => 'Bruno']);
        $client = $this->client();

        $crud = $this->crud()->call('openEdit', $client->id);
        $this->other($client, ['phone' => '9', 'updated_by' => $bruno->id]);
        $crud->set('formData.phone', '2')->call('save')->assertSee(trans('ptah::ui.crud_conflict_by', ['name' => 'Bruno']));

        $this->other($client, ['phone' => '8', 'updated_by' => 1]);
        $crud->call('save')->assertSee(trans('ptah::ui.crud_conflict_self'));
    }

    #[Test]
    public function a_password_never_has_a_fingerprint_and_the_client_cannot_write_the_base(): void
    {
        $client = $this->client(['password' => 'hash']);
        $crud = $this->crud()->call('openEdit', $client->id);

        $this->assertArrayNotHasKey('password', $crud->get('formBase'));
        $this->assertArrayHasKey('phone', $crud->get('formBase'));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $crud->set('formBase', []);
    }

    #[Test]
    public function a_screen_or_the_host_turns_it_off(): void
    {
        $client = $this->client();

        config(['ptah.crud.conflict_check' => false]);
        $crud = $this->crud()->call('openEdit', $client->id)->assertSet('formBase', []);
        $this->other($client, ['phone' => '999']);
        $crud->set('formData.phone', '222')->call('save')->assertSet('showModal', false);
        $this->assertSame('222', $client->refresh()->phone);

        $this->screen(['conflictCheck' => ['enabled' => true]]);
        $this->assertNotSame([], $this->crud()->call('openEdit', $client->id)->get('formBase'));

        config(['ptah.crud.conflict_check' => true]);
        $this->screen(['conflictCheck' => ['enabled' => false]]);
        $this->crud()->call('openEdit', $client->id)->assertSet('formBase', []);
    }

    // ── JSON API ────────────────────────────────────────────────────────────

    #[Test]
    public function the_api_answers_409_with_what_the_client_needs(): void
    {
        $client = $this->client(['visit' => '2026-12-01']);
        $url = '/ptah/api/crud/clients/'.$client->id;
        $form = $this->getJson($url)->assertOk()->json();
        $this->assertSame(['name', 'phone', 'credit', 'city_id', 'visit'], array_keys($form['base']));

        $this->other($client, ['phone' => '999', 'visit' => '2026-12-24', 'name' => 'Bia']);
        $data = ['phone' => '222', 'visit' => '2026-12-25'] + $form['data'];
        $json = $this->putJson($url, ['data' => $data, 'base' => $form['base']])->assertStatus(409)->json();

        $this->assertFalse($json['ok']);
        $this->assertArrayHasKey('_general', $json['errors']);
        $this->assertSame(['phone', 'visit'], array_column($json['conflicts'], 'field'));
        $this->assertSame(['24/12/2026', '25/12/2026', '2026-12-24'], [$json['conflicts'][1]['theirs'], $json['conflicts'][1]['mine'], $json['conflicts'][1]['value']]);
        $this->assertSame([['name', 'Bia']], array_map(fn ($m) => [$m['field'], $m['value']], $json['merged']));

        $this->assertSame('info', $json['messages'][0]['level']);
        $this->assertStringContainsString($json['merged'][0]['label'], $json['messages'][0]['text']);

        // The person chose; the client goes on from the new base.
        $base = array_column([...$json['conflicts'], ...$json['merged']], 'base', 'field') + $form['base'];
        $this->putJson($url, ['data' => ['name' => 'Bia', 'phone' => '222', 'visit' => '2026-12-24'] + $form['data'], 'base' => $base])->assertOk();
        $client->refresh();
        $this->assertSame(['Bia', '222'], [$client->name, $client->phone]);
        $this->assertStringStartsWith('2026-12-24', (string) $client->visit);
    }

    #[Test]
    public function a_client_without_a_base_is_served_as_before(): void
    {
        $client = $this->client();
        $url = '/ptah/api/crud/clients/'.$client->id;
        $form = $this->getJson($url)->json();
        $this->other($client, ['phone' => '999']);

        $this->putJson($url, ['data' => ['phone' => '222'] + $form['data']])->assertOk()
            ->assertExactJsonStructure(['ok', 'id', 'errors', 'messages', 'redirect']);
        $this->assertSame('222', $client->refresh()->phone);
    }

    #[Test]
    public function a_record_that_went_away_answers_404_with_the_reason(): void
    {
        $client = $this->client();
        $url = '/ptah/api/crud/clients/'.$client->id;
        $base = $this->getJson($url)->json('base');
        $client->delete();

        $this->putJson($url, ['data' => ['name' => 'X'], 'base' => $base])->assertNotFound()
            ->assertJsonPath('errors._general', trans('ptah::ui.crud_record_gone'));
        $this->putJson($url, ['data' => ['name' => 'X']])->assertNotFound()->assertJsonMissingPath('errors');
    }
}
