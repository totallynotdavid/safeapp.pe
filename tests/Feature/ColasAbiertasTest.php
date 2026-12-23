<?php

namespace Tests\Feature;

use App\Models\AsignacionTienda;
use App\Models\Menu;
use App\Models\NcFija;
use App\Models\NcMovil;
use App\Models\Quiebre;
use App\Models\Tienda;
use App\Models\Usuario;
use App\Support\ListaPorEstado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Work that is still open stays on its queue across years, and long lists are
 * paged.
 */
class ColasAbiertasTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_undecided_movil_case_from_last_year_still_awaits_validation(): void
    {
        NcMovil::factory()->registrada()->deRuc('20111111111')->createOne(['fecha_ingreso' => now()->subYear()]);

        $this
            ->actingAs($this->usuario('notacargo.movil.validar'))
            ->get(route('notas-cargo.movil.validacion.index'))
            ->assertSee('20111111111');
    }

    public function test_an_undecided_fija_case_from_last_year_still_awaits_validation(): void
    {
        NcFija::factory()->registrada()->deRuc('20111111111')->createOne(['fecha_ingreso' => now()->subYear()]);

        $this
            ->actingAs($this->usuario('notacargo.fija.validar'))
            ->get(route('notas-cargo.fija.validacion.index'))
            ->assertSee('20111111111');
    }

    public function test_an_open_averia_from_last_year_stays_and_a_closed_one_does_not(): void
    {
        $tienda = Tienda::factory()->createOne();
        $validador = $this->usuario('quiebre.validar');
        AsignacionTienda::factory()->create([
            'id_usuario' => $validador->id_usuario,
            'id_tienda' => $tienda->id_tienda,
            'estado' => 0,
        ]);
        $anterior = ['zonal_telefonica' => $tienda->id_tienda, 'fecha_registro' => now()->subYear()];
        Quiebre::factory()->deRuc('20111111111')->estado('PENDIENTE')->create($anterior);
        Quiebre::factory()->deRuc('20222222222')->estado('DEVUELTO')->create($anterior);
        Quiebre::factory()->deRuc('20999999999')->estado('ATENDIDO')->create($anterior);

        $this
            ->actingAs($validador)
            ->get(route('quiebres.validacion.index'))
            ->assertSee('20111111111')
            ->assertSee('20222222222')
            ->assertDontSee('20999999999');
    }

    public function test_a_long_queue_is_paged(): void
    {
        NcMovil::factory()
            ->registrada()
            ->deRuc('20111111111')
            ->createOne(['fecha_ingreso' => now()->subDays(2)]);
        NcMovil::factory()->count(50)->registrada()->deRuc('20222222222')->create(['fecha_ingreso' => now()]);
        $validador = $this->usuario('notacargo.movil.validar');

        $this
            ->actingAs($validador)
            ->get(route('notas-cargo.movil.validacion.index'))
            ->assertDontSee('20111111111');
        $this
            ->actingAs($validador)
            ->get(route('notas-cargo.movil.validacion.index', ['page' => 2]))
            ->assertSee('20111111111');
    }

    public function test_a_grouped_list_counts_every_case_and_not_just_the_page(): void
    {
        NcMovil::factory()->count(51)->create(['estado' => 'ACTIVADO', 'fecha_actualizacion' => now()]);

        $this
            ->actingAs($this->usuario('liquidacion.gestionar'))
            ->get(route('liquidaciones.index'))
            ->assertViewHas(
                'lista',
                static fn (ListaPorEstado $lista): bool => (
                    count($lista->pagina->items()) === 50
                    && $lista->totales['ACTIVADO'] === 51
                ),
            );
    }

    private function usuario(string $permiso): Usuario
    {
        $usuario = Usuario::factory()->createOne();
        $usuario->menus()->attach(Menu::factory()->create(['permiso' => $permiso]));

        return $usuario;
    }
}
