<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

/**
 * Liest und schreibt die Aufgaben-CSV (rg-40). Reine Logik ohne Datenbank.
 *
 * Das Backend bleibt die Wahrheit; die CSV ist der Weg nach außen und zurück.
 * Markdown gibt es nur als Export (MarkdownAusgabe) – eine Zeile Prosa zurück
 * in fünf Felder zu zerlegen wäre raten, nicht lesen.
 *
 * - Kopfzeile Pflicht, Spalten in beliebiger Reihenfolge, deutsche oder englische Namen.
 * - Trennzeichen Semikolon, Komma oder Tabulator (aus der Kopfzeile erkannt).
 * - UTF-8 (mit oder ohne BOM) oder Windows-1252 (Excel).
 * - Datum als JJJJ-MM-TT, TT.MM.JJJJ oder leer.
 */
final class AufgabenCsv
{
    public const FELDER = [
        'id', 'titel', 'kommentar', 'bereich', 'prioritaet',
        'status', 'warten_grund', 'erfasst_am', 'erledigt_am', 'frist',
    ];

    /** Normalisierter Spaltenname => Feld */
    private const SPALTEN = [
        'id' => 'id',
        'titel' => 'titel', 'aufgabe' => 'titel', 'title' => 'titel', 'task' => 'titel',
        'kommentar' => 'kommentar', 'notiz' => 'kommentar', 'comment' => 'kommentar',
        'bereich' => 'bereich', 'gruppe' => 'bereich', 'area' => 'bereich',
        'prioritaet' => 'prioritaet', 'prio' => 'prioritaet', 'priority' => 'prioritaet',
        'status' => 'status', 'zustand' => 'status',
        'wartengrund' => 'warten_grund', 'wartetauf' => 'warten_grund', 'grund' => 'warten_grund',
        'erfasstam' => 'erfasst_am', 'erfasst' => 'erfasst_am', 'angelegt' => 'erfasst_am',
        'erledigtam' => 'erledigt_am', 'erledigt' => 'erledigt_am',
        'abgeschlossenam' => 'erledigt_am', 'abgeschlossen' => 'erledigt_am',
        'frist' => 'frist', 'deadline' => 'frist', 'faellig' => 'frist',
    ];

    private const PRIORITAET = ['H', 'M', 'N'];
    private const STATUS = ['offen', 'in_arbeit', 'wartet', 'erledigt', 'verworfen'];

    /** Schreibweisen, die im Backend oder von Hand entstehen */
    private const STATUS_ALIAS = [
        'in arbeit' => 'in_arbeit', 'inarbeit' => 'in_arbeit', 'laeuft' => 'in_arbeit',
        'wartend' => 'wartet', 'fertig' => 'erledigt', 'done' => 'erledigt',
        'open' => 'offen', 'verwerfen' => 'verworfen', 'gestrichen' => 'verworfen',
    ];

    /**
     * @return array{zeilen: list<array{zeile: int, werte: array<string, string>}>, fehler: list<string>, hinweise: list<string>}
     */
    public function lesen(string $inhalt): array
    {
        $ergebnis = ['zeilen' => [], 'fehler' => [], 'hinweise' => []];

        if (str_starts_with($inhalt, "\xEF\xBB\xBF")) {
            $inhalt = substr($inhalt, 3);
        } elseif (!mb_check_encoding($inhalt, 'UTF-8')) {
            $inhalt = mb_convert_encoding($inhalt, 'UTF-8', 'Windows-1252');
            $ergebnis['hinweise'][] = 'Datei war nicht UTF-8, als Windows-1252 (Excel) gelesen.';
        }

        $inhalt = str_replace(["\r\n", "\r"], "\n", $inhalt);

        if ('' === trim($inhalt)) {
            $ergebnis['fehler'][] = 'Die Datei ist leer.';

            return $ergebnis;
        }

        $kopfzeile = (string) strtok($inhalt, "\n");
        $trenner = $this->trenner($kopfzeile);

        $strom = fopen('php://temp', 'r+');
        fwrite($strom, $inhalt);
        rewind($strom);

        $kopf = fgetcsv($strom, null, $trenner, '"', '');
        $felder = [];

        foreach ($kopf ?: [] as $i => $spalte) {
            $feld = self::SPALTEN[$this->normal((string) $spalte)] ?? null;

            if (null !== $feld) {
                $felder[$i] = $feld;
            }
        }

        if (!\in_array('titel', $felder, true)) {
            $ergebnis['fehler'][] = 'Die Kopfzeile hat keine Spalte „titel“ – ist das die richtige Datei?';
            fclose($strom);

            return $ergebnis;
        }

        if (!\in_array('id', $felder, true)) {
            $ergebnis['hinweise'][] = 'Ohne Spalte „id“ wird jede Zeile als neue Aufgabe angelegt.';
        }

        $nr = 1;

        while (false !== ($zeile = fgetcsv($strom, null, $trenner, '"', ''))) {
            ++$nr;

            if (null === $zeile || [null] === $zeile) {
                continue;
            }

            $werte = [];

            foreach ($felder as $i => $feld) {
                $werte[$feld] = trim((string) ($zeile[$i] ?? ''));
            }

            if ('' === ($werte['titel'] ?? '')) {
                continue;
            }

            $ergebnis['zeilen'][] = ['zeile' => $nr, 'werte' => $werte];
        }

        fclose($strom);

        if ([] === $ergebnis['zeilen']) {
            $ergebnis['fehler'][] = 'Die Datei enthält keine Aufgaben.';
        }

        return $ergebnis;
    }

