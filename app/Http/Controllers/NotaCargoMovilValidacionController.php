<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotaCargoMovil\UpdateValidacionMovilRequest;
use App\Models\NcMovil;
use App\Models\Usuario;
use App\Support\Paginas;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

// Nota de cargo móvil, VALIDACIÓN: a validador passes or rejects the cases
// ejecutivos have filed, and may correct the line count and the monthly charge
// the decision turns on. Nothing else on the case is theirs to change.
class NotaCargoMovilValidacionController extends Controller
{
    public function index(): View
    {
        return view('notas-cargo.movil.validacion.index', ['cargos' => $this->pendientes()]);
    }

    public function edit(NcMovil $ncMovil): View
    {
        abort_unless($ncMovil->esEditable(), 403);

        return view('notas-cargo.movil.validacion.edit', [
            'cargo' => $ncMovil->load('cliente', 'ejecutivo', 'supervisor', 'validador', 'region', 'cartera'),
            'validaciones' => [NcMovil::VALIDACION_PROCEDE, NcMovil::VALIDACION_RECHAZADO],
        ]);
    }

    public function update(
        UpdateValidacionMovilRequest $request,
        NcMovil $ncMovil,
        #[CurrentUser]
        Usuario $agente,
    ): RedirectResponse {
        // A case already ruled on is not re-ruled, so a second validador cannot
        // silently replace the first one's decision.
        abort_unless($ncMovil->transicionar(
            static fn (NcMovil $cargo): bool => $cargo->esEditable(),
            static function (NcMovil $cargo) use ($request, $agente): void {
                $cargo->fill([
                    'q_lineas' => $request->integer('q_lineas'),
                    'cargo_fijo' => $request->string('cargo_fijo')->toString(),
                ]);
                $cargo->validacion = $request->string('validacion')->toString();
                $cargo->comentario_validador = $request->string('comentario_validador')->toString();
                $cargo->id_validador = $agente->id_usuario;
                $cargo->fecha_validacion = now()->toDateString();
            },
        ), 403);

        return redirect()
            ->route('notas-cargo.movil.validacion.index')
            ->with('status', 'Validación registrada.');
    }

    /**
     * Every case still awaiting a decision, however old. There is no estado
     * filter: an undecided case has not reached the back office, so its estado
     * is still the PENDIENTE it was registered with.
     *
     * @return LengthAwarePaginator<int, NcMovil>
     */
    private function pendientes(): LengthAwarePaginator
    {
        return NcMovil::query()
            ->with('cliente', 'ejecutivo')
            ->where('validacion', NcMovil::VALIDACION_PENDIENTE)
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id_cargo')
            ->paginate(Paginas::POR_PAGINA);
    }
}
