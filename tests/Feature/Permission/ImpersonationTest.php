<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Permission;

use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\Auth\ProfilePage;
use Ptah\Livewire\Permission\AuditList;
use Ptah\Livewire\Permission\UserPermissionList;
use Ptah\Models\Company;
use Ptah\Models\PageObject;
use Ptah\Models\PermissionAudit;
use Ptah\Models\PtahPage;
use Ptah\Models\Role;
use Ptah\Models\RolePermission;
use Ptah\Models\UserRole;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\Impersonation;
use Ptah\Tests\TestCase;

class EnteredUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

class OnlyStaff implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where('email', 'like', '%@example.com');
    }
}

/** Enter as another user, and go back (1.74.0). */
class ImpersonationTest extends TestCase
{
    private EnteredUser $admin;

    private EnteredUser $maria;

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('ptah.modules.auth', true);
        $app['config']->set('ptah.modules.permissions', true);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.impersonation.enabled', true);
        $app['config']->set('auth.providers.users.model', EnteredUser::class);
        $app['config']->set('ptah.permissions.user_model', EnteredUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->user('Admin');
        $this->maria = $this->user('Maria');
        $this->role($this->admin, ['name' => 'Master', 'is_master' => true]);
        $this->actingAs($this->admin);
    }

    private function user(string $name, string $domain = 'example.com'): EnteredUser
    {
        return EnteredUser::query()->forceCreate(['name' => $name, 'email' => strtolower($name).'@'.$domain, 'password' => Hash::make('secret-'.$name)]);
    }

    /** @param  array<string, mixed>  $role */
    private function role(EnteredUser $user, array $role): Role
    {
        $role = Role::query()->create($role + ['is_active' => true]);
        UserRole::query()->create(['user_id' => $user->id, 'role_id' => $role->id, 'is_active' => true]);

        return $role;
    }

    private function enter(EnteredUser $user, string $reason = 'She cannot see the orders')
    {
        return $this->postJson('/ptah-impersonation', ['user_id' => $user->id, 'reason' => $reason]);
    }

    #[Test]
    public function a_wrong_body_is_an_answer_and_not_an_error(): void
    {
        foreach (['', 'x', '1 or 1=1', '99999999999999999999', ['1']] as $id) {
            $this->postJson('/ptah-impersonation', ['user_id' => $id, 'reason' => 'x'])->assertNotFound();
        }
        $this->postJson('/ptah-impersonation', ['user_id' => $this->maria->id, 'reason' => ['x']])->assertUnprocessable()->assertJsonStructure(['errors' => ['reason']]);
        $this->assertSame($this->admin->id, Auth::id());
    }

    #[Test]
    public function the_audit_search_compares_the_user_only_with_a_number(): void
    {
        $this->enter($this->maria);
        $this->postJson('/ptah-impersonation/stop');

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $rows = Livewire::test(AuditList::class)->set('search', 'ptah.impersonate')->instance()->rows();
        $this->assertSame(['impersonate_stop', 'impersonate_start'], $rows->pluck('action')->all(), 'The newest of the same second comes first.');
        $this->assertStringNotContainsString('"user_id" =', implode("\n", array_filter($queries, fn ($sql) => str_contains($sql, 'like'))));

        $this->assertCount(2, Livewire::test(AuditList::class)->set('search', (string) $this->admin->id)->instance()->rows());
    }

    #[Test]
    public function the_session_becomes_the_other_person_and_comes_back(): void
    {
        Event::fake([Login::class]);
        session(['ptah_company_id' => 7, 'url.intended' => '/x', 'auth.password_confirmed_at' => time()]);

        $this->enter($this->maria)->assertOk()->assertJson(['ok' => true, 'redirect' => '/dashboard']);

        $this->assertSame($this->maria->id, Auth::id());
        $this->assertSame($this->maria->id, session(Auth::guard()->getName()), 'The next request reads the session.');
        $this->assertNull(session('auth.password_confirmed_at'));
        $this->assertNull(session('ptah_company_id'), 'The company of the first person came along.');
        $this->getJson('/ptah/api/me')->assertJsonPath('user.name', 'Maria')->assertJsonPath('impersonation', ['by' => 'Admin', 'url' => '/ptah-impersonation/stop']);

        $this->postJson('/ptah-impersonation/stop')->assertOk()->assertJson(['ok' => true, 'redirect' => '/ptah-users-acl']);

        $this->assertSame($this->admin->id, Auth::id());
        $this->assertSame(7, session('ptah_company_id'));
        $this->assertArrayNotHasKey('impersonation', $this->getJson('/ptah/api/me')->json());
        // It is not a sign-in of Maria.
        Event::assertNotDispatched(Login::class);
    }

    #[Test]
    public function the_person_enters_in_a_company_of_their_own(): void
    {
        Company::query()->create(['name' => 'First', 'slug' => 'first', 'is_active' => true, 'is_default' => true]);
        $hers = Company::query()->create(['name' => 'Hers', 'slug' => 'hers', 'is_active' => true]);
        $this->role($this->maria, ['name' => 'Seller']);
        UserRole::query()->where('user_id', $this->maria->id)->update(['company_id' => $hers->id]);

        $this->enter($this->maria)->assertOk();

        $this->assertSame($hers->id, session('ptah_company_id'), 'The first screen would answer 403.');
    }

    #[Test]
    public function the_audit_has_who_entered_whom_and_why(): void
    {
        config(['ptah.permissions.audit' => false]);
        $this->enter($this->maria);
        $this->postJson('/ptah-impersonation/stop');

        $rows = PermissionAudit::query()->orderBy('id')->get();
        $this->assertSame(['impersonate_start', 'impersonate_stop'], $rows->pluck('action')->all());
        $this->assertSame([$this->admin->id], $rows->pluck('user_id')->unique()->all());
        $this->assertSame('Maria (#'.$this->maria->id.'): She cannot see the orders', Impersonation::describe($rows[0]));
        $this->getJson('/ptah/api/admin/access/audit')->assertJsonPath('data.1.detail', 'Maria (#'.$this->maria->id.'): She cannot see the orders');
    }

