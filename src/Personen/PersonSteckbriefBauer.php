<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

use Contao\StringUtil;

/**
 * Baut den Steckbrief einer Person (rg-47) – dieselbe Form wie der Geräte-Steckbrief:
 * Gruppen mit Titel und Zeilen aus Label und Wert, die SteckbriefBauer::spalten()
 * anschließend auf zwei Spalten verteilt.
 *
 * Anders als in der Kachel stehen hier volle Datumsangaben – aber nur bei Verstorbenen.
 * Bei Lebenden bleibt es auch auf der Detailseite beim Geburtsjahr, obwohl die Datenbank
 * mehr weiß: Ein vollständiger Geburtstag einer lebenden Person gehört nicht auf eine
 * öffentliche Seite, nur weil Platz dafür da ist.
 */
final class PersonSteckbriefBauer
{
    public function __construct(private readonly PersonenLader $lader)
    {
    }

    /**
     * Titelzeile: Rollen als Überzeile, Name als Titel, Lebensdaten mit Alter darunter.
     *
     * @param array<string, mixed> $person
     *
     * @return array{kicker: string, titel: string, nummern: list<string>}
     */
    public function kopf(array $person): array
    {
        $rollen = Rollen::namen(StringUtil::deserialize($person['rollen'], true));
        $nummern = [];

        $zeile = Lebensdaten::zeile($person, true);

        if ('' !== $zeile) {
            $nummern[] = $zeile;
        }

        $alter = Lebensdaten::alter($person);

        if (null !== $alter) {
            $nummern[] = Lebensdaten::VERSTORBEN === Lebensdaten::status($person)
                ? sprintf('%d Jahre alt geworden', $alter)
                : sprintf('%d Jahre alt', $alter);
        }

        return [
            'kicker' => implode(' · ', $rollen),
            'titel' => trim((string) $person['name']),
            'nummern' => $nummern,
        ];
    }

    /**
     * @param array<string, mixed> $person
     *
     * @return list<array{titel: string, zeilen: list<array{label: string, wert: string}>}>
     */
    public function baue(array $person, bool $mitQuellen = false): array
    {
        $gruppen = [];

        $gruppen[] = ['titel' => 'Person', 'zeilen' => $this->zeilen([
            'Vollständiger Name' => $this->vollerName($person),
            'Spitzname' => $this->text($person['spitzname'] ?? ''),
            'Geburtsort' => $this->text($person['geburtsort'] ?? ''),
            'Geburtsland' => Laender::name((string) ($person['land'] ?? '')),
        ])];

        $gruppen[] = ['titel' => 'Leben', 'zeilen' => $this->zeilen([
            'Geboren' => $this->datum($person, 'geburt'),
            'Gestorben' => $this->datum($person, 'tod'),
            'Status' => $this->status($person),
        ])];

        // Familie (rg-49): nur Jahre, nie volle Daten – die Felder dafür gibt es gar nicht
        $gruppen[] = ['titel' => 'Familie', 'zeilen' => $this->zeilen([
            'Familienstand' => Familie::stand($person),
            'Partnerin/Partner' => Familie::partnerZeile($person),
            'Kinder' => $this->text($person['kinder'] ?? ''),
            'Eltern' => $this->text($person['eltern'] ?? ''),
        ])];

        $gruppen[] = ['titel' => 'Wirken', 'zeilen' => $this->zeilen([
            'Bekannt für' => $this->text($person['bekannt_fuer'] ?? ''),
            'Firmen' => implode("\n", $this->lader->firmenNamen(StringUtil::deserialize($person['firmen'], true))),
            'Aktiv' => $this->aktiv($person),
        ])];

        if ($mitQuellen) {
            $quellen = $this->quellen($person);

            if ($quellen) {
                $gruppen[] = [
                    'titel' => 'Quellen',
                    'zeilen' => array_map(
                        static fn (int $nr, string $quelle): array => ['label' => '['.$nr.']', 'wert' => $quelle],
                        range(1, \count($quellen)),
                        $quellen,
                    ),
                ];
            }
        }

        // Gruppen ohne Zeilen fallen weg, sonst stünde eine leere Überschrift da
        return array_values(array_filter($gruppen, static fn (array $g): bool => [] !== $g['zeilen']));
    }

    /**
     * @param array<string, string> $werte
     *
     * @return list<array{label: string, wert: string}>
     */
    private function zeilen(array $werte): array
    {
        $zeilen = [];

        foreach ($werte as $label => $wert) {
            if ('' !== trim($wert)) {
                $zeilen[] = ['label' => (string) $label, 'wert' => $wert];
            }
        }

        return $zeilen;
    }

    /** Nur wenn er mehr sagt als der Anzeigename. */
    private function vollerName(array $person): string
    {
        $voll = trim($this->text($person['vorname'] ?? '').' '.$this->text($person['nachname'] ?? ''));

        return '' !== $voll && $voll !== trim((string) $person['name']) ? $voll : '';
    }

    /**
     * Volles Datum nur bei Verstorbenen; bei Lebenden bleibt es beim Jahr.
     *
     * @param array<string, mixed> $person
     */
    private function datum(array $person, string $feld): string
    {
        return Lebensdaten::datumText($person, $feld, true);
    }

    /** @param array<string, mixed> $person */
    private function status(array $person): string
    {
        $status = Lebensdaten::status($person);
        $alter = Lebensdaten::alter($person);

        if (Lebensdaten::UNBEKANNT === $status) {
            return 'nicht belegt';
        }

        if (Lebensdaten::VERSTORBEN === $status) {
            return null === $alter ? 'verstorben' : sprintf('verstorben, %d Jahre alt geworden', $alter);
        }

        return null === $alter ? 'lebt' : sprintf('lebt, %d Jahre alt', $alter);
    }

    /** @param array<string, mixed> $person */
    private function aktiv(array $person): string
    {
        $von = (int) ($person['aktiv_von'] ?? 0);
        $bis = (int) ($person['aktiv_bis'] ?? 0);

        if ($von <= 0 && $bis <= 0) {
            return '';
        }

        if ($von > 0 && $bis > 0) {
            return sprintf('%d bis %d', $von, $bis);
        }

        return $von > 0 ? sprintf('seit %d', $von) : sprintf('bis %d', $bis);
    }

    /**
     * Quellen stehen als Freitext, eine je Zeile.
     *
     * @param array<string, mixed> $person
     *
     * @return list<string>
     */
    private function quellen(array $person): array
    {
        $zeilen = preg_split('/\R/u', (string) ($person['quellen'] ?? '')) ?: [];

        return array_values(array_filter(array_map('trim', $zeilen), static fn (string $z): bool => '' !== $z));
    }

    private function text(mixed $wert): string
    {
        return trim(StringUtil::decodeEntities((string) $wert));
    }
}
