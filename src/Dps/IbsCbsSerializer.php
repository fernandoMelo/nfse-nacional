<?php

namespace Hadder\NfseNacional\Dps;

use DOMElement;
use InvalidArgumentException;
use NFePHP\Common\DOMImproved;
use stdClass;

final class IbsCbsSerializer
{
    private DOMImproved $dom;
    private string $profile;

    public function __construct(DOMImproved $dom, string $profile)
    {
        IbsCbsLayout::assertSupported($profile);
        $this->dom = $dom;
        $this->profile = $profile;
    }

    public function renderHeader(DOMElement $infDps, stdClass $data): void
    {
        if ($this->profile === IbsCbsLayout::CURRENT) {
            foreach (['finnfse', 'tpnfsedebito', 'tpnfsecredito'] as $field) {
                if (isset($data->{$field})) {
                    throw new InvalidArgumentException("{$field} na raiz de infDPS é exclusivo do perfil NT-009 v1.04.");
                }
            }
            return;
        }

        if (isset($data->ibscbs->finnfse)) {
            throw new InvalidArgumentException('No perfil NT-009 v1.04, finNFSe deve ser informado em infDPS, não em IBSCBS.');
        }
        $this->required($infDps, 'finNFSe', $data->finnfse ?? null);
        if (($data->finnfse ?? null) === '1' || ($data->finnfse ?? null) === 1) {
            if (!isset($data->tpnfsecredito) || isset($data->tpnfsedebito)) {
                throw new InvalidArgumentException('finNFSe=1 exige somente tpNFSeCredito.');
            }
        } elseif (($data->finnfse ?? null) === '2' || ($data->finnfse ?? null) === 2) {
            if (!isset($data->tpnfsedebito) || isset($data->tpnfsecredito)) {
                throw new InvalidArgumentException('finNFSe=2 exige somente tpNFSeDebito.');
            }
        } elseif (isset($data->tpnfsedebito) || isset($data->tpnfsecredito)) {
            throw new InvalidArgumentException('Tipos de ajuste não podem ser informados para NFS-e regular.');
        }
        $this->optional($infDps, 'tpNFSeDebito', $data->tpnfsedebito ?? null);
        $this->optional($infDps, 'tpNFSeCredito', $data->tpnfsecredito ?? null);
    }

    /**
     * Destinatário do serviço: no perfil NT-009 fica na raiz de infDPS, logo depois de toma.
     */
    public function renderDestination(DOMElement $infDps, stdClass $data): void
    {
        if ($this->profile === IbsCbsLayout::CURRENT) {
            foreach (['inddest', 'dest'] as $field) {
                if (isset($data->{$field})) {
                    throw new InvalidArgumentException("{$field} na raiz de infDPS é exclusivo do perfil NT-009 v1.04; no perfil atual informe em IBSCBS.");
                }
            }
            return;
        }

        if (isset($data->ibscbs->inddest) || isset($data->ibscbs->dest)) {
            throw new InvalidArgumentException('No perfil NT-009 v1.04, indDest e dest devem ser informados em infDPS, não em IBSCBS.');
        }
        $this->renderDestinationFields($infDps, $data);
    }

    public function renderValueAdjustment(DOMElement $valores, stdClass $data): void
    {
        $adjustment = $data->valores->vajustebc ?? null;
        if (!$adjustment) {
            return;
        }
        if ($this->profile !== IbsCbsLayout::NT009_V104) {
            throw new InvalidArgumentException('vAjusteBC é exclusivo do perfil NT-009 v1.04.');
        }

        if (isset($adjustment->pajustebcissqn) && isset($adjustment->vajustebcissqn)) {
            throw new InvalidArgumentException('vAjusteBC aceita pAjusteBCISSQN ou vAjusteBCISSQN, não os dois.');
        }

        $group = $this->group($valores, 'vAjusteBC');
        $this->optional($group, 'pAjusteBCISSQN', $adjustment->pajustebcissqn ?? null);
        $this->optional($group, 'vAjusteBCISSQN', $adjustment->vajustebcissqn ?? null);
        if (isset($adjustment->documentos)) {
            $this->adjustmentDocuments($group, $adjustment->documentos);
        }
        $this->optional($group, 'vAjusteBCIBSCBSComExt', $adjustment->vajustebcibscbscomext ?? null);
    }

