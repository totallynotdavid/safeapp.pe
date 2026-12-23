<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotaCargoFija\UpdateValidacionFijaRequest;
use App\Models\NcFija;
use App\Models\Usuario;
use App\Support\Paginas;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

// Nota de cargo fija, VALIDACIÓN: a validador passes or rejects the cases
// ejecutivos have filed. Nothing else on the case is theirs to change.
class NotaCargoFijaValidacionController extends Controller
{
    public function index(): View
    {
        return view('notas-cargo.fija.validacion.index', ['cargos' => $this->pendientes()]);
    }

    public function edit(NcFija $ncFija): View
    {
        abort_unless($ncFija->esEditable(), 403);

        return view('notas-cargo.fija.validacion.edit', [
            'cargo' => $ncFija->load('cliente', 'ejecutivo', 'supervisor', 'validador', 'region'),
            'validaciones' => [NcFija::VALIDACION_PROCEDE, NcFija::VALIDACION_RECHAZADO],
        ]);
    }

    public function update(
        UpdateValidacionFijaRequest $request,
        NcFija $ncFija,
        #[CurrentUser]
        Usuario $agente,
    ): RedirectResponse {
        // A case already ruled on is not re-ruled, so a second validador cannot
        // silently replace the first one's decision.
        abort_unless($ncFija->transicionar(
            static fn (NcFija $cargo): bool => $cargo->esEditable(),
            static function (NcFija $cargo) use ($request, $agente): void {
                $cargo->validacion = $request->string('validacion')->toString();
                $cargo->comentario_validador = $request->string('comentario_validador')->toString();
                $cargo->id_validador = $agente->id_usuario;
                $cargo->fecha_validacion = now()->toDateString();
            },
        ), 403);

        return redirect()
            ->route('notas-cargo.fija.validacion.index')
            ->with('status', 'Validación registrada.');
    }

    /**
     * Every case still awaiting a decision, however old. There is no estado
     * filter: an undecided case has not reached the back office, so its estado
     * is still the XINGRESAR it was registered with.
     *
     * @return LengthAwarePaginator<int, NcFija>
     */
    private function pendientes(): LengthAwarePaginator
    {
        return NcFija::query()
            ->with('cliente', 'ejecutivo')
            ->where('validacion', NcFija::VALIDACION_PENDIENTE)
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id_cargo')
            ->paginate(Paginas::POR_PAGINA);
    }
}
