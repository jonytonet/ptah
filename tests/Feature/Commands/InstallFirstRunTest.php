<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Commands;

use Illuminate\Console\OutputStyle;
use Illuminate\Console\View\Components\Factory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Commands\InstallCommand;
use Ptah\Support\MenuIconMapper;
use Ptah\Tests\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/** What a person sees in the first minutes: the password, and a menu in the language of the application. */
class InstallFirstRunTest extends TestCase
{
    private function command(): InstallCommand
    {
        $command = new class(new Filesystem) extends InstallCommand
        {
            public function seed(): ?string
            {
                $this->components = $this->laravel->make(Factory::class, ['output' => $this->output]);
                $this->generatedPassword = null;
                $this->seedDefaultAdmin();

                return $this->generatedPassword;
            }

            public function translate(string $path): void
            {
                $this->translateMenuRegistry($path);
            }
        };
        $command->setLaravel($this->app);
        $command->setInput(new ArrayInput([]));
        $command->setOutput(new OutputStyle(new ArrayInput([]), new NullOutput));
        $this->app->make(Kernel::class)->registerCommand($command);

        return $command;
    }

    #[Test]
    public function the_installer_keeps_the_password_it_generated_only_when_it_is_the_one_of_the_admin(): void
    {
        config(['ptah.permissions.user_model' => InstallTestUser::class, 'ptah.permissions.admin_password' => null]);
        $command = $this->command();

        $password = $command->seed();
        $admin = InstallTestUser::query()->where('email', 'admin@admin.com')->firstOrFail();
        $this->assertNotNull($password);
        $this->assertTrue(Hash::check($password, $admin->password));

        // Installing again: the admin keeps the password, so there is none to show.
        config(['ptah.permissions.admin_password' => null]);
        $this->assertNull($command->seed());
    }

    #[Test]
    public function the_menu_speaks_the_language_of_the_application(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'menu');
        copy(dirname(__DIR__, 3).'/stubs/seeders/MenuRegistry.stub.php', $path);

        $this->app->setLocale('en');
        $this->command()->translate($path);
        $this->assertSame('Administration', (require $path)['groups']['admin']['text']);
        $this->assertSame('Catalog', MenuIconMapper::getGroupLabel('Catalog'));
        $this->assertSame('Vaccination Type', MenuIconMapper::translateEntity('VaccinationType'));

        $this->app->setLocale('pt_BR');
        $this->command()->translate($path);
        $registry = require $path;
        $this->assertSame('Administração', $registry['groups']['admin']['text']);
        $this->assertSame(['Empresas', 'Perfis de Acesso', 'Controle de Acesso', 'Menu'], array_column($registry['groups']['admin']['links'], 'text'));
        $this->assertSame('Catálogo', MenuIconMapper::getGroupLabel('Catalog'));
        $this->assertSame('Tipos de Vacina', MenuIconMapper::translateEntity('VaccinationType'));
        unlink($path);
    }
}

class InstallTestUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}
