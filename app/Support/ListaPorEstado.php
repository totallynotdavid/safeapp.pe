<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One page of a list shown in groups by estado. Rows are ordered by the group
 * first, so a group only splits where a page ends, and each group's total
 * counts the whole list.
 */
final class ListaPorEstado
{
    /**
     * @param  LengthAwarePaginator<int, covariant Model>  $pagina
     * @param  array<string, int>  $totales
     */
    private function __construct(
        public readonly LengthAwarePaginator $pagina,
        public readonly array $totales,
    ) {}

    /**
     * @param  Builder<covariant Model>  $consulta
     * @param  list<string>  $estados  group order
     * @param  string  $fecha  newest first within a group
     */
    public static function de(Builder $consulta, array $estados, string $fecha): self
    {
        $totales = [];
        $filas = $consulta->clone()->toBase()->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->get();

        foreach ($filas as $fila) {
            $totales[(string) $fila->estado] = (int) $fila->total;
        }

        foreach ($estados as $estado) {
            $consulta->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', [$estado]);
        }

        $pagina = $consulta
            ->orderByDesc($fecha)
            ->orderByDesc($consulta->getModel()->getKeyName())
            ->paginate(Paginas::POR_PAGINA)
            ->withQueryString();

        return new self($pagina, $totales);
    }
}