    /**
     * UTF-8 mit BOM und Semikolon, damit LibreOffice und Excel die Datei ohne
     * Importdialog richtig öffnen.
     *
     * @param list<array<string, mixed>> $aufgaben
     */
    public function schreiben(array $aufgaben): string
    {
        $strom = fopen('php://temp', 'r+');
        fwrite($strom, "\xEF\xBB\xBF");
        fputcsv($strom, self::FELDER, ';', '"', '');

        foreach ($aufgaben as $aufgabe) {
            $spalten = [];

            foreach (self::FELDER as $feld) {
                $spalten[] = \in_array($feld, ['erfasst_am', 'erledigt_am', 'frist'], true)
                    ? self::datumAus($aufgabe[$feld] ?? null)
                    : (string) ($aufgabe[$feld] ?? '');
            }

            fputcsv($strom, $spalten, ';', '"', '');
        }

        rewind($strom);
        $inhalt = (string) stream_get_contents($strom);
        fclose($strom);

        return $inhalt;
    }

    public static function datumAus(mixed $zeit): string
    {
        return null === $zeit || '' === (string) $zeit ? '' : date('Y-m-d', (int) $zeit);
    }

    /** Null heißt „leer“, false heißt „kein Datum“. */
    public static function datumNach(string $wert): int|null|false
    {
        if ('' === $wert) {
            return null;
        }

        foreach (['!Y-m-d', '!d.m.Y', '!j.n.Y', '!Y/m/d'] as $format) {
            $datum = \DateTimeImmutable::createFromFormat($format, $wert);

            if (false !== $datum) {
                return $datum->getTimestamp();
            }
        }

        return false;
    }

    public static function prioritaetNach(string $wert): ?string
    {
        if ('' === $wert) {
            return 'M';
        }

        $kurz = strtoupper(substr($wert, 0, 1));
        $lang = ['HOCH' => 'H', 'HIGH' => 'H', 'MITTEL' => 'M', 'NIEDRIG' => 'N', 'LOW' => 'N'];
        $kurz = $lang[strtoupper($wert)] ?? $kurz;

        return \in_array($kurz, self::PRIORITAET, true) ? $kurz : null;
    }

    public static function statusNach(string $wert): ?string
    {
        if ('' === $wert) {
            return 'offen';
        }

        $norm = strtolower(trim($wert));
        $norm = self::STATUS_ALIAS[$norm] ?? $norm;

        return \in_array($norm, self::STATUS, true) ? $norm : null;
    }

    private function trenner(string $kopfzeile): string
    {
        $beste = ';';
        $meiste = 0;

        foreach ([';', ',', "\t"] as $zeichen) {
            $anzahl = substr_count($kopfzeile, $zeichen);

            if ($anzahl > $meiste) {
                $meiste = $anzahl;
                $beste = $zeichen;
            }
        }

        return $beste;
    }

    private function normal(string $spalte): string
    {
        $spalte = strtolower(trim($spalte));
        $spalte = strtr($spalte, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return (string) preg_replace('/[^a-z0-9]/', '', $spalte);
    }
}
