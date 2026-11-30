<?php

namespace LoveMakeup\Tests\Modelo;

use DateTimeImmutable;
use LoveMakeup\Proyecto\Modelo\Backups;
use PHPUnit\Framework\TestCase;

class BackupsTest extends TestCase
{
    public function testFullBackupRunsSundayAndIncrementalRunsOtherDays(): void
    {
        self::assertSame('FULL', Backups::obtenerTipoProgramado(new DateTimeImmutable('2026-11-29T23:00:00-04:00')));
        self::assertSame('INCREMENTAL', Backups::obtenerTipoProgramado(new DateTimeImmutable('2026-11-30T23:00:00-04:00')));
        self::assertSame('INCREMENTAL', Backups::obtenerTipoProgramado(new DateTimeImmutable('2026-12-05T23:00:00-04:00')));
    }

    public function testMariaDbDoesNotReceiveUnsupportedSkipGtidsOption(): void
    {
        self::assertFalse(Backups::requiereOmitirGtids('10.4.32-MariaDB-log'));
        self::assertTrue(Backups::requiereOmitirGtids('8.0.36'));
    }

    public function testWeeklyScheduleCanChooseFullDaysAndSequentialBase(): void
    {
        $cronograma = [
            0 => 'INCREMENTAL',
            1 => 'INCREMENTAL',
            2 => 'FULL',
            3 => 'INCREMENTAL',
            4 => 'INCREMENTAL',
            5 => 'FULL',
            6 => 'INCREMENTAL',
        ];

        self::assertSame(
            'FULL',
            Backups::obtenerTipoProgramado(new DateTimeImmutable('2026-12-01T23:00:00-04:00'), $cronograma)
        );
        self::assertSame(
            '2026-12-01',
            Backups::obtenerFechaFullBase(new DateTimeImmutable('2026-12-02T23:00:00-04:00'), $cronograma)
        );
        self::assertSame(
            '2026-12-04',
            Backups::obtenerFechaFullBase(new DateTimeImmutable('2026-12-05T23:00:00-04:00'), $cronograma)
        );
    }

    public function testWeeklyScheduleRejectsInvalidBackupTypes(): void
    {
        $this->expectException(\RuntimeException::class);
        Backups::obtenerTipoProgramado(
            new DateTimeImmutable('2026-11-29T23:00:00-04:00'),
            [0 => 'SEQUENTIAL', 1 => 'INCREMENTAL', 2 => 'INCREMENTAL', 3 => 'INCREMENTAL', 4 => 'INCREMENTAL', 5 => 'INCREMENTAL', 6 => 'INCREMENTAL']
        );
    }

    public function testNewerFullChainCanSupersedeScheduledFullDate(): void
    {
        $today = new DateTimeImmutable('2026-11-29T22:00:00-04:00');

        self::assertTrue(
            Backups::esFechaFullCadenaCompatible('2026-11-29', '2026-11-25', $today)
        );
        self::assertFalse(
            Backups::esFechaFullCadenaCompatible('2026-11-24', '2026-11-25', $today)
        );
        self::assertFalse(
            Backups::esFechaFullCadenaCompatible('2026-11-30', '2026-11-25', $today)
        );
    }

    public function testBackupPathRejectsTraversalAndUnexpectedFiles(): void
    {
        $backups = new Backups();

        self::assertNull($backups->obtenerRutaBackup('../passconfig.env'));
        self::assertNull($backups->obtenerRutaBackup('passconfig.env'));
    }
}
