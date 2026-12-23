<?php

namespace App\Http\Controllers;

use App\Http\Requests\Liquidacion\UpdateLiquidacionRequest;
use App\Models\NcMovil;
use App\Support\ListaPorEstado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LiquidacionController extends Controller
{
    public function index(Request $request): View
    {
        $ano = $request->integer('ano', now()->year);
        $estado = $request->string('estado')->toString();
        $estado = in_array($estado, NcMovil::ESTADOS_LIQUIDABLES, true) ? $estado : null;

        return view('liquidaciones.index', [
            'lista' => ListaPorEstado::de(
                $this->porLiquidar($ano, $estado),
                NcMovil::ESTADOS_LIQUIDABLES,
                'fecha_actualizacion',
            ),
            'estados' => NcMovil::ESTADOS_LIQUIDABLES,
            'estado' => $estado,
            'ano' => $ano,
            'anos' => range(now()->year, now()->year - 5),
        ]);
    }

    public function edit(NcMovil $ncMovil): View
    {
        abort_unless($ncMovil->esLiquidable(), 403);

        return view('liquidaciones.edit', [
            'cargo' => $ncMovil->load(
                'cliente',
                'ejecutivo',
                'supervisor',
                'validador',
                'region',
                'cartera',
            ),
            'observaciones' => NcMovil::OBSERVACIONES,
        ]);
    }

    public function update(
        UpdateLiquidacionRequest $request,
        NcMovil $ncMovil,
    ): RedirectResponse {
        abort_unless($ncMovil->transicionar(
            static fn (NcMovil $cargo): bool => $cargo->esLiquidable(),
            static fn (NcMovil $cargo) => $cargo->fill($request->atributos()),
        ), 403);

        return redirect()
            ->route('liquidaciones.index')
            ->with('status', 'Liquidación registrada.');
    }

    /**
     * The window is fecha_actualizacion, the date the list shows. Passing
     * validation is not enough: a PROCEDE case can later become CAIDA, so its
     * estado must still be settleable.
     *
     * @return Builder<NcMovil>
     */
    private function porLiquidar(int $ano, ?string $estado): Builder
    {
        return NcMovil::query()
            ->with('cliente', 'ejecutivo')
            ->where('validacion', NcMovil::VALIDACION_PROCEDE)
            ->whereIn('estado', NcMovil::ESTADOS_LIQUIDABLES)
            ->whereYear('fecha_actualizacion', $ano)
            ->when(
                $estado !== null,
                static fn ($query) => $query->where('estado', $estado),
            );
    }
}