    private function adjustmentDocuments(DOMElement $group, stdClass $documentos): void
    {
        $documents = $this->group($group, 'documentos');
        foreach ($this->items($documentos->docajustebc ?? null, 1000, 'docAjusteBC') as $item) {
            $node = $this->group($documents, 'docAjusteBC');
            $this->required($node, 'tpAjusteBC', $item->tpajustebc ?? null);
            $this->optional($node, 'xTpAjusteBC', $item->xtpajustebc ?? null);
            $this->required($node, 'vTotDoc', $item->vtotdoc ?? null);
            // O Anexo VI v1.04.00 grafava vAjuteAplic; o XSD de 24/11/2026 usa vAjusteAplic. A grafia antiga
            // continua aceita na entrada para não quebrar quem já a usa.
            $this->required($node, 'vAjusteAplic', $item->vajusteaplic ?? $item->vajuteaplic ?? null);
            $this->optional($node, 'dtEmiDoc', $item->dtemidoc ?? null);
            $this->optional($node, 'dtCompDoc', $item->dtcompdoc ?? null);
            $this->documentChoice($node, $item);
            if (isset($item->fornec)) {
                $supplier = $this->group($node, 'fornec');
                $this->party($supplier, $item->fornec);
            }
        }
    }

    public function render(DOMElement $infDps, stdClass $data): void
    {
        if (!isset($data->ibscbs)) {
            return;
        }
        $ibs = $data->ibscbs;
        $this->rejectFieldsFromOtherProfile($ibs);
        $root = $this->group($infDps, 'IBSCBS');

        if ($this->profile === IbsCbsLayout::CURRENT) {
            if (isset($ibs->finnfse) && (string) $ibs->finnfse !== '0') {
                throw new InvalidArgumentException('O perfil atual (NT-004/v1.01) aceita apenas finNFSe=0.');
            }
            $this->required($root, 'finNFSe', $ibs->finnfse ?? null);
            $this->required($root, 'indFinal', $ibs->indfinal ?? null);
            $this->required($root, 'cIndOp', $ibs->cindop ?? null);
        } else {
            $this->optional($root, 'indFinal', $ibs->indfinal ?? null);
            $this->optional($root, 'cIndOp', $ibs->cindop ?? null);
            $this->optional($root, 'indZFMALC', $ibs->indzfmalc ?? null);
        }
        $this->optional($root, 'tpOper', $ibs->tpoper ?? null);
        if (in_array((string) ($ibs->tpoper ?? ''), ['2', '3'], true) && !isset($ibs->grefnfse)) {
            throw new InvalidArgumentException('tpOper 2 ou 3 exige gRefNFSe.');
        }
        $this->references($root, $ibs->grefnfse ?? null, 'gRefNFSe');
        $this->optional($root, 'tpEnteGov', $ibs->tpentegov ?? null);
        if ($this->profile === IbsCbsLayout::NT009_V104) {
            $this->optional($root, 'indDoacao', $ibs->inddoacao ?? null);
        }
        // No perfil NT-009, indDest e dest saem de IBSCBS e vão para a raiz de infDPS (renderDestination)
        if ($this->profile === IbsCbsLayout::CURRENT) {
            $this->renderDestinationFields($root, $ibs);
        }
        if (isset($ibs->imovel)) {
            $this->rejectPropertyFieldsFromOtherProfile($ibs->imovel);
            $this->profile === IbsCbsLayout::CURRENT
                ? $this->currentProperty($root, $ibs->imovel)
                : $this->v104Property($root, $ibs->imovel);
        }
        if ($this->profile === IbsCbsLayout::NT009_V104 && isset($ibs->bensmoveis)) {
            foreach ($this->items($ibs->bensmoveis, 1000, 'bensMoveis') as $item) {
                $node = $this->group($root, 'bensMoveis');
                $this->required($node, 'cNCMBemMovel', $item->cncmbemmovel ?? null);
                $this->required($node, 'xNCMBemMovel', $item->xncmbemmovel ?? null);
                $this->required($node, 'qtdNCMBemMovel', $item->qtdncmbemmovel ?? null);
            }
        }
        $this->values($root, $ibs->valores ?? null);
        if ($this->profile === IbsCbsLayout::NT009_V104 && isset($ibs->gpgtovinc)) {
            $payments = $this->group($root, 'gPgtoVinc');
            foreach ($this->items($ibs->gpgtovinc->pgto ?? null, 99, 'pgto') as $item) {
                $node = $this->group($payments, 'pgto');
                foreach (['npag' => 'nPag', 'idtransacao' => 'idTransacao', 'tpmeiopgto' => 'tpMeioPgto', 'cnpjreceb' => 'CNPJReceb', 'cnpjbasepsp' => 'CNPJBasePSP'] as $key => $tag) {
                    $this->required($node, $tag, $item->{$key} ?? null);
                }
            }
        }
    }

