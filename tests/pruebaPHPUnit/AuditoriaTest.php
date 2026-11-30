<?php

namespace LoveMakeup\Tests\Modelo;

use LoveMakeup\Proyecto\Modelo\Auditoria;
use PHPUnit\Framework\TestCase;

class AuditoriaTest extends TestCase
{
    public function testRejectsLogNamesOutsideTheAllowedFilePattern(): void
    {
        $auditoria = new Auditoria();

        self::assertNull($auditoria->obtenerRutaLog('../logs/API_consumo_2026-11-19.log'));
        self::assertNull($auditoria->obtenerRutaLog('passconfig.env'));
    }
}
