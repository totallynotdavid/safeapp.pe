<?php

namespace Tests\Feature\Usuario;

use App\Models\Menu;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsuarioManagementTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): Usuario
    {
        $menu = Menu::factory()->create(['permiso' => 'usuarios.manage']);
        $manager = Usuario::factory()->createOne();
        $manager->menus()->attach($menu);

        return $manager;
    }

    public function test_requires_the_manage_permiso(): void
    {
        $sinPermiso = Usuario::factory()->create();

        $this->actingAs($sinPermiso)->get(route('usuarios.create'))->assertForbidden();
    }

    public function test_the_create_screen_exposes_available_roles(): void
    {
        $rol = Rol::factory()->create(['nombre_rol' => 'OPERADOR']);

        $this
            ->actingAs($this->manager())
            ->get(route('usuarios.create'))
            ->assertOk()
            ->assertSee('OPERADOR');
    }

    public function test_creating_a_user_copies_the_roles_acceso_template(): void
    {
        $rol = Rol::factory()->create();
        $granted = Menu::factory()->count(3)->create()->all();
        DB::table('accesoxrol')->insert(
            array_map(static fn (Menu $m): array => ['id_rol' => $rol->id_rol, 'id_menu' => $m->id_menu], $granted),
        );

        $response = $this->actingAs($this->manager())->post(route('usuarios.store'), [
            'usuario' => 'nuevo',
            'clave' => 'secreto1',
            'personal' => 'juan perez',
            'id_rol' => $rol->id_rol,
            'sexo' => 'M',
        ]);

        $creado = Usuario::query()->where('usuario', 'nuevo')->firstOrFail();
        $response->assertRedirect(route('equipo.show', $creado));
        $this->assertSame('JUAN PEREZ', $creado->personal, 'personal is stored upper-cased');
        $this->assertTrue($creado->estado);
        $this->assertTrue(password_verify('secreto1', (string) $creado->clave));
        $this->assertEqualsCanonicalizing(
            array_map(static fn (Menu $m): int => $m->id_menu, $granted),
            $creado->menus()->pluck('menu.id_menu')->all(),
        );
    }

    public function test_rejects_a_duplicate_username(): void
    {
        $rol = Rol::factory()->create();
        Usuario::factory()->create(['usuario' => 'existente']);

        $this->actingAs($this->manager())->post(route('usuarios.store'), [
            'usuario' => 'existente',
            'clave' => 'secreto1',
            'personal' => 'otro',
            'id_rol' => $rol->id_rol,
            'sexo' => 'F',
        ])->assertSessionHasErrors('usuario');
    }

    public function test_a_blank_password_on_edit_keeps_the_current_hash(): void
    {
        $target = Usuario::factory()->clave('original')->createOne();
        $hashAntes = $target->clave;

        $this->actingAs($this->manager())->put(route('usuarios.update', $target), [
            'personal' => 'nombre nuevo',
            'clave' => '',
        ])->assertRedirect(route('equipo.show', $target));

        $target->refresh();
        $this->assertSame($hashAntes, $target->clave);
        $this->assertSame('NOMBRE NUEVO', $target->personal);
    }

    public function test_a_new_password_on_edit_replaces_the_hash(): void
    {
        $target = Usuario::factory()->clave('original')->createOne();

        $this->actingAs($this->manager())->put(route('usuarios.update', $target), [
            'personal' => $target->personal,
            'clave' => 'reemplazo1',
        ]);

        $target->refresh();
        $this->assertNotNull($target->clave);
        $this->assertTrue(password_verify('reemplazo1', $target->clave));
    }

    public function test_managers_who_replace_their_own_password_stay_signed_in(): void
    {
        $manager = $this->manager();
        $manager->clave = 'original';
        $manager->save();

        $this->post('/login', ['usuario' => $manager->usuario, 'clave' => 'original'])->assertRedirect();
        Auth::forgetGuards();
        $this->put(route('usuarios.update', $manager), [
            'personal' => $manager->personal,
            'clave' => 'reemplazo1',
        ])->assertRedirect(route('equipo.show', $manager));
        Auth::forgetGuards();

        $this->get(route('usuarios.edit', $manager))->assertOk();
    }

    public function test_disabling_another_user_flips_estado(): void
    {
        $target = Usuario::factory()->create(['estado' => 1]);

        $this
            ->actingAs($this->manager())
            ->patch(route('usuarios.estado', $target))
            ->assertRedirect(route('equipo.show', $target));

        $this->assertFalse($target->fresh()->estado);
    }

    public function test_cannot_disable_your_own_account(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->patch(route('usuarios.estado', $manager))->assertForbidden();

        $this->assertTrue($manager->fresh()->estado);
    }
}