    private function values(DOMElement $root, ?stdClass $values): void
    {
        if (!$values) {
            throw new InvalidArgumentException('IBSCBS/valores é obrigatório quando IBSCBS é informado.');
        }
        if ($this->profile === IbsCbsLayout::NT009_V104 && isset($values->greerepres)) {
            throw new InvalidArgumentException('gReeRepRes foi substituído por valores/vAjusteBC no perfil NT-009 v1.04.');
        }
        $valuesNode = $this->group($root, 'valores');
        if ($this->profile === IbsCbsLayout::CURRENT && isset($values->greerepres)) {
            $this->currentReimbursements($valuesNode, $values->greerepres);
        }
        $trib = $this->group($valuesNode, 'trib');
        $g = $values->trib->gibscbs ?? null;
        if (!$g) {
            throw new InvalidArgumentException('IBSCBS/valores/trib/gIBSCBS é obrigatório.');
        }
        if ($this->profile === IbsCbsLayout::NT009_V104) {
            $this->v104Taxation($trib, $values->trib, $g);
            return;
        }
        $gNode = $this->group($trib, 'gIBSCBS');
        $this->required($gNode, 'CST', $g->cst ?? null);
        $this->required($gNode, 'cClassTrib', $g->cclasstrib ?? null);
        $this->optional($gNode, 'cCredPres', $g->ccredpres ?? null);
        $this->regularAndDeferral($gNode, $g);
    }

    /**
     * No perfil NT-009, CST e cClassTrib ficam direto em trib e gIBSCBS passa a ser opcional, só com crédito
     * presumido, tributação regular e diferimento. A entrada continua a mesma do perfil atual (trib/gIBSCBS).
     */
    private function v104Taxation(DOMElement $trib, stdClass $tribData, stdClass $g): void
    {
        $this->required($trib, 'CST', $g->cst ?? null);
        $this->required($trib, 'cClassTrib', $g->cclasstrib ?? null);

        $hasDetails = isset($g->ccredpres) || isset($g->gtribregular) || isset($g->gdif)
            || isset($g->gestornocred) || isset($g->gpagantecipado);
        if ($hasDetails) {
            $gNode = $this->group($trib, 'gIBSCBS');
            $this->optional($gNode, 'cCredPres', $g->ccredpres ?? null);
            $this->regularAndDeferral($gNode, $g);
            if (isset($g->gestornocred)) {
                $node = $this->group($gNode, 'gEstornoCred');
                $this->required($node, 'vIBSEstCred', $g->gestornocred->vibsestcred ?? null);
                $this->required($node, 'vCBSEstCred', $g->gestornocred->vcbsestcred ?? null);
            }
            if (isset($g->gpagantecipado)) {
                $this->references($gNode, $g->gpagantecipado, 'gPagAntecipado');
            }
        }
        if (isset($tribData->gibscbsajuste)) {
            $adjust = $this->group($trib, 'gIBSCBSAjuste');
            $this->required($adjust, 'vIBS', $tribData->gibscbsajuste->vibs ?? null);
            $this->required($adjust, 'vCBS', $tribData->gibscbsajuste->vcbs ?? null);
        }
    }

