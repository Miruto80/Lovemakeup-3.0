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

    public function testImportAllowsExplicitTableReplacementAndSkipsSourceDatabaseSelection(): void
    {
        self::assertSame(
            'drop_table',
            Backups::clasificarSentenciaImportacion('DROP TABLE IF EXISTS `productos`')
        );
        self::assertSame(
            'create_table',
            Backups::clasificarSentenciaImportacion('CREATE TABLE `productos` (`id` int)')
        );
        self::assertSame(
            'skip',
            Backups::clasificarSentenciaImportacion('CREATE DATABASE `origen`')
        );
        self::assertSame('skip', Backups::clasificarSentenciaImportacion('USE `origen`'));
    }

    public function testImportRecognizesVersionCommentWrappedTriggersAndRejectsOtherDrops(): void
    {
        self::assertSame(
            'execute',
            Backups::clasificarSentenciaImportacion(
                '/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `ventas_ai` BEFORE INSERT ON `ventas` FOR EACH ROW SET @x = 1 */'
            )
        );

        $this->expectException(\RuntimeException::class);
        Backups::clasificarSentenciaImportacion('DROP DATABASE `origen`');
    }

    public function testImportRejectsStatementsThatTargetAnotherDatabase(): void
    {
        $this->expectException(\RuntimeException::class);
        Backups::clasificarSentenciaImportacion('DROP TABLE IF EXISTS `otra_base`.`productos`');
    }

    public function testImportParserKeepsSemicolonsInsideQuotedValues(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'lmk_backup_test_');
        self::assertNotFalse($ruta);
        $gzip = gzopen($ruta, 'wb9');
        self::assertNotFalse($gzip);

        try {
            gzwrite(
                $gzip,
                "-- LoveMakeup database backup\n"
                    . "-- database: origen\n"
                    . "-- type: FULL\n"
                    . "-- created: 2026-12-04T12:00:00-04:00\n"
                    . "CREATE DATABASE `origen`;\n"
                    . "USE `origen`;\n"
                    . "DROP TABLE IF EXISTS `productos`;\n"
                    . "CREATE TABLE `productos` (`texto` varchar(20));\n"
                    . "INSERT INTO `productos` VALUES ('valor;con;separadores');\n"
            );
            gzclose($gzip);

            $sentencias = [];
            $backups = new Backups();
            $metodo = new \ReflectionMethod(Backups::class, 'recorrerSentenciasBackup');
            $metodo->setAccessible(true);
            $cantidad = $metodo->invoke(
                $backups,
                $ruta,
                static function (string $sentencia) use (&$sentencias): void {
                    $sentencias[] = Backups::clasificarSentenciaImportacion($sentencia);
                }
            );

            self::assertSame(5, $cantidad);
            self::assertSame(['skip', 'skip', 'drop_table', 'create_table', 'execute'], $sentencias);
        } finally {
            if (is_resource($gzip)) {
                gzclose($gzip);
            }
            @unlink($ruta);
        }
    }
}
