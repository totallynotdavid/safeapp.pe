<?php

namespace App\Support;

use Generator;
use RuntimeException;

/**
 * Three Excel quirks are handled here rather than in every caller:
 *
 * - Excel on a Spanish locale writes semicolon-separated files, English writes
 *   commas, and neither announces which. The delimiter is taken from whichever
 *   character appears more often in the header line.
 * - Excel prefixes a UTF-8 BOM, which would otherwise become part of the first
 *   header name and make that column silently unfindable.
 * - Excel's plain "CSV" format is Windows-1252, not UTF-8, so an Ñ or an accent
 *   arrives as a byte that is not valid UTF-8.
 */
final class LectorCsv
{
    private const DELIMITADORES = [';', ','];

    /**
     * @param  resource  $manejador
     * @param  list<string>  $encabezados
     */
    private function __construct(
        private $manejador,
        private readonly string $delimitador,
        public readonly array $encabezados,
    ) {}

    public static function abrir(string $ruta): self
    {
        $manejador = fopen($ruta, 'r');
        if ($manejador === false) {
            throw new RuntimeException("No se pudo abrir el archivo: {$ruta}");
        }

        $primera = fgets($manejador);
        if ($primera === false) {
            fclose($manejador);

            throw new RuntimeException('El archivo está vacío.');
        }

        // The delimiter has to be known before the header can be parsed, so the
        // first line is read raw, sniffed, and then read again as CSV.
        $delimitador = self::delimitadorDe($primera);
        rewind($manejador);
        $encabezados = fgetcsv($manejador, separator: $delimitador, escape: '');

        return new self(
            $manejador,
            $delimitador,
            self::normalizar(self::celdas($encabezados === false ? [] : $encabezados)),
        );
    }

    /**
     * Keyed by 1-based line number, so a caller can point an operator at the
     * line to fix. A row with the wrong number of fields is yielded as-is: the
     * caller decides what it means.
     *
     * @return Generator<int, array<string, string>>
     */
    public function filas(): Generator
    {
        $linea = 1;

        while (($leidos = fgetcsv($this->manejador, separator: $this->delimitador, escape: '')) !== false) {
            $linea++;

            // fgetcsv yields [null] for a blank line. Trailing blank lines are
            // normal in exported files and are not an operator's mistake.
            if ($leidos === [null] || $leidos === []) {
                continue;
            }

            yield $linea => $this->asociar(self::celdas($leidos));
        }

        fclose($this->manejador);
    }

    /**
     * @param  array<array-key, mixed>  $campos
     * @return list<?string>
     */
    private static function celdas(array $campos): array
    {
        return array_values(array_map(
            static fn (mixed $campo): ?string => is_string($campo) ? self::utf8($campo) : null,
            $campos,
        ));
    }

    private static function utf8(string $campo): string
    {
        return mb_check_encoding($campo, 'UTF-8')
            ? $campo
            : (string) mb_convert_encoding($campo, 'UTF-8', 'Windows-1252');
    }

    private static function delimitadorDe(string $encabezado): string
    {
        $elegido = self::DELIMITADORES[0];

        // The strict comparison keeps the first delimiter when counts tie.
        foreach (self::DELIMITADORES as $delimitador) {
            if (substr_count($encabezado, $delimitador) <= substr_count($encabezado, $elegido)) {
                continue;
            }

            $elegido = $delimitador;
        }

        return $elegido;
    }

    /**
     * @param  list<?string>  $encabezados
     * @return list<string>
     */
    private static function normalizar(array $encabezados): array
    {
        return array_map(
            static fn (?string $nombre): string => mb_strtolower(trim((string) $nombre, " \t\n\r\0\x0B\u{FEFF}")),
            $encabezados,
        );
    }

    /**
     * @param  list<?string>  $campos
     * @return array<string, string>
     */
    private function asociar(array $campos): array
    {
        $fila = [];

        foreach ($this->encabezados as $indice => $nombre) {
            $fila[$nombre] = trim($campos[$indice] ?? '');
        }

        return $fila;
    }
}
