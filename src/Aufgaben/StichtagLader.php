<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

use Doctrine\DBAL\Connection;

/**
 * Findet die Stichtage eines Aufgabenblocks (rg-41).
 *
 * Stichtag ist das Datum des Beitrags, in dem das Element steht. Der vorige
 * Stichtag ist der letzte veröffentlichte Beitrag desselben Archivs vor diesem,
 * der ebenfalls einen Aufgabenblock enthält – dadurch verschiebt ein
 * Zwischenbeitrag ohne Aufgabenblock das Fenster nicht. Rückfall: der vorige
 * Beitrag des Archivs.
 *
 * Gibt es keinen vorigen Beitrag, bleibt der vorige Stichtag null: Beim ersten
 * Beitrag mit Aufgabenblock bleibt der Block der abgeschlossenen Aufgaben leer,
 * statt die ganze Vorgeschichte aufzurollen.
 */
class StichtagLader
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * Der Beitrag, in dem ein Inhaltselement steht – oder null außerhalb einer Nachricht.
     *
     * @return array{id: int, pid: int, date: int}|null
     */
    public function beitragZuElement(int $elementId): ?array
    {
        $zeile = $this->connection->fetchAssociative(
            "SELECT n.id, n.pid, n.date
               FROM tl_content c
               JOIN tl_news n ON n.id = c.pid
              WHERE c.id = ? AND c.ptable = 'tl_news'",
            [$elementId],
        );

        if (false === $zeile) {
            return null;
        }

        return ['id' => (int) $zeile['id'], 'pid' => (int) $zeile['pid'], 'date' => (int) $zeile['date']];
    }

    /**
     * Datum des letzten Beitrags desselben Archivs vor diesem, der ebenfalls
     * einen Aufgabenblock enthält. Ohne einen solchen: der vorige Beitrag.
     */
    public function vorigerStichtag(int $archiv, int $datum, int $beitrag, bool $unveroeffentlichte = false): ?int
    {
        $sichtbar = $unveroeffentlichte ? '' : " AND n.published = '1'";

        $mitBlock = $this->connection->fetchOne(
            "SELECT n.date
               FROM tl_news n
              WHERE n.pid = :archiv AND n.id != :beitrag AND n.date < :datum".$sichtbar."
                AND EXISTS (
                      SELECT 1 FROM tl_content c
                       WHERE c.pid = n.id AND c.ptable = 'tl_news'
                         AND c.type = 'retro_aufgaben' AND c.invisible = ''
                    )
              ORDER BY n.date DESC
              LIMIT 1",
            ['archiv' => $archiv, 'beitrag' => $beitrag, 'datum' => $datum],
        );

        if (false !== $mitBlock && null !== $mitBlock) {
            return (int) $mitBlock;
        }

        $vorheriger = $this->connection->fetchOne(
            "SELECT n.date
               FROM tl_news n
              WHERE n.pid = :archiv AND n.id != :beitrag AND n.date < :datum".$sichtbar."
              ORDER BY n.date DESC
              LIMIT 1",
            ['archiv' => $archiv, 'beitrag' => $beitrag, 'datum' => $datum],
        );

        return false !== $vorheriger && null !== $vorheriger ? (int) $vorheriger : null;
    }
}
