<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Zugriff auf tl_retro_aufgabe (rg-40).
 *
 * Die Stichtagsfenster liegen hier und nicht im Element, damit Backend, Konsole
 * und der Aufgabenblock (rg-41) dieselben Grenzen benutzen.
 */
class AufgabenRepository
{
    public const OFFEN = ['offen', 'in_arbeit', 'wartet'];
    public const ABGESCHLOSSEN = ['erledigt', 'verworfen'];

    public function __construct(private readonly Connection $connection)
    {
    }

    /** Verglichen wird auf Tagesgrenzen, damit die Uhrzeit eines Beitrags keine Rolle spielt. */
    public function tagesEnde(int $zeit): int
    {
        return (int) strtotime('tomorrow -1 second', $zeit);
    }

    public function heute(): int
    {
        return (int) strtotime('today');
    }

    /**
     * Erspart einen eigenen „Abhaken“-Knopf: Erfassungsdatum setzen, Abschlussdatum
     * setzen oder wieder leeren. Läuft als config.onsubmit, also nachdem die Zeile
     * geschrieben wurde – die Werte kommen deshalb aus der Datenbank und nicht aus
     * getActiveRecord(). So greift das auch in der Mehrfachbearbeitung.
     */
    public function datenNachtragen(int $id): void
    {
        $zeile = $this->einzeln($id);

        if (false === $zeile) {
            return;
        }

        $neu = [];
        $heute = $this->heute();

        if (null === $zeile['erfasst_am']) {
            $neu['erfasst_am'] = $heute;
        }

        $abgeschlossen = \in_array($zeile['status'], self::ABGESCHLOSSEN, true);

        if ($abgeschlossen && null === $zeile['erledigt_am']) {
            $neu['erledigt_am'] = $heute;
        } elseif (!$abgeschlossen && null !== $zeile['erledigt_am']) {
            $neu['erledigt_am'] = null;
        }

        if ([] !== $neu) {
            $this->connection->update('tl_retro_aufgabe', $neu, ['id' => $id]);
        }
    }

    /**
     * Was am Stichtag offen war: damals erfasst und damals noch nicht abgeschlossen.
     *
     * Der damalige Status (offen, in Arbeit, wartet) ist aus den Daten nicht
     * rekonstruierbar und wird deshalb nicht erfunden – wer erst später erledigt
     * wurde, steht hier neutral als offen.
     *
     * @param list<string> $bereiche leer = alle
     *
     * @return list<array<string, mixed>>
     */
    public function offeneAmStichtag(int $stichtag, array $bereiche = []): array
    {
        $ende = $this->tagesEnde($stichtag);

        return $this->abfragen(
            'erfasst_am IS NOT NULL AND erfasst_am <= :ende AND (erledigt_am IS NULL OR erledigt_am > :ende)',
            ['ende' => $ende],
            $bereiche,
            'prioritaet ASC, erfasst_am ASC',
        );
    }

    /**
     * Was im Fenster abgeschlossen wurde. $von ist der vorige Stichtag; null heißt
     * „nach hinten offen“ (erster Beitrag mit Aufgabenblock).
     *
     * @param list<string> $bereiche leer = alle
     *
     * @return list<array<string, mixed>>
     */
    public function abgeschlossenImFenster(?int $von, int $bis, string $status, array $bereiche = []): array
    {
        $bedingung = 'status = :status AND erledigt_am IS NOT NULL AND erledigt_am <= :bis';
        $werte = ['status' => $status, 'bis' => $this->tagesEnde($bis)];

        if (null !== $von) {
            $bedingung .= ' AND erledigt_am > :von';
            $werte['von'] = $this->tagesEnde($von);
        }

        return $this->abfragen($bedingung, $werte, $bereiche, 'erledigt_am ASC, prioritaet ASC');
    }

    /**
     * Alle Aufgaben in der Reihenfolge der Backend-Liste – für Export und Markdown.
     *
     * @return list<array<string, mixed>>
     */
    public function alle(): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_retro_aufgabe ORDER BY bereich ASC, prioritaet ASC, titel ASC',
        );
    }

    /** @return array<string, mixed>|false */
    public function einzeln(int $id): array|false
    {
        return $this->connection->fetchAssociative('SELECT * FROM tl_retro_aufgabe WHERE id = ?', [$id]);
    }

    /**
     * Vergebene Bereiche für die Auswahl im Aufgabenblock.
     *
     * @return list<string>
     */
    public function bereiche(): array
    {
        return array_map('strval', $this->connection->fetchFirstColumn(
            "SELECT DISTINCT bereich FROM tl_retro_aufgabe WHERE bereich != '' ORDER BY bereich ASC",
        ));
    }

    /**
     * @param array<string, mixed> $werte
     * @param list<string>         $bereiche
     *
     * @return list<array<string, mixed>>
     */
    private function abfragen(string $bedingung, array $werte, array $bereiche, string $reihenfolge): array
    {
        $typen = [];

        if ([] !== $bereiche) {
            $bedingung .= ' AND bereich IN (:bereiche)';
            $werte['bereiche'] = array_values($bereiche);
            $typen['bereiche'] = ArrayParameterType::STRING;
        }

        return $this->connection->fetchAllAssociative(
            \sprintf('SELECT * FROM tl_retro_aufgabe WHERE %s ORDER BY %s', $bedingung, $reihenfolge),
            $werte,
            $typen,
        );
    }
}
