<?php

namespace App\Cockpit;

use App\Models\AccesoCliente;
use App\Models\Cliente;
use App\Models\Dato;
use App\Models\Llamada;
use App\Models\NcFija;
use App\Models\NcMovil;
use App\Models\Quiebre;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class AccesoAClientes
{
    public static function otorgar(Cliente|int $cliente, Usuario|int $usuario): void
    {
        $clienteId = $cliente instanceof Cliente
            ? $cliente->id_cliente
            : $cliente;

        $usuarioId = $usuario instanceof Usuario
            ? $usuario->id_usuario
            : $usuario;

        AccesoCliente::query()->firstOrCreate([
            'id_cliente' => $clienteId,
            'id_usuario' => $usuarioId,
        ]);
    }

    /**
     * Withdraws a user's access to the given customers, except those the user
     * has worked (a contact, a nota de cargo or a quiebre) or still holds.
     *
     * @param  list<int>  $idsCliente
     */
    public static function revocarSinTrabajo(array $idsCliente, int $idUsuario): void
    {
        $accesos = AccesoCliente::query()
            ->where('id_usuario', $idUsuario)
            ->whereIn('id_cliente', $idsCliente)
            ->whereNotIn(
                'id_cliente',
                Dato::query()
                    ->whereHas(
                        'asignacionActiva',
                        static fn (Builder $asignacion): Builder => $asignacion->where('id_usuario', $idUsuario),
                    )
                    ->select('id_cliente'),
            );

        foreach ([Llamada::class, NcMovil::class, NcFija::class, Quiebre::class] as $trabajo) {
            $accesos->whereNotIn(
                'id_cliente',
                $trabajo::query()->where('id_usuario', $idUsuario)->select('id_cliente'),
            );
        }

        $accesos->delete();
    }

    /** @throws ClienteNoDisponible */
    public static function resolverOCrear(
        Usuario $usuario,
        string $ruc,
        string $razonSocial,
    ): Cliente {
        return DB::connection()->transaction(
            static function () use ($usuario, $ruc, $razonSocial): Cliente {
                $cliente = Cliente::query()
                    ->where('ruc', $ruc)
                    ->lockForUpdate()
                    ->first();

                if ($cliente !== null) {
                    $esVisible = Cliente::visiblePara($usuario)
                        ->whereKey($cliente->id_cliente)
                        ->exists();

                    // A RUC that exists but is not visible must not grant access to
                    // another user's client.
                    if (! $esVisible) {
                        throw new ClienteNoDisponible;
                    }

                    return $cliente;
                }

                $cliente = Cliente::resolver($ruc, $razonSocial);

                self::otorgar($cliente, $usuario);

                return $cliente;
            },
        );
    }
}
