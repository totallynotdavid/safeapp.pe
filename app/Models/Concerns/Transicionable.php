<?php

namespace App\Models\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @mixin Model
 */
trait Transicionable
{
    /**
     * Saves a change only if the case, as stored now, still allows it. The row
     * stays locked from the check to the write, so two users acting on one case
     * cannot overwrite each other.
     *
     * The change is applied to a fresh copy of the row; this instance keeps the
     * values it was loaded with.
     *
     * @param  Closure(static): bool  $permite
     * @param  Closure(static): mixed  $cambio
     */
    public function transicionar(Closure $permite, Closure $cambio): bool
    {
        return DB::transaction(function () use ($permite, $cambio): bool {
            $actual = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if (! $permite($actual)) {
                return false;
            }

            $cambio($actual);
            $actual->save();

            return true;
        }) === true;
    }
}
