<?php

namespace App\Services\Pispi;

use InvalidArgumentException;

// Relevé d'un participant au format CSV. Les colonnes portent les noms de
// l'API Business de la BCEAO : `end2endId`, `montant`, `statut` (les autres
// sont ignorées). Une seule ligne illisible refuse le fichier entier : un
// rapprochement partiel ferait croire que tout a été vérifié.
class PispiStatement
{
    private const COLUMNS = ['end2endid', 'montant', 'statut'];

    private const STATUSES = ['INITIE', 'ENVOYE', 'CONFIRME', 'IRREVOCABLE', 'REJETE', 'ANNULE'];

    /**
     * @return array<int, array{endToEndId: string, amountXof: int, status: string}>
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = preg_split('/\r\n|\r|\n/', $csv);
        $separator = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';

        $header = array_map(
            fn (?string $name) => strtolower(trim((string) $name)),
            str_getcsv($lines[0], $separator, '"', ''),
        );
        $positions = array_map(fn (string $column) => array_search($column, $header, true), self::COLUMNS);
        if (in_array(false, $positions, true)) {
            throw new InvalidArgumentException('Le fichier doit avoir les colonnes end2endId, montant et statut.');
        }

        $rows = [];
        foreach (array_slice($lines, 1, preserve_keys: true) as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $separator, '"', '');
            [$endToEndId, $amount, $status] = array_map(
                fn (int $position) => trim((string) ($cells[$position] ?? '')),
                $positions,
            );
            $status = strtoupper($status);
            if ($endToEndId === '' || ! preg_match('/^\d{1,12}$/', $amount) || ! in_array($status, self::STATUSES, true)) {
                throw new InvalidArgumentException(
                    'Ligne '.($index + 1).' illisible : identifiant, montant entier en francs et statut PI-SPI attendus.'
                );
            }
            $rows[] = ['endToEndId' => $endToEndId, 'amountXof' => (int) $amount, 'status' => $status];
        }
        if ($rows === []) {
            throw new InvalidArgumentException('Le fichier ne contient aucune opération.');
        }

        return $rows;
    }
}
