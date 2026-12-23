<?php

namespace App\Cutover;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class TrasladoDeCuentas implements Traslado
{
    // Roles of modules the rewrite retired. BACK OFFICE AVANZADO (10) has no users
    // and no grants.
    private const ROLES_RETIRADOS = [10];

    public function ejecutar(): array
    {
        return [
            ...$this->copiarRoles(),
            ...$this->copiarUsuarios(),
        ];
    }

    /** @return array<string, int> */
    private function copiarRoles(): array
    {
        $roles = new Lote('rol');
        $retirados = 0;

        foreach (DB::connection('legacy')->table('rol')->orderBy('id_rol')->get() as $fila) {
            $idRol = (int) $fila->id_rol;

            if (in_array($idRol, self::ROLES_RETIRADOS, true)) {
                $retirados++;

                continue;
            }

            $roles->agregar([
                'id_rol' => $idRol,
                'nombre_rol' => Saneamiento::texto($fila->nombre_rol, 50) ?? 'SIN ROL',
            ]);
        }

        return [
            'rol' => $roles->cerrar(),
            'roles de modulos retirados' => $retirados,
        ];
    }

    /** @return array<string, int> */
    private function copiarUsuarios(): array
    {
        $usuarios = new Lote('usuario');
        $sinFecha = 0;

        $filas = DB::connection('legacy')->table('usuario')->orderBy('id_usuario')->get();
        $renombrados = $this->nombresRepetidos($filas);

        foreach ($filas as $fila) {
            $nacimiento = Saneamiento::fecha($fila->fecha_nacimiento);
            $sinFecha += $nacimiento === null ? 1 : 0;

            $usuarios->agregar([
                'id_usuario' => (int) $fila->id_usuario,
                'usuario' => $renombrados[(int) $fila->id_usuario] ?? Saneamiento::texto($fila->usuario, 50),
                // Legacy's hashes are unsalted MD5, so none is carried over.
                'clave' => null,
                'id_rol' => (int) $fila->id_rol,
                'personal' => Saneamiento::texto($fila->personal, 50),
                'estado' => (int) $fila->estado,
                'sexo' => Saneamiento::texto($fila->sexo, 1) ?? '',
                'id_supervisor' => (int) $fila->id_supervisor,
                'fecha_nacimiento' => $nacimiento,
                'telefono' => Saneamiento::texto($fila->telefono),
                'correo' => Saneamiento::texto($fila->correo),
            ]);
        }

        return [
            'usuario' => $usuarios->cerrar(),
            'fecha_nacimiento vaciadas' => $sinFecha,
            'usuarios renombrados por repetidos' => count($renombrados),
        ];
    }

    /**
     * `usuario.usuario` is unique and legacy never enforced that. An active
     * account keeps a shared name before an inactive one, then the oldest; the
     * others get their id appended. Names are compared as the database
     * collation does, ignoring case and accents.
     *
     * @param  Collection<int, stdClass>  $filas
     * @return array<int, string> new name by id_usuario
     */
    private function nombresRepetidos(Collection $filas): array
    {
        $tomados = [];
        $nuevos = [];
        $porPreferencia = $filas->sortBy(static fn (stdClass $fila): array => [
            (int) $fila->estado === 1 ? 0 : 1,
            (int) $fila->id_usuario,
        ]);

        foreach ($porPreferencia as $fila) {
            $nombre = (string) Saneamiento::texto($fila->usuario, 50);

            if ($tomados[Str::lower(Str::ascii($nombre))] ?? false) {
                $sufijo = '-'.(int) $fila->id_usuario;
                $nombre = mb_substr($nombre, 0, 50 - strlen($sufijo)).$sufijo;
                $nuevos[(int) $fila->id_usuario] = $nombre;
            }

            $tomados[Str::lower(Str::ascii($nombre))] = true;
        }

        return $nuevos;
    }
}