    private function regularAndDeferral(DOMElement $gNode, stdClass $g): void
    {
        if (isset($g->gtribregular)) {
            $node = $this->group($gNode, 'gTribRegular');
            $this->required($node, 'CSTReg', $g->gtribregular->cstreg ?? null);
            $this->required($node, 'cClassTribReg', $g->gtribregular->cclasstribreg ?? null);
        }
        if (isset($g->gdif)) {
            $node = $this->group($gNode, 'gDif');
            foreach (['pdifuf' => 'pDifUF', 'pdifmun' => 'pDifMun', 'pdifcbs' => 'pDifCBS'] as $key => $tag) {
                $this->required($node, $tag, $g->gdif->{$key} ?? null);
            }
        }
    }

    private function renderDestinationFields(DOMElement $parent, stdClass $data): void
    {
        $this->required($parent, 'indDest', $data->inddest ?? null);
        if ((string) ($data->inddest ?? '') === '1' && !isset($data->dest)) {
            throw new InvalidArgumentException('indDest=1 exige o grupo dest.');
        }
        if (isset($data->dest)) {
            $dest = $this->group($parent, 'dest');
            $this->party($dest, $data->dest);
        }
    }

    private function party(DOMElement $parent, stdClass $party): void
    {
        $choices = array_values(array_filter(['cnpj', 'cpf', 'nif', 'cnaonif'], static fn ($key) => isset($party->{$key})));
        if (count($choices) !== 1) {
            throw new InvalidArgumentException('A identificação deve conter exatamente um entre CNPJ, CPF, NIF ou cNaoNIF.');
        }
        $tags = ['cnpj' => 'CNPJ', 'cpf' => 'CPF', 'nif' => 'NIF', 'cnaonif' => 'cNaoNIF'];
        $key = $choices[0];
        $this->required($parent, $tags[$key], $party->{$key});
        $this->required($parent, 'xNome', $party->xnome ?? null);
        if (isset($party->end)) {
            $end = $this->group($parent, 'end');
            if (isset($party->end->endnac)) {
                $national = $this->group($end, 'endNac');
                $this->required($national, 'cMun', $party->end->endnac->cmun ?? null);
                $this->required($national, 'CEP', $party->end->endnac->cep ?? null);
            } elseif (isset($party->end->endext)) {
                $external = $this->group($end, 'endExt');
                foreach (['cpais' => 'cPais', 'cendpost' => 'cEndPost', 'xcidade' => 'xCidade', 'xestprovreg' => 'xEstProvReg'] as $field => $tag) {
                    $this->required($external, $tag, $party->end->endext->{$field} ?? null);
                }
            } else {
                throw new InvalidArgumentException('Endereço deve conter endNac ou endExt.');
            }
            $this->required($end, 'xLgr', $party->end->xlgr ?? null);
            $this->required($end, 'nro', $party->end->nro ?? null);
            $this->optional($end, 'xCpl', $party->end->xcpl ?? null);
            $this->required($end, 'xBairro', $party->end->xbairro ?? null);
        }
        $this->optional($parent, 'fone', $party->fone ?? null);
        $this->optional($parent, 'email', $party->email ?? null);
    }

