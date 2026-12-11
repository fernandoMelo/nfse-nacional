<?php

use Hadder\NfseNacional\Dps;
use Hadder\NfseNacional\Dps\IbsCbsLayout;

$grupoDps = static function (string $profile, callable $change) use ($dpsBase): array {
    $std = $dpsBase();
    if ($profile === IbsCbsLayout::NT009_V104) {
        $std->infDPS->finNFSe = '0';
        $std->infDPS->indDest = '0';
    }
    $change($std->infDPS);
    $dps = new Dps(json_decode(json_encode($std, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR), $profile);
    $xml = $dps->render();

    return [$xml, [...$dps->getErrors(), ...$dps->validate($xml)]];
};

$profiles = [IbsCbsLayout::CURRENT, IbsCbsLayout::NT009_V104];

$test('interm sai depois do tomador e valida nos dois leiautes', function () use ($grupoDps, $profiles, $assert): void {
    foreach ($profiles as $profile) {
        [$xml, $errors] = $grupoDps($profile, static function (stdClass $inf): void {
            $inf->interm = (object) [
                'CNPJ' => '11444777000161', 'IM' => '123', 'xNome' => 'INTERMEDIARIO',
                'end' => (object) [
                    'endNac' => (object) ['cMun' => '3550308', 'CEP' => '01001000'],
                    'xLgr' => 'Rua B', 'nro' => '2', 'xBairro' => 'Centro',
                ],
                'fone' => '1133334444', 'email' => 'interm@example.com',
            ];
        });
        $assert($errors === [], $profile . ': ' . implode(' | ', $errors));
        $assert(preg_match('#</toma>(<indDest>0</indDest>)?<interm><CNPJ>11444777000161</CNPJ><IM>123</IM>#', $xml) === 1, $profile);
    }
});

$test('interm recusa duas identificações', function () use ($grupoDps): void {
    try {
        $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf): void {
            $inf->interm = (object) ['CNPJ' => '11444777000161', 'CPF' => '12345678909', 'xNome' => 'X'];
        });
    } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('interm com CNPJ e CPF aceito');
});

$test('obra por código, por CIB e por endereço', function () use ($grupoDps, $profiles, $assert): void {
    $obras = [
        ['cObra' => '123456789012', 'inscImobFisc' => '999'],
        ['cCIB' => '12345678'],
        ['end' => ['CEP' => '01001000', 'xLgr' => 'Rua C', 'nro' => '3', 'xBairro' => 'Centro']],
        ['end' => ['endExt' => ['cEndPost' => '10001', 'xCidade' => 'New York', 'xEstProvReg' => 'NY'],
            'xLgr' => '5th Avenue', 'nro' => '1', 'xBairro' => 'Manhattan']],
    ];
    foreach ($profiles as $profile) {
        foreach ($obras as $obra) {
            [, $errors] = $grupoDps($profile, static function (stdClass $inf) use ($obra): void {
                $inf->serv->obra = json_decode(json_encode($obra));
            });
            $assert($errors === [], $profile . ': ' . implode(' | ', $errors));
        }
    }
});

$test('obra recusa mais de uma identificação', function () use ($grupoDps): void {
    try {
        $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf): void {
            $inf->serv->obra = (object) ['cObra' => '1', 'cCIB' => '12345678'];
        });
    } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('obra com cObra e cCIB aceita');
});

$test('atvEvento com identificação ou endereço e cMun só no NT-009', function () use ($grupoDps, $assert): void {
    $base = ['xNome' => 'Feira', 'dtIni' => '2026-12-10', 'dtFim' => '2026-12-12'];
    [$xml, $errors] = $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf) use ($base): void {
        $inf->serv->atvEvento = (object) ($base + ['idAtvEvt' => 'EVT1']);
    });
    $assert($errors === [] && str_contains($xml, '<idAtvEvt>EVT1</idAtvEvt>'), implode(' | ', $errors));
    [$xml, $errors] = $grupoDps(IbsCbsLayout::NT009_V104, static function (stdClass $inf) use ($base): void {
        $inf->serv->atvEvento = json_decode(json_encode($base + ['cMun' => '3550308',
            'end' => ['CEP' => '01001000', 'xLgr' => 'Rua D', 'nro' => '4', 'xCpl' => 'Pav 2', 'xBairro' => 'Centro']]));
    });
    $assert($errors === [] && str_contains($xml, '<cMun>3550308</cMun><end><CEP>'), implode(' | ', $errors));
    try {
        $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf) use ($base): void {
            $inf->serv->atvEvento = (object) ($base + ['cMun' => '3550308', 'idAtvEvt' => 'EVT1']);
        });
    } catch (InvalidArgumentException $error) {
        $assert(str_contains($error->getMessage(), 'atvEvento/cMun'), $error->getMessage());
        return;
    }
    throw new RuntimeException('cMun aceito no leiaute 1.01');
});

