<?php

use Hadder\NfseNacional\Dps;
use Hadder\NfseNacional\Dps\IbsCbsLayout;

$comExtDps = static function (array $comExt): stdClass {
    return json_decode(json_encode([
        'version' => '1.01',
        'infDPS' => [
            'tpAmb' => 2, 'dhEmi' => '2026-12-11T10:00:00-03:00', 'verAplic' => 'TESTE_1.0',
            'serie' => '1', 'nDPS' => '1', 'dCompet' => '2026-12-11', 'tpEmit' => 1, 'cLocEmi' => '3550308',
            'finNFSe' => '0', 'indDest' => '0',
            'prest' => ['CNPJ' => '12345678000199', 'regTrib' => ['opSimpNac' => 1, 'regEspTrib' => 0]],
            'toma' => [
                'NIF' => '123456789',
                'xNome' => 'FOREIGN CUSTOMER',
                'end' => [
                    'endExt' => ['cPais' => 'US', 'cEndPost' => '10001', 'xCidade' => 'New York', 'xEstProvReg' => 'NY'],
                    'xLgr' => '5th Avenue', 'nro' => '100', 'xBairro' => 'Manhattan',
                ],
            ],
            'serv' => [
                'locPrest' => ['cLocPrestacao' => '3550308'],
                'cServ' => ['cTribNac' => '010701', 'xDescServ' => 'Serviço de teste', 'cNBS' => '115032100'],
                'comExt' => $comExt,
            ],
            'valores' => [
                'vServPrest' => ['vServ' => '100.00'],
                'trib' => ['tribMun' => ['tribISSQN' => 1, 'tpRetISSQN' => 1], 'totTrib' => ['indTotTrib' => 0]],
            ],
        ],
    ], JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
};

$comExtBase = [
    'mdPrestacao' => '1', 'vincPrest' => '0', 'tpMoeda' => '220',
    'mecAFComexP' => '01', 'mecAFComexT' => '01', 'movTempBens' => '1', 'mdic' => '0',
];

$comExtXml = static function (stdClass $std, string $profile): array {
    $dps = new Dps($std, $profile);
    $xml = $dps->render();
    $dom = new DOMDocument();
    $dom->loadXML($xml, LIBXML_NONET);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('n', 'http://www.sped.fazenda.gov.br/nfse');
    $names = [];
    foreach ($xpath->query('//n:serv/n:comExt/*') as $node) {
        $names[] = $node->localName;
    }

    return [$names, [...$dps->getErrors(), ...$dps->validate($xml)]];
};

$test('comExt no perfil atual sai com vServMoeda e valida no XSD', function () use ($comExtDps, $comExtBase, $comExtXml, $assert): void {
    $std = $comExtDps($comExtBase + ['vServMoeda' => '20.00', 'nRE' => '123']);
    unset($std->infDPS->finNFSe, $std->infDPS->indDest);
    [$names, $errors] = $comExtXml($std, IbsCbsLayout::CURRENT);
    $assert($names === ['mdPrestacao', 'vincPrest', 'tpMoeda', 'vServMoeda', 'mecAFComexP', 'mecAFComexT', 'movTempBens', 'nRE', 'mdic'], implode(',', $names));
    $assert($errors === [], implode(' | ', $errors));
});

$test('comExt no perfil NT-009 sai com fatura e contrato de câmbio e valida no XSD', function () use ($comExtDps, $comExtBase, $comExtXml, $assert): void {
    $std = $comExtDps($comExtBase + ['nFatura' => '12345', 'vFatura' => '20.00', 'nContCambio' => '123']);
    [$names, $errors] = $comExtXml($std, IbsCbsLayout::NT009_V104);
    $assert($names === ['mdPrestacao', 'vincPrest', 'tpMoeda', 'nFatura', 'vFatura', 'mecAFComexP', 'mecAFComexT', 'movTempBens', 'mdic', 'nContCambio'], implode(',', $names));
    $assert($errors === [], implode(' | ', $errors));
});

$test('comExt no perfil NT-009 aceita só os obrigatórios', function () use ($comExtDps, $comExtBase, $comExtXml, $assert): void {
    [$names, $errors] = $comExtXml($comExtDps($comExtBase), IbsCbsLayout::NT009_V104);
    $assert(!in_array('nFatura', $names, true), 'nFatura vazio não deve sair');
    $assert($errors === [], implode(' | ', $errors));
});

$test('comExt recusa campo do outro leiaute', function () use ($comExtDps, $comExtBase): void {
    foreach ([
        [IbsCbsLayout::NT009_V104, ['vServMoeda' => '20.00']],
        [IbsCbsLayout::CURRENT, ['vServMoeda' => '20.00', 'nFatura' => '12345']],
    ] as [$profile, $extra]) {
        $std = $comExtDps($comExtBase + $extra);
        if ($profile === IbsCbsLayout::CURRENT) {
            unset($std->infDPS->finNFSe, $std->infDPS->indDest);
        }
        try {
            (new Dps($std, $profile))->render();
        } catch (InvalidArgumentException $error) {
            if (!str_contains($error->getMessage(), 'comExt/')) {
                throw $error;
            }
            continue;
        }
        throw new RuntimeException("campo de outro leiaute aceito em {$profile}");
    }
});

$test('comExt sem campo obrigatório entra nos erros', function () use ($comExtDps, $comExtBase, $comExtXml, $assert): void {
    $comExt = $comExtBase;
    unset($comExt['tpMoeda']);
    [, $errors] = $comExtXml($comExtDps($comExt), IbsCbsLayout::NT009_V104);
    $assert(in_array(true, array_map(static fn (string $e): bool => str_contains($e, 'tpMoeda'), $errors), true), implode(' | ', $errors));
});

$test('locPrest monta o país quando o serviço é prestado no exterior', function () use ($comExtDps, $comExtBase, $assert): void {
    foreach ([IbsCbsLayout::CURRENT, IbsCbsLayout::NT009_V104] as $profile) {
        $std = $comExtDps($comExtBase + ($profile === IbsCbsLayout::CURRENT ? ['vServMoeda' => '20.00'] : []));
        if ($profile === IbsCbsLayout::CURRENT) {
            unset($std->infDPS->finNFSe, $std->infDPS->indDest);
        }
        $std->infDPS->serv->locPrest = (object) ['cPaisPrestacao' => 'AR'];
        $dps = new Dps($std, $profile);
        $xml = $dps->render();
        $errors = [...$dps->getErrors(), ...$dps->validate($xml)];
        $assert(str_contains($xml, '<locPrest><cPaisPrestacao>AR</cPaisPrestacao></locPrest>'), $profile);
        $assert($errors === [], $profile . ': ' . implode(' | ', $errors));
    }
});

$test('locPrest recusa município e país juntos', function () use ($comExtDps, $comExtBase): void {
    $std = $comExtDps($comExtBase);
    $std->infDPS->serv->locPrest = (object) ['cLocPrestacao' => '3550308', 'cPaisPrestacao' => 'AR'];
    try { (new Dps($std, IbsCbsLayout::NT009_V104))->render(); } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('locPrest com os dois foi aceito');
});