    private function currentProperty(DOMElement $root, stdClass $property): void
    {
        $node = $this->group($root, 'imovel');
        $this->optional($node, 'inscImobFisc', $property->inscimobfisc ?? null);
        if (isset($property->ccib)) {
            $this->required($node, 'cCIB', $property->ccib);
        } elseif (isset($property->end)) {
            // TCEnderObraEvento: CEP ou endExt (sem país) e o logradouro
            $end = $this->group($node, 'end');
            if (isset($property->end->cep) === isset($property->end->endext)) {
                throw new InvalidArgumentException('imovel/end deve conter CEP ou endExt.');
            }
            if (isset($property->end->cep)) {
                $this->required($end, 'CEP', $property->end->cep);
            } else {
                $external = $this->group($end, 'endExt');
                foreach (['cendpost' => 'cEndPost', 'xcidade' => 'xCidade', 'xestprovreg' => 'xEstProvReg'] as $key => $tag) {
                    $this->required($external, $tag, $property->end->endext->{$key} ?? null);
                }
            }
            $this->required($end, 'xLgr', $property->end->xlgr ?? null);
            $this->required($end, 'nro', $property->end->nro ?? null);
            $this->optional($end, 'xCpl', $property->end->xcpl ?? null);
            $this->required($end, 'xBairro', $property->end->xbairro ?? null);
        } else {
            throw new InvalidArgumentException('imovel deve conter cCIB ou end no perfil atual.');
        }
    }

    private function v104Property(DOMElement $root, stdClass $property): void
    {
        $node = $this->group($root, 'imovel');
        $this->required($node, 'cMun', $property->cmun ?? null);
        if (isset($property->glocacao)) {
            $lease = $this->group($node, 'gLocacao');
            $this->required($lease, 'pCopropriedade', $property->glocacao->pcopropriedade ?? null);
            $this->required($lease, 'vTotOper', $property->glocacao->vtotoper ?? null);
            foreach (['vdescincondtot' => 'vDescIncondTot', 'vdesccondtot' => 'vDescCondTot', 'dvencorig' => 'dVencOrig'] as $key => $tag) {
                $this->optional($lease, $tag, $property->glocacao->{$key} ?? null);
            }
        }
        foreach ($this->items($property->gunidimob ?? null, 99, 'gUnidImob', false) as $unit) {
            $unitNode = $this->group($node, 'gUnidImob');
            $this->optional($unitNode, 'inscImobFisc', $unit->inscimobfisc ?? null);
            if (isset($unit->ccib)) {
                $this->required($unitNode, 'cCIB', $unit->ccib);
            } elseif (isset($unit->end)) {
                $end = $this->group($unitNode, 'end');
                foreach (['cep' => 'CEP', 'xlgr' => 'xLgr', 'nro' => 'nro'] as $key => $tag) {
                    $this->required($end, $tag, $unit->end->{$key} ?? null);
                }
                $this->optional($end, 'xCpl', $unit->end->xcpl ?? null);
                $this->optional($end, 'xBairro', $unit->end->xbairro ?? null);
            } else {
                throw new InvalidArgumentException('gUnidImob deve conter cCIB ou end.');
            }
            foreach ($this->items($unit->gajustebclocimoveis ?? null, 1000, 'gAjusteBCLocImoveis', false) as $adjustment) {
                $adjust = $this->group($unitNode, 'gAjusteBCLocImoveis');
                $this->required($adjust, 'tpAjusteBCLocImoveis', $adjustment->tpajustebclocimoveis ?? null);
                $this->optional($adjust, 'xTpAjusteBCLocImoveis', $adjustment->xtpajustebclocimoveis ?? null);
                $this->required($adjust, 'vAjusteBCLocImoveis', $adjustment->vajustebclocimoveis ?? null);
            }
        }
    }

    private function documentChoice(DOMElement $node, stdClass $item): void
    {
        $choices = array_values(array_filter(['dfenacional', 'docfiscaloutro', 'docoutro'], static fn ($key) => isset($item->{$key})));
        if (count($choices) !== 1) {
            throw new InvalidArgumentException('docAjusteBC deve conter exatamente um documento de origem.');
        }
        $key = $choices[0];
        $tags = ['dfenacional' => 'dFeNacional', 'docfiscaloutro' => 'docFiscalOutro', 'docoutro' => 'docOutro'];
        $group = $this->group($node, $tags[$key]);
        $fields = $key === 'dfenacional'
            ? ['tipochavedfe' => 'tipoChaveDFe', 'xtipochavedfe' => 'xTipoChaveDFe', 'chavedfe' => 'chaveDFe']
            : ($key === 'docfiscaloutro'
                ? ['cmundocfiscal' => 'cMunDocFiscal', 'ndocfiscal' => 'nDocFiscal', 'xdocfiscal' => 'xDocFiscal']
                : ['ndoc' => 'nDoc', 'xdoc' => 'xDoc']);
        foreach ($fields as $field => $tag) {
            $field === 'xtipochavedfe' ? $this->optional($group, $tag, $item->{$key}->{$field} ?? null) : $this->required($group, $tag, $item->{$key}->{$field} ?? null);
        }
    }