$test('gItemPed aceita lista de itens', function () use ($grupoDps, $assert): void {
    [$xml, $errors] = $grupoDps(IbsCbsLayout::NT009_V104, static function (stdClass $inf): void {
        $inf->serv->infoCompl = (object) ['xPed' => 'PED1', 'gItemPed' => (object) ['xItemPed' => ['1', '2', '3']]];
    });
    $assert($errors === [], implode(' | ', $errors));
    $assert(substr_count($xml, '<xItemPed>') === 3, 'itens do pedido');
});

$test('BM sai antes de tpRetISSQN e recusa valor e percentual juntos', function () use ($grupoDps, $profiles, $assert): void {
    foreach ($profiles as $profile) {
        [$xml, $errors] = $grupoDps($profile, static function (stdClass $inf): void {
            $inf->valores->trib->tribMun->BM = (object) ['nBM' => '33045570100001', 'pRedBCBM' => '10.00'];
        });
        $assert($errors === [], $profile . ': ' . implode(' | ', $errors));
        $assert(str_contains($xml, '<BM><nBM>33045570100001</nBM><pRedBCBM>10.00</pRedBCBM></BM><tpRetISSQN>'), $profile);
    }
    try {
        $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf): void {
            $inf->valores->trib->tribMun->BM = (object) ['nBM' => '1', 'vRedBCBM' => '1.00', 'pRedBCBM' => '1.00'];
        });
    } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('BM com valor e percentual aceito');
});

$imovelIbs = static function (string $profile, array $imovel): stdClass {
    $ibs = ['indFinal' => '0', 'cIndOp' => '010101', 'imovel' => $imovel,
        'valores' => ['trib' => ['gIBSCBS' => ['CST' => '000', 'cClassTrib' => '000001']]]];
    if ($profile === IbsCbsLayout::CURRENT) {
        $ibs = ['finNFSe' => '0'] + $ibs + ['indDest' => '0'];
    }
    return json_decode(json_encode($ibs, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
};

$test('imovel no leiaute 1.01 com CEP ou endereço no exterior', function () use ($grupoDps, $imovelIbs, $assert): void {
    foreach ([
        ['inscImobFisc' => '123', 'end' => ['CEP' => '01001000', 'xLgr' => 'Rua E', 'nro' => '5', 'xBairro' => 'Centro']],
        ['end' => ['endExt' => ['cEndPost' => '10001', 'xCidade' => 'New York', 'xEstProvReg' => 'NY'],
            'xLgr' => '5th Avenue', 'nro' => '1', 'xBairro' => 'Manhattan']],
        ['cCIB' => '12345678'],
    ] as $imovel) {
        [, $errors] = $grupoDps(IbsCbsLayout::CURRENT, static function (stdClass $inf) use ($imovelIbs, $imovel): void {
            $inf->IBSCBS = $imovelIbs(IbsCbsLayout::CURRENT, $imovel);
        });
        $assert($errors === [], implode(' | ', $errors));
    }
});

$test('imovel no leiaute 1.02 com locação e unidades', function () use ($grupoDps, $imovelIbs, $assert): void {
    [$xml, $errors] = $grupoDps(IbsCbsLayout::NT009_V104, static function (stdClass $inf) use ($imovelIbs): void {
        $inf->IBSCBS = $imovelIbs(IbsCbsLayout::NT009_V104, [
            'cMun' => '3550308',
            'gLocacao' => ['pCopropriedade' => '50.00', 'vTotOper' => '1000.00'],
            'gUnidImob' => [
                ['cCIB' => '12345678'],
                ['end' => ['CEP' => '01001000', 'xLgr' => 'Rua F', 'nro' => '6'],
                    'gAjusteBCLocImoveis' => [['tpAjusteBCLocImoveis' => '01', 'vAjusteBCLocImoveis' => '10.00']]],
            ],
        ]);
    });
    $assert($errors === [], implode(' | ', $errors));
    $assert(substr_count($xml, '<gUnidImob>') === 2, 'duas unidades');
});

$test('imovel recusa campo do outro leiaute', function () use ($grupoDps, $imovelIbs): void {
    foreach ([
        [IbsCbsLayout::CURRENT, ['cMun' => '3550308', 'cCIB' => '12345678']],
        [IbsCbsLayout::NT009_V104, ['cMun' => '3550308', 'cCIB' => '12345678']],
    ] as [$profile, $imovel]) {
        try {
            $grupoDps($profile, static function (stdClass $inf) use ($imovelIbs, $profile, $imovel): void {
                $inf->IBSCBS = $imovelIbs($profile, $imovel);
            });
        } catch (InvalidArgumentException $error) {
            if (!str_contains($error->getMessage(), 'imovel/')) {
                throw $error;
            }
            continue;
        }
        throw new RuntimeException("imovel com campo de outro leiaute aceito em {$profile}");
    }
});
