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

    public function testBackupPathRejectsTraversalAndUnexpectedFiles(): void
    {
        $backups = new Backups();

        self::assertNull($backups->obtenerRutaBackup('../passconfig.env'));
        self::assertNull($backups->obtenerRutaBackup('passconfig.env'));
    }
}
