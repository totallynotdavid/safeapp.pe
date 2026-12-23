<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\NcFija;
use App\Models\NcMovil;
use App\Models\Quiebre;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Another user moves the case after a request has read it and before it writes.
 * The write must be refused and the other user's change kept.
 */
class CasoSimultaneoTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_movil_ruling_does_not_replace_one_made_meanwhile(): void
    {
        $cargo = NcMovil::factory()->registrada()->create();
        $this->cambiaTrasLeerse($cargo, ['validacion' => 'PROCEDE', 'comentario_validador' => 'PRIMERA']);

        $this->como('notacargo.movil.validar')->put(route('notas-cargo.movil.validacion.update', $cargo), [
            'validacion' => 'RECHAZADO',
            'comentario_validador' => 'SEGUNDA',
            'q_lineas' => 1,
            'cargo_fijo' => '1.00',
        ])->assertForbidden();

        $this->assertSame('PRIMERA', $cargo->fresh()?->comentario_validador);
    }

    public function test_a_fija_ruling_does_not_replace_one_made_meanwhile(): void
    {
        $cargo = NcFija::factory()->registrada()->create();
        $this->cambiaTrasLeerse($cargo, ['validacion' => 'PROCEDE', 'comentario_validador' => 'PRIMERA']);

        $this->como('notacargo.fija.validar')->put(route('notas-cargo.fija.validacion.update', $cargo), [
            'validacion' => 'RECHAZADO',
            'comentario_validador' => 'SEGUNDA',
        ])->assertForbidden();

        $this->assertSame('PRIMERA', $cargo->fresh()?->comentario_validador);
    }

    public function test_a_movil_case_ruled_on_meanwhile_is_not_amended(): void
    {
        $ejecutivo = $this->usuario('notacargo.movil.registrar');
        $cargo = NcMovil::factory()->registrada()->create(['id_usuario' => $ejecutivo->id_usuario, 'q_lineas' => 3]);
        $this->cambiaTrasLeerse($cargo, ['validacion' => 'PROCEDE']);

        $this->actingAs($ejecutivo)->put(route('notas-cargo.movil.update', $cargo), [
            'q_lineas' => 99,
            'cargo_fijo' => '1.00',
            'telefono1' => '911111111',
            'nivel_negociacion' => '25',
            'fecha_estimada' => now()->toDateString(),
            'etapa' => 'F1-PERDIDA',
        ])->assertForbidden();

        $this->assertSame(3, $cargo->fresh()?->q_lineas);
    }

    public function test_a_fija_case_ruled_on_meanwhile_is_not_amended(): void
    {
        $ejecutivo = $this->usuario('notacargo.fija.registrar');
        $cargo = NcFija::factory()->registrada()->create(['id_usuario' => $ejecutivo->id_usuario]);
        $this->cambiaTrasLeerse($cargo, ['validacion' => 'PROCEDE']);

        $this->actingAs($ejecutivo)->put(route('notas-cargo.fija.update', $cargo), [
            'contacto' => 'CAMBIADO',
            'telefono1' => '911111111',
            'direccion' => 'JR. LIMA 500',
            'tecnologia' => 'HFC',
        ])->assertForbidden();

        $this->assertNotSame('CAMBIADO', $cargo->fresh()?->contacto);
    }

    public function test_a_quiebre_closed_meanwhile_is_not_amended(): void
    {
        $ejecutivo = $this->usuario('quiebre.registrar');
        $quiebre = Quiebre::factory()->estado('PENDIENTE')->create(['id_usuario' => $ejecutivo->id_usuario]);
        $this->cambiaTrasLeerse($quiebre, ['estado' => 'ATENDIDO']);

        $this->actingAs($ejecutivo)->put(route('quiebres.registro.update', $quiebre), [
            'numero_problema' => 5,
            'contacto1' => 'CAMBIADO',
            'celular1' => '900900900',
            'correo1' => 'x@example.com',
        ])->assertForbidden();

        $this->assertNotSame('CAMBIADO', $quiebre->fresh()?->contacto1);
    }

    public function test_a_case_that_left_the_settlement_queue_is_not_settled(): void
    {
        $cargo = NcMovil::factory()->createOne(['estado' => 'ACTIVADO', 'fecha_actualizacion' => now()]);
        $this->cambiaTrasLeerse($cargo, ['estado' => 'CAIDA']);

        $this->como('liquidacion.gestionar')->put(route('liquidaciones.update', $cargo), [
            'comision' => '150.00',
            'observacion' => 'DEUDA',
            'descuento' => '20',
            'fecha_liquidacion' => now()->toDateString(),
        ])->assertForbidden();

        $this->assertNotSame('DEUDA', $cargo->fresh()?->observacion);
    }

    private function usuario(string $permiso): Usuario
    {
        $usuario = Usuario::factory()->createOne();
        $usuario->menus()->attach(Menu::factory()->create(['permiso' => $permiso]));

        return $usuario;
    }

    private function como(string $permiso): static
    {
        return $this->actingAs($this->usuario($permiso));
    }

    /**
     * Writes past the model the first time the request loads it.
     *
     * @param  array<string, string>  $cambios
     */
    private function cambiaTrasLeerse(Model $caso, array $cambios): void
    {
        $pendiente = true;

        $caso::retrieved(static function (Model $leido) use (&$pendiente, $cambios): void {
            if (! $pendiente) {
                return;
            }

            $pendiente = false;
            DB::table($leido->getTable())->where($leido->getKeyName(), $leido->getKey())->update($cambios);
        });
    }
}