    private function currentReimbursements(DOMElement $parent, stdClass $data): void
    {
        $group = $this->group($parent, 'gReeRepRes');
        foreach ($this->items($data->documentos ?? null, 1000, 'gReeRepRes/documentos') as $item) {
            $node = $this->group($group, 'documentos');
            $this->documentChoice($node, $item);
            if (isset($item->fornec)) {
                $supplier = $this->group($node, 'fornec');
                $this->party($supplier, $item->fornec);
            }
            $this->required($node, 'dtEmiDoc', $item->dtemidoc ?? null);
            $this->required($node, 'dtCompDoc', $item->dtcompdoc ?? null);
            $this->required($node, 'tpReeRepRes', $item->tpreerepres ?? null);
            $this->optional($node, 'xTpReeRepRes', $item->xtpreerepres ?? null);
            $this->required($node, 'vlrReeRepRes', $item->vlrreerepres ?? null);
        }
    }

    private function references(DOMElement $parent, ?stdClass $data, string $name): void
    {
        if (!$data) return;
        $items = $this->items($data->refnfse ?? null, 99, $name . '/refNFSe');
        $node = $this->group($parent, $name);
        foreach ($items as $reference) $this->required($node, 'refNFSe', $reference);
    }

    /**
     * O imóvel mudou de formato: no perfil atual traz inscImobFisc e cCIB ou end; no NT-009 traz cMun, gLocacao e
     * as unidades em gUnidImob. Campo do outro formato seria ignorado sem aviso.
     */
    private function rejectPropertyFieldsFromOtherProfile(stdClass $property): void
    {
        $other = $this->profile === IbsCbsLayout::CURRENT
            ? ['cmun' => 'cMun', 'glocacao' => 'gLocacao', 'gunidimob' => 'gUnidImob']
            : ['inscimobfisc' => 'inscImobFisc', 'ccib' => 'cCIB', 'end' => 'end'];
        foreach ($other as $field => $name) {
            if (isset($property->{$field})) {
                throw new InvalidArgumentException(sprintf(
                    'imovel/%s não existe no leiaute %s da DPS.',
                    $name,
                    IbsCbsLayout::VERSIONS[$this->profile]
                ));
            }
        }
    }

    private function rejectFieldsFromOtherProfile(stdClass $ibs): void
    {
        $v104 = ['indzfmalc', 'inddoacao', 'bensmoveis', 'gpgtovinc'];
        if ($this->profile === IbsCbsLayout::CURRENT) {
            foreach ($v104 as $field) if (isset($ibs->{$field})) throw new InvalidArgumentException("{$field} é exclusivo do perfil NT-009 v1.04.");
        }
    }

    private function group(DOMElement $parent, string $name): DOMElement
    {
        $node = $this->dom->createElement($name);
        $parent->appendChild($node);
        return $node;
    }

    private function required(DOMElement $parent, string $name, $value): void
    {
        if ($value === null || $value === '') throw new InvalidArgumentException("Campo obrigatório ausente: {$name}.");
        $this->dom->addChild($parent, $name, (string) $value, true);
    }

    private function optional(DOMElement $parent, string $name, $value): void
    {
        if ($value !== null && $value !== '') $this->dom->addChild($parent, $name, (string) $value);
    }

    private function items($value, int $max, string $name, bool $required = true): array
    {
        $items = $value === null ? [] : (is_array($value) ? $value : [$value]);
        if ($required && !$items) throw new InvalidArgumentException("Grupo repetível vazio: {$name}.");
        if (count($items) > $max) throw new InvalidArgumentException("{$name} excede o máximo de {$max} ocorrências.");
        return $items;
    }
}