    #[Test]
    public function signing_out_from_inside_closes_the_audit_and_both_accounts(): void
    {
        $this->maria->forceFill(['remember_token' => 'hers'])->save();
        $this->enter($this->maria);
        $this->post('/logout');

        $this->assertGuest();
        $this->assertSame('hers', $this->maria->fresh()->remember_token, 'Maria was signed out of her own devices.');
        $this->assertNull(session(Impersonation::SESSION));
        $this->assertSame('impersonate_stop', PermissionAudit::query()->latest('id')->value('action'));
    }

    #[Test]
    public function a_master_oneself_and_somebody_out_of_the_scope_are_refused(): void
    {
        $other = $this->user('Root');
        $this->role($other, ['name' => 'Master 2', 'is_master' => true]);

        $this->enter($other)->assertStatus(422)->assertJson(['ok' => false]);
        $this->enter($this->admin)->assertStatus(422);
        $this->assertSame(2, PermissionAudit::query()->where('result', 'denied')->count());

        config(['ptah.permissions.user_query_scope' => OnlyStaff::class]);
        $this->enter($this->user('Portal', 'client.test'))->assertNotFound();
        $this->assertSame($this->admin->id, Auth::id());
    }

    #[Test]
    public function the_reason_is_required(): void
    {
        $this->enter($this->maria, '   ')->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['reason']]);
        $this->enter($this->maria, str_repeat('a', 501))->assertStatus(422);
        $this->assertSame($this->admin->id, Auth::id());
        $this->assertSame(0, PermissionAudit::query()->count());
    }

    #[Test]
    public function who_is_not_master_needs_the_object_and_nobody_enters_from_inside(): void
    {
        $support = $this->user('Support');
        $this->actingAs($support);
        $this->enter($this->maria)->assertForbidden();

        $page = PtahPage::query()->create(['slug' => 'support', 'name' => 'Support', 'is_active' => true]);
        $object = PageObject::query()->create(['page_id' => $page->id, 'section' => 'main', 'obj_key' => Impersonation::PERMISSION, 'obj_label' => 'Enter', 'obj_type' => 'button', 'is_active' => true]);
        $role = $this->role($support, ['name' => 'Support', 'is_master' => false]);
        RolePermission::query()->create(['role_id' => $role->id, 'page_object_id' => $object->id, 'can_read' => true]);
        app(PermissionService::class)->clearCache($support->id);

        $this->enter($this->maria)->assertOk();
        $this->enter($this->user('Joao'))->assertForbidden();
        // A person without the Users screen goes back to the home.
        $this->postJson('/ptah-impersonation/stop')->assertJson(['redirect' => '/dashboard']);
    }

    #[Test]
    public function the_account_data_is_locked_inside(): void
    {
        $this->enter($this->maria);

        Livewire::test(ProfilePage::class)->set('name', 'Other')->call('saveProfile')->assertSet('errorMsg', __('ptah::ui.impersonate_locked'));
        $this->putJson('/ptah/api/auth/password', ['current_password' => 'secret-Maria', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertStatus(422)->assertJson(['error' => __('ptah::ui.impersonate_locked')]);
        $this->assertSame('Maria', $this->maria->fresh()->name);
        $this->assertTrue(Hash::check('secret-Maria', $this->maria->fresh()->password));

        Route::middleware(['web', 'auth', 'ptah.own-account'])->get('/tokens', fn () => 'ok');
        $this->get('/tokens')->assertForbidden();
        $this->postJson('/ptah-impersonation/stop');
        $this->get('/tokens')->assertOk();
    }

    #[Test]
    public function the_users_screen_has_the_button_and_the_layout_has_the_bar(): void
    {
        Livewire::test(UserPermissionList::class)
            ->assertSeeHtml('enterAs('.$this->maria->id.')')
            ->assertDontSeeHtml('enterAs('.$this->admin->id.')')
            ->call('enterAs', $this->maria->id)
            ->assertSet('showEnterForm', true)
            ->assertSeeHtml('action="/ptah-impersonation"');
        $users = collect($this->getJson('/ptah/api/admin/access/users')->assertJsonPath('impersonate_url', '/ptah-impersonation')->json('data'))->pluck('impersonate', 'name');
        $this->assertSame(['Admin' => false, 'Maria' => true], $users->all());

        $this->post('/ptah-impersonation', ['user_id' => $this->maria->id, 'reason' => 'x'])->assertRedirect('/dashboard');
        $this->get('/profile')->assertSee(__('ptah::ui.impersonate_bar', ['by' => 'Admin', 'name' => 'Maria']))->assertSee('/ptah-impersonation/stop');
    }

    #[Test]
    public function when_the_first_account_is_gone_nobody_stays_signed_in(): void
    {
        $this->enter($this->maria);
        $this->admin->delete();

        $this->postJson('/ptah-impersonation/stop')->assertJson(['redirect' => '/login']);
        $this->assertGuest();
    }

    #[Test]
    public function without_the_configuration_nothing_shows(): void
    {
        config(['ptah.impersonation.enabled' => false]);

        $this->enter($this->maria)->assertNotFound();
        $body = $this->getJson('/ptah/api/admin/access/users')->json();
        $this->assertArrayNotHasKey('impersonate_url', $body);
        $this->assertArrayNotHasKey('impersonate', $body['data'][0]);
        Livewire::test(UserPermissionList::class)->assertDontSeeHtml('enterAs(');
    }
}
