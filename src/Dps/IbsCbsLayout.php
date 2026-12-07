<?php

namespace Hadder\NfseNacional\Dps;

use InvalidArgumentException;

final class IbsCbsLayout
{
    public const CURRENT = 'nt004-v1.01';
    public const NT009_V104 = 'nt009-v1.04';

    /**
     * XSD oficial de cada perfil. O NT-009 segue o pacote da Produção Restrita de 24/11/2026, que é o leiaute
     * validado pela Sefin nesse ambiente.
     */
    public const SCHEMAS = [
        self::CURRENT => 'DPS_v1.01.xsd',
        self::NT009_V104 => 'producao-restrita-20261124/DPS_v1.01.xsd',
    ];

    public static function assertSupported(string $profile): void
    {
        if (!in_array($profile, [self::CURRENT, self::NT009_V104], true)) {
            throw new InvalidArgumentException(sprintf('Perfil de leiaute DPS não suportado: %s.', $profile));
        }
    }
}
