<?php

namespace Hadder\NfseNacional;

/**
 * Class for RPS construction and validation of data
 *
 */

use DOMElement;
use DOMException;
use DOMNode;
use Hadder\NfseNacional\Dps\IbsCbsLayout;
use Hadder\NfseNacional\Dps\IbsCbsSerializer;
use NFePHP\Common\DOMImproved as Dom;
use stdClass;


class Dps implements DpsInterface
{
    /**
     * @var stdClass
     */
    public $std;
    /**
     * @var DOMNode
     */
    protected $dps;
    /**
     * @var DOMNode
     */
    protected $evento;
    /**
     * @var string
     */
    protected $jsonschema;
    /**
     * @var Dom
     */
    protected $dom;
    private string $dpsId;
    private string $preId;
    private string $layoutProfile;

    /**
     * Constructor
     * @param stdClass|null $std
     * @throws DOMException
     */
    public function __construct(?stdClass $std = null, string $layoutProfile = IbsCbsLayout::CURRENT)
    {
        IbsCbsLayout::assertSupported($layoutProfile);
        $this->layoutProfile = $layoutProfile;
        $this->init($std);
        $this->dom = new Dom('1.0', 'UTF-8');
        $this->dom->preserveWhiteSpace = false;
        $this->dom->formatOutput = false;
    }

    /**
     *
     * @param stdClass|null $dps
     */
    private function init(?stdClass $dps = null)
    {
        if (!empty($dps)) {
            $this->std = $this->propertiesToLower($dps);
            if (empty($this->std->version)) {
                $this->std->version = IbsCbsLayout::VERSIONS[$this->layoutProfile];
            }
        }
    }

    public function render(?stdClass $std = null)
    {
        if ($this->dom->hasChildNodes()) {
            $this->dom = new Dom('1.0', 'UTF-8');
            $this->dom->preserveWhiteSpace = false;
            $this->dom->formatOutput = false;
        }

        $this->init($std);
        $this->assertRequiredGroups();
        $this->dps = $this->dom->createElement('DPS');
        $this->dps->setAttribute('versao', $this->std->version);
        $this->dps->setAttribute('xmlns', 'http://www.sped.fazenda.gov.br/nfse');

        $infdps_inner = $this->dom->createElement('infDPS');
        $infdps_inner->setAttribute('Id', $this->generateId());

        $this->dom->addChild(
            $infdps_inner,
            'tpAmb',
            $this->std->infdps->tpamb,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'dhEmi',
            $this->std->infdps->dhemi,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'verAplic',
            $this->std->infdps->veraplic,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'serie',
            $this->std->infdps->serie,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'nDPS',
            $this->std->infdps->ndps,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'dCompet',
            $this->std->infdps->dcompet,
            true
        );
        $this->dom->addChild(
            $infdps_inner,
            'tpEmit',
            $this->std->infdps->tpemit,
            true
        );
        if (isset($this->std->infdps->cmotivoemisti)) {
            $this->dom->addChild(
                $infdps_inner,
                'cMotivoEmisTI',
                $this->std->infdps->cmotivoemisti
            );
        }

        // No perfil NT-009, finNFSe fica entre cMotivoEmisTI e chNFSeRej
        $ibsCbsSerializer = new IbsCbsSerializer($this->dom, $this->layoutProfile);
        $ibsCbsSerializer->renderHeader($infdps_inner, $this->std->infdps);

        if (isset($this->std->infdps->chnfserej)) {
            $this->dom->addChild(
                $infdps_inner,
                'chNFSeRej',
                $this->std->infdps->chnfserej
            );
        }
        $this->dom->addChild(
            $infdps_inner,
            'cLocEmi',
            $this->std->infdps->clocemi,
            true
        );

        if (isset($this->std->infdps->subst)) {
            $subst_inner = $this->dom->createElement('subst');
            $infdps_inner->appendChild($subst_inner);
            $this->dom->addChild(
                $subst_inner,
                'chSubstda',
                $this->std->infdps->subst->chsubstda,
                true
            );
            $this->dom->addChild(
                $subst_inner,
                'cMotivo',
                $this->std->infdps->subst->cmotivo,
                true
            );
            if (isset($this->std->infdps->subst->xmotivo)) {
                $this->dom->addChild(
                    $subst_inner,
                    'xMotivo',
                    $this->std->infdps->subst->xmotivo,
                    true
                );
            }
        }

        if (isset($this->std->infdps->prest)) {
            $prest_inner = $this->dom->createElement('prest');
            $infdps_inner->appendChild($prest_inner);
            if (isset($this->std->infdps->prest->cnpj)) {
                $this->dom->addChild(
                    $prest_inner,
                    'CNPJ',
                    $this->std->infdps->prest->cnpj,
                    true
                );
            }
            if (isset($this->std->infdps->prest->cpf)) {
                $this->dom->addChild(
                    $prest_inner,
                    'CPF',
                    $this->std->infdps->prest->cpf,
                    true
                );
            }
            if (isset($this->std->infdps->prest->nif)) {
                $this->dom->addChild(
                    $prest_inner,
                    'NIF',
                    $this->std->infdps->prest->nif,
                    true
                );
            }
            if (isset($this->std->infdps->prest->cnaonif)) {
                $this->dom->addChild(
                    $prest_inner,
                    'cNaoNIF',
                    $this->std->infdps->prest->cnaonif,
                    true
                );
            }
            if (isset($this->std->infdps->prest->caepf)) {
                $this->dom->addChild(
                    $prest_inner,
                    'CAEPF',
                    $this->std->infdps->prest->caepf,
                    true
                );
            }
            if (isset($this->std->infdps->prest->im)) {
                $this->dom->addChild(
                    $prest_inner,
                    'IM',
                    $this->std->infdps->prest->im,
                    true
                );
            }
            if (isset($this->std->infdps->prest->xnome)) {
                $this->dom->addChild(
                    $prest_inner,
                    'xNome',
                    $this->std->infdps->prest->xnome,
                    true
                );
            }
            if (isset($this->std->infdps->prest->end)) {
                $end_inner = $this->dom->createElement('end');
                $prest_inner->appendChild($end_inner);
                if (isset($this->std->infdps->prest->end->endnac)) {
                    $endnac_inner = $this->dom->createElement('endNac');
                    $end_inner->appendChild($endnac_inner);
                    $this->dom->addChild(
                        $endnac_inner,
                        'cMun',
                        $this->std->infdps->prest->end->endnac->cmun,
                        true
                    );
                    $this->dom->addChild(
                        $endnac_inner,
                        'CEP',
                        $this->std->infdps->prest->end->endnac->cep,
                        true
                    );
                } elseif (isset($this->std->infdps->prest->end->endext)) {
                    $endext_inner = $this->dom->createElement('endExt');
                    $end_inner->appendChild($endext_inner);
                    $this->dom->addChild(
                        $endext_inner,
                        'cPais',
                        $this->std->infdps->prest->end->endext->cpais,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'cEndPost',
                        $this->std->infdps->prest->end->endext->cendpost,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'xCidade',
                        $this->std->infdps->prest->end->endext->xcidade,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'xEstProvReg',
                        $this->std->infdps->prest->end->endext->xestprovreg,
                        true
                    );
                }
                $this->dom->addChild(
                    $end_inner,
                    'xLgr',
                    $this->std->infdps->prest->end->xlgr,
                    true
                );
                $this->dom->addChild(
                    $end_inner,
                    'nro',
                    $this->std->infdps->prest->end->nro,
                    true
                );
                if (isset($this->std->infdps->prest->end->xcpl)) {
                    $this->dom->addChild(
                        $end_inner,
                        'xCpl',
                        $this->std->infdps->prest->end->xcpl
                    );
                }
                $this->dom->addChild(
                    $end_inner,
                    'xBairro',
                    $this->std->infdps->prest->end->xbairro,
                    true
                );
            }
            if (isset($this->std->infdps->prest->fone)) {
                $this->dom->addChild(
                    $prest_inner,
                    'fone',
                    $this->std->infdps->prest->fone
                );
            }
            if (isset($this->std->infdps->prest->email)) {
                $this->dom->addChild(
                    $prest_inner,
                    'email',
                    $this->std->infdps->prest->email
                );
            }

            $regtrib_inner = $this->dom->createElement('regTrib');
            $prest_inner->appendChild($regtrib_inner);
            $this->dom->addChild(
                $regtrib_inner,
                'opSimpNac',
                $this->std->infdps->prest->regtrib->opsimpnac,
                true
            );
            if (isset($this->std->infdps->prest->regtrib->regaptribsn)) {
                $this->dom->addChild(
                    $regtrib_inner,
                    'regApTribSN',
                    $this->std->infdps->prest->regtrib->regaptribsn
                );
            }
            $this->dom->addChild(
                $regtrib_inner,
                'regEspTrib',
                $this->std->infdps->prest->regtrib->regesptrib,
                true
            );
        }
        if (isset($this->std->infdps->toma)) {
            $toma_inner = $this->dom->createElement('toma');
            $infdps_inner->appendChild($toma_inner);
            if (isset($this->std->infdps->toma->cnpj)) {
                $this->dom->addChild(
                    $toma_inner,
                    'CNPJ',
                    $this->std->infdps->toma->cnpj,
                    true
                );
            }
            if (isset($this->std->infdps->toma->cpf)) {
                $this->dom->addChild(
                    $toma_inner,
                    'CPF',
                    $this->std->infdps->toma->cpf,
                    true
                );
            }
            if (isset($this->std->infdps->toma->nif)) {
                $this->dom->addChild(
                    $toma_inner,
                    'NIF',
                    $this->std->infdps->toma->nif,
                    true
                );
            }
            if (isset($this->std->infdps->toma->cnaonif)) {
                $this->dom->addChild(
                    $toma_inner,
                    'cNaoNIF',
                    $this->std->infdps->toma->cnaonif,
                    true
                );
            }
            if (isset($this->std->infdps->toma->caepf)) {
                $this->dom->addChild(
                    $toma_inner,
                    'CAEPF',
                    $this->std->infdps->toma->caepf,
                    true
                );
            }
            if (isset($this->std->infdps->toma->im)) {
                $this->dom->addChild(
                    $toma_inner,
                    'IM',
                    $this->std->infdps->toma->im,
                    true
                );
            }
            $this->dom->addChild(
                $toma_inner,
                'xNome',
                $this->std->infdps->toma->xnome,
                true
            );
            if (isset($this->std->infdps->toma->end)) {
                $end_inner = $this->dom->createElement('end');
                $toma_inner->appendChild($end_inner);
                if (isset($this->std->infdps->toma->end->endnac)) {
                    $endnac_inner = $this->dom->createElement('endNac');
                    $end_inner->appendChild($endnac_inner);
                    $this->dom->addChild(
                        $endnac_inner,
                        'cMun',
                        $this->std->infdps->toma->end->endnac->cmun,
                        true
                    );
                    $this->dom->addChild(
                        $endnac_inner,
                        'CEP',
                        $this->std->infdps->toma->end->endnac->cep,
                        true
                    );
                } elseif (isset($this->std->infdps->toma->end->endext)) {
                    $endext_inner = $this->dom->createElement('endExt');
                    $end_inner->appendChild($endext_inner);
                    $this->dom->addChild(
                        $endext_inner,
                        'cPais',
                        $this->std->infdps->toma->end->endext->cpais,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'cEndPost',
                        $this->std->infdps->toma->end->endext->cendpost,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'xCidade',
                        $this->std->infdps->toma->end->endext->xcidade,
                        true
                    );
                    $this->dom->addChild(
                        $endext_inner,
                        'xEstProvReg',
                        $this->std->infdps->toma->end->endext->xestprovreg,
                        true
                    );
                }
                $this->dom->addChild(
                    $end_inner,
                    'xLgr',
                    $this->std->infdps->toma->end->xlgr,
                    true
                );
                $this->dom->addChild(
                    $end_inner,
                    'nro',
                    $this->std->infdps->toma->end->nro,
                    true
                );
                if (isset($this->std->infdps->toma->end->xcpl)) {
                    $this->dom->addChild(
                        $end_inner,
                        'xCpl',
                        $this->std->infdps->toma->end->xcpl,
                        false
                    );
                }
                $this->dom->addChild(
                    $end_inner,
                    'xBairro',
                    $this->std->infdps->toma->end->xbairro,
                    true
                );
            }
            if (isset($this->std->infdps->toma->fone)) {
                $this->dom->addChild(
                    $toma_inner,
                    'fone',
                    $this->std->infdps->toma->fone
                );
            }
            if (isset($this->std->infdps->toma->email)) {
                $this->dom->addChild(
                    $toma_inner,
                    'email',
                    $this->std->infdps->toma->email
                );
            }
        }

        $ibsCbsSerializer->renderDestination($infdps_inner, $this->std->infdps);

        if (isset($this->std->infdps->interm)) {
            $interm_inner = $this->dom->createElement('interm');
            $infdps_inner->appendChild($interm_inner);
            $this->renderParty($interm_inner, $this->std->infdps->interm, 'interm');
        }

        $serv_inner = $this->dom->createElement('serv');
        $infdps_inner->appendChild($serv_inner);

        $locprest_inner = $this->dom->createElement('locPrest');
        $serv_inner->appendChild($locprest_inner);
        // locPrest é uma escolha: município (cLocPrestacao) ou, para serviço prestado no exterior, país
        $locPrest = $this->std->infdps->serv->locprest;
        if (isset($locPrest->clocprestacao) && isset($locPrest->cpaisprestacao)) {
            throw new \InvalidArgumentException('locPrest aceita cLocPrestacao ou cPaisPrestacao, não os dois.');
        }
        if (isset($locPrest->cpaisprestacao)) {
            $this->dom->addChild($locprest_inner, 'cPaisPrestacao', $locPrest->cpaisprestacao, true);
        } else {
            $this->dom->addChild($locprest_inner, 'cLocPrestacao', $locPrest->clocprestacao ?? null, true);
        }

        $cserv_inner = $this->dom->createElement('cServ');
        $serv_inner->appendChild($cserv_inner);

        $cTribNac = $this->std->infdps->serv->cserv->ctribnac ?? null;
        if (!is_string($cTribNac) || !preg_match('/^[0-9]{6}$/', $cTribNac)) {
            throw new \InvalidArgumentException('cTribNac deve conter exatamente seis dígitos.');
        }

        $this->dom->addChild(
            $cserv_inner,
            'cTribNac',
            $cTribNac,
            true
        );
        if (isset($this->std->infdps->serv->cserv->ctribmun)) {
            $this->dom->addChild(
                $cserv_inner,
                'cTribMun',
                $this->std->infdps->serv->cserv->ctribmun,
                true
            );
        }
        // No perfil NT-009, xDescServ passa a ser o último elemento de cServ
        $descriptionLast = $this->layoutProfile === IbsCbsLayout::NT009_V104;
        if (!$descriptionLast) {
            $this->dom->addChild(
                $cserv_inner,
                'xDescServ',
                $this->std->infdps->serv->cserv->xdescserv,
                true
            );
        }
        if (isset($this->std->infdps->serv->cserv->cnbs)) {
            $this->dom->addChild(
                $cserv_inner,
                'cNBS',
                $this->std->infdps->serv->cserv->cnbs,
                true
            );
        }
        if (isset($this->std->infdps->serv->cserv->cintcontrib)) {
            $this->dom->addChild(
                $cserv_inner,
                'cIntContrib',
                $this->std->infdps->serv->cserv->cintcontrib,
                true
            );
        }
        if ($descriptionLast) {
            $this->dom->addChild(
                $cserv_inner,
                'xDescServ',
                $this->std->infdps->serv->cserv->xdescserv,
                true
            );
        }

        //grupo comExt
        if (isset($this->std->infdps->serv->comext)) {
            $comext_inner = $this->dom->createElement('comExt');
            $serv_inner->appendChild($comext_inner);
            $this->renderComExt($comext_inner, $this->std->infdps->serv->comext);
        }

        if (isset($this->std->infdps->serv->obra)) {
            $obra_inner = $this->dom->createElement('obra');
            $serv_inner->appendChild($obra_inner);
            $this->renderObra($obra_inner, $this->std->infdps->serv->obra);
        }

        //TODO Fazer grupo lsadppu
        if (isset($this->std->infdps->serv->atvevento)) {
            $atvEvento_inner = $this->dom->createElement('atvEvento');
            $serv_inner->appendChild($atvEvento_inner);
            $this->renderAtvEvento($atvEvento_inner, $this->std->infdps->serv->atvevento);
        }

        //TODO Fazer grupo explRod


        // Grupo de informações complementares disponível para todos os serviços prestados
        if (isset($this->std->infdps->serv->infocompl->iddoctec)) {
            if (!isset($infocompl_inner)) {
                $infocompl_inner = $this->dom->createElement('infoCompl');
                $serv_inner->appendChild($infocompl_inner);
            }
            $this->dom->addChild(
                $infocompl_inner,
                'idDocTec',
                $this->std->infdps->serv->infocompl->iddoctec,
                true
            );
        }
        if (isset($this->std->infdps->serv->infocompl->docref)) {
            if (!isset($infocompl_inner)) {
                $infocompl_inner = $this->dom->createElement('infoCompl');
                $serv_inner->appendChild($infocompl_inner);
            }
            $this->dom->addChild(
                $infocompl_inner,
                'docRef',
                $this->std->infdps->serv->infocompl->docref,
                true
            );
        }
        if (isset($this->std->infdps->serv->infocompl->xped)) {
            if (!isset($infocompl_inner)) {
                $infocompl_inner = $this->dom->createElement('infoCompl');
                $serv_inner->appendChild($infocompl_inner);
            }
            $this->dom->addChild(
                $infocompl_inner,
                'xPed',
                $this->std->infdps->serv->infocompl->xped,
                true
            );
        }
        if (isset($this->std->infdps->serv->infocompl->gitemped->xitemped)) {
            if (!isset($infocompl_inner)) {
                $infocompl_inner = $this->dom->createElement('infoCompl');
                $serv_inner->appendChild($infocompl_inner);
            }
            $gItemPed_inner = $this->dom->createElement('gItemPed');
            $infocompl_inner->appendChild($gItemPed_inner);
            $items = $this->std->infdps->serv->infocompl->gitemped->xitemped;
            $items = is_array($items) ? $items : [$items];
            if (count($items) > 99) {
                throw new \InvalidArgumentException('gItemPed aceita no máximo 99 xItemPed.');
            }
            foreach ($items as $item) {
                $this->dom->addChild($gItemPed_inner, 'xItemPed', (string) $item, true);
            }
        }
        if (isset($this->std->infdps->serv->infocompl->xinfcomp)) {
            if (!isset($infocompl_inner)) {
                $infocompl_inner = $this->dom->createElement('infoCompl');
                $serv_inner->appendChild($infocompl_inner);
            }
            $this->dom->addChild(
                $infocompl_inner,
                'xInfComp',
                $this->std->infdps->serv->infocompl->xinfcomp,
                true
            );
        }

        $valores_inner = $this->dom->createElement('valores');
        $infdps_inner->appendChild($valores_inner);
        $vservprest_inner = $this->dom->createElement('vServPrest');
        $valores_inner->appendChild($vservprest_inner);

        if (isset($this->std->infdps->valores->vservprest->vreceb)) {
            $this->dom->addChild(
                $vservprest_inner,
                'vReceb',
                $this->std->infdps->valores->vservprest->vreceb
            );
        }
        $this->dom->addChild(
            $vservprest_inner,
            'vServ',
            $this->std->infdps->valores->vservprest->vserv,
            true
        );

        //TODO Fazer grupo vDescCondIncond
		// Grupo vDescCondIncond (dentro de <valores>)
		$vDescIncond = $this->std->infdps->valores->vdesccondincond->vdescincond ?? null;
		$vDescCond   = $this->std->infdps->valores->vdesccondincond->vdesccond   ?? null;

		// regra: considera vazio se null, string vazia, ou "0.00" (ajuste se quiser manter 0.00)
		$temDescIncond = ($vDescIncond !== null && $vDescIncond !== '' && $vDescIncond !== '0.00');
		$temDescCond   = ($vDescCond   !== null && $vDescCond   !== '' && $vDescCond   !== '0.00');

		if ($temDescIncond || $temDescCond) {
			$descontos_inner = $this->dom->createElement('vDescCondIncond');
			$valores_inner->appendChild($descontos_inner);

			$this->dom->addChild($descontos_inner, 'vDescIncond', $vDescIncond, false);
			$this->dom->addChild($descontos_inner, 'vDescCond',   $vDescCond,   false);
		}

        $ibsCbsSerializer->renderValueAdjustment($valores_inner, $this->std->infdps);


        //TODO Fazer grupo vDedRed

        $trib_inner = $this->dom->createElement('trib');
        $valores_inner->appendChild($trib_inner);

        $tribmun_inner = $this->dom->createElement('tribMun');
        $trib_inner->appendChild($tribmun_inner);

        $this->dom->addChild(
            $tribmun_inner,
            'tribISSQN',
            $this->std->infdps->valores->trib->tribmun->tribissqn,
            true
        );

        $tribMun = $this->std->infdps->valores->trib->tribmun;
        if (isset($tribMun->exigsusp)) {
            if ((string) ($tribMun->tribissqn ?? '') !== '1') {
                throw new \InvalidArgumentException('exigSusp somente pode ser informado quando tribISSQN=1.');
            }
            $suspension = $tribMun->exigsusp;
            if (!is_object($suspension) || !isset($suspension->tpsusp, $suspension->nprocesso)) {
                throw new \InvalidArgumentException('exigSusp exige tpSusp e nProcesso.');
            }
            if (!in_array((string) $suspension->tpsusp, ['1', '2'], true)) {
                throw new \InvalidArgumentException('exigSusp/tpSusp deve ser 1 (judicial) ou 2 (administrativo).');
            }
            if (!preg_match('/^[0-9]{30}$/', (string) $suspension->nprocesso)) {
                throw new \InvalidArgumentException('exigSusp/nProcesso deve conter exatamente 30 dígitos.');
            }
            $exigSusp_inner = $this->dom->createElement('exigSusp');
            $tribmun_inner->appendChild($exigSusp_inner);
            $this->dom->addChild($exigSusp_inner, 'tpSusp', $suspension->tpsusp, true);
            $this->dom->addChild($exigSusp_inner, 'nProcesso', $suspension->nprocesso, true);
        }

        if (isset($this->std->infdps->valores->trib->tribmun->tribissqn) && $this->std->infdps->valores->trib->tribmun->tribissqn == 
                2 && isset($this->std->infdps->valores->trib->tribmun->tpimunidade)) {
            $this->dom->addChild(
                $tribmun_inner,
                'tpImunidade',
                $this->std->infdps->valores->trib->tribmun->tpimunidade,
                true
            );
        }

        if (
            isset($tribMun->tribissqn)
            && (string) $tribMun->tribissqn === '3'
            && isset($tribMun->cpaisresult)
        ) {
            $this->dom->addChild(
                $tribmun_inner,
                'cPaisResult',
                $tribMun->cpaisresult
            );
        }

        if (isset($tribMun->bm)) {
            $bm_inner = $this->dom->createElement('BM');
            $tribmun_inner->appendChild($bm_inner);
            $this->renderBeneficioMunicipal($bm_inner, $tribMun->bm);
        }

        if (isset($this->std->infdps->valores->trib->tribmun->tpretissqn)) {
            $this->dom->addChild(
                $tribmun_inner,
                'tpRetISSQN',
                $this->std->infdps->valores->trib->tribmun->tpretissqn,
                true
            );
        }

        if (isset($this->std->infdps->valores->trib->tribmun->paliq)) {
            $this->dom->addChild(
                $tribmun_inner,
                'pAliq',
                $this->std->infdps->valores->trib->tribmun->paliq,
                true
            );
        }


        if (isset($this->std->infdps->valores->trib->tribfed)) {
            $tribfed_inner = $this->dom->createElement('tribFed');
            $trib_inner->appendChild($tribfed_inner);
            if (isset($this->std->infdps->valores->trib->tribfed->piscofins)) {
                $piscofins_inner = $this->dom->createElement('piscofins');
                $tribfed_inner->appendChild($piscofins_inner);

                $this->dom->addChild(
                    $piscofins_inner,
                    'CST',
                    $this->std->infdps->valores->trib->tribfed->piscofins->cst,
                    true
                );
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->vbcpiscofins)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'vBCPisCofins',
                        $this->std->infdps->valores->trib->tribfed->piscofins->vbcpiscofins
                    );
                }
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->paliqpis)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'pAliqPis',
                        $this->std->infdps->valores->trib->tribfed->piscofins->paliqpis
                    );
                }
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->paliqcofins)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'pAliqCofins',
                        $this->std->infdps->valores->trib->tribfed->piscofins->paliqcofins
                    );
                }
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->vpis)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'vPis',
                        $this->std->infdps->valores->trib->tribfed->piscofins->vpis
                    );
                }
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->vcofins)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'vCofins',
                        $this->std->infdps->valores->trib->tribfed->piscofins->vcofins
                    );
                }
                if (isset($this->std->infdps->valores->trib->tribfed->piscofins->tpretpiscofins)) {
                    $this->dom->addChild(
                        $piscofins_inner,
                        'tpRetPisCofins',
                        $this->std->infdps->valores->trib->tribfed->piscofins->tpretpiscofins
                    );
                }
            }
            if (isset($this->std->infdps->valores->trib->tribfed->vretcp)) {
                $this->dom->addChild(
                    $tribfed_inner,
                    'vRetCP',
                    $this->std->infdps->valores->trib->tribfed->vretcp
                );
            }
            if (isset($this->std->infdps->valores->trib->tribfed->vretirrf)) {
                $this->dom->addChild(
                    $tribfed_inner,
                    'vRetIRRF',
                    $this->std->infdps->valores->trib->tribfed->vretirrf
                );
            }
            if (isset($this->std->infdps->valores->trib->tribfed->vretcsll)) {
                $this->dom->addChild(
                    $tribfed_inner,
                    'vRetCSLL',
                    $this->std->infdps->valores->trib->tribfed->vretcsll
                );
            }
        }

        $tottrib_inner = $this->dom->createElement('totTrib');
        $trib_inner->appendChild($tottrib_inner);

        if (isset($this->std->infdps->valores->trib->tottrib->vtottrib)) {
            $vtottrib_inner = $this->dom->createElement('vTotTrib');
            $tottrib_inner->appendChild($vtottrib_inner);
            if (isset($this->std->infdps->valores->trib->tottrib->vtottrib->vtottribfed)) {
                $this->dom->addChild(
                    $vtottrib_inner,
                    'vTotTribFed',
                    $this->std->infdps->valores->trib->tottrib->vtottrib->vtottribfed
                );
            }
            if (isset($this->std->infdps->valores->trib->tottrib->vtottrib->vtottribest)) {
                $this->dom->addChild(
                    $vtottrib_inner,
                    'vTotTribEst',
                    $this->std->infdps->valores->trib->tottrib->vtottrib->vtottribest
                );
            }
            if (isset($this->std->infdps->valores->trib->tottrib->vtottrib->vtottribmun)) {
                $this->dom->addChild(
                    $vtottrib_inner,
                    'vTotTribMun',
                    $this->std->infdps->valores->trib->tottrib->vtottrib->vtottribmun
                );
            }
        }
        if (isset($this->std->infdps->valores->trib->tottrib->ptottrib)) {
            $ptottrib_inner = $this->dom->createElement('pTotTrib');
            $tottrib_inner->appendChild($ptottrib_inner);

            if (isset($this->std->infdps->valores->trib->tottrib->ptottrib->ptottribfed)) {
                $this->dom->addChild(
                    $ptottrib_inner,
                    'pTotTribFed',
                    $this->std->infdps->valores->trib->tottrib->ptottrib->ptottribfed
                );
            }
            if (isset($this->std->infdps->valores->trib->tottrib->ptottrib->ptottribest)) {
                $this->dom->addChild(
                    $ptottrib_inner,
                    'pTotTribEst',
                    $this->std->infdps->valores->trib->tottrib->ptottrib->ptottribest
                );
            }
            if (isset($this->std->infdps->valores->trib->tottrib->ptottrib->ptottribmun)) {
                $this->dom->addChild(
                    $ptottrib_inner,
                    'pTotTribMun',
                    $this->std->infdps->valores->trib->tottrib->ptottrib->ptottribmun
                );
            }
        }

        if (isset($this->std->infdps->valores->trib->tottrib->indtottrib)) {
            $this->dom->addChild(
                $tottrib_inner,
                'indTotTrib',
                $this->std->infdps->valores->trib->tottrib->indtottrib
            );
        }
        if (isset($this->std->infdps->valores->trib->tottrib->ptottribsn)) {
            $this->dom->addChild(
                $tottrib_inner,
                'pTotTribSN',
                $this->std->infdps->valores->trib->tottrib->ptottribsn
            );
        }

        //Grupos de IBS/CBS
//        if (isset($this->std->infdps->ibscbs)) {
//            $ibscbs_inner = $this->dom->createElement('IBSCBS');
//            $infdps_inner->appendChild($ibscbs_inner);
//
//            $this->dom->addChild(
//                $ibscbs_inner,
//                'finNFSe',
//                $this->std->infdps->ibscbs->finnfse,
//                true
//            );
//            $this->dom->addChild(
//                $ibscbs_inner,
//                'indFinal',
//                $this->std->infdps->ibscbs->indfinal,
//                true
//            );
//            $this->dom->addChild(
//                $ibscbs_inner,
//                'cIndOp',
//                $this->std->infdps->ibscbs->cindop,
//                true
//            );
//            if (isset($this->std->infdps->ibscbs->tpoper)) {
//                $this->dom->addChild(
//                    $ibscbs_inner,
//                    'tpOper',
//                    $this->std->infdps->ibscbs->tpoper
//                );
//            }
//
//            //TODO Fazer grupo gRefNFSe
//
//            if (isset($this->std->infdps->ibscbs->tpentegov)) {
//                $this->dom->addChild(
//                    $ibscbs_inner,
//                    'tpEnteGov',
//                    $this->std->infdps->ibscbs->tpentegov
//                );
//            }
//            $this->dom->addChild(
//                $ibscbs_inner,
//                'indDest',
//                $this->std->infdps->ibscbs->inddest,
//                true
//            );
//            if (isset($this->std->infdps->ibscbs->dest)) {
//                $ibscbs_dest_inner = $this->dom->createElement('dest');
//                $ibscbs_inner->appendChild($ibscbs_dest_inner);
//                if (isset($this->std->infdps->ibscbs->dest->cnpj)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'CNPJ',
//                        $this->std->infdps->ibscbs->dest->cnpj,
//                        true
//                    );
//                }
//                if (isset($this->std->infdps->ibscbs->dest->cpf)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'CPF',
//                        $this->std->infdps->ibscbs->dest->cpf,
//                        true
//                    );
//                }
//                if (isset($this->std->infdps->ibscbs->dest->nif)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'NIF',
//                        $this->std->infdps->ibscbs->dest->nif,
//                        true
//                    );
//                }
//                if (isset($this->std->infdps->ibscbs->dest->cnaonif)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'cNaoNIF',
//                        $this->std->infdps->ibscbs->dest->cnaonif,
//                        true
//                    );
//                }
//                $this->dom->addChild(
//                    $ibscbs_dest_inner,
//                    'xNome',
//                    $this->std->infdps->ibscbs->dest->xnome,
//                    true
//                );
//                $this->dom->addChild(
//                    $ibscbs_dest_inner,
//                    'fone',
//                    $this->std->infdps->ibscbs->dest->fone
//                );
//                $this->dom->addChild(
//                    $ibscbs_dest_inner,
//                    'email',
//                    $this->std->infdps->ibscbs->dest->email
//                );
//
//                if (isset($this->std->infdps->ibscbs->dest->end)) {
//                    $ibscbs_dest_end_inner = $this->dom->createElement('end');
//                    $ibscbs_dest_inner->appendChild($ibscbs_dest_end_inner);
//
//                    if (isset($this->std->infdps->ibscbs->dest->end->endnac)) {
//                        $ibscbs_endnac_inner = $this->dom->createElement('endNac');
//                        $ibscbs_dest_end_inner->appendChild($ibscbs_endnac_inner);
//                        $this->dom->addChild(
//                            $ibscbs_endnac_inner,
//                            'cMun',
//                            $this->std->infdps->ibscbs->dest->end->endnac->cmun,
//                            true
//                        );
//                        $this->dom->addChild(
//                            $ibscbs_endnac_inner,
//                            'CEP',
//                            $this->std->infdps->ibscbs->dest->end->endnac->cep,
//                            true
//                        );
//                    } elseif (isset($this->std->infdps->ibscbs->dest->end->endext)) {
//                        $ibscbs_endext_inner = $this->dom->createElement('endExt');
//                        $ibscbs_dest_end_inner->appendChild($ibscbs_endext_inner);
//                        $this->dom->addChild(
//                            $ibscbs_endext_inner,
//                            'cPais',
//                            $this->std->infdps->ibscbs->dest->end->endext->cpais,
//                            true
//                        );
//                        $this->dom->addChild(
//                            $ibscbs_endext_inner,
//                            'cEndPost',
//                            $this->std->infdps->ibscbs->dest->end->endext->cendpost,
//                            true
//                        );
//                        $this->dom->addChild(
//                            $ibscbs_endext_inner,
//                            'xCidade',
//                            $this->std->infdps->ibscbs->dest->end->endext->xcidade,
//                            true
//                        );
//                        $this->dom->addChild(
//                            $ibscbs_endext_inner,
//                            'xEstProvReg',
//                            $this->std->infdps->ibscbs->dest->end->endext->xestprovreg,
//                            true
//                        );
//                    }
//                    $this->dom->addChild(
//                        $ibscbs_dest_end_inner,
//                        'xLgr',
//                        $this->std->infdps->ibscbs->dest->end->xlgr,
//                        true
//                    );
//                    $this->dom->addChild(
//                        $ibscbs_dest_end_inner,
//                        'nro',
//                        $this->std->infdps->ibscbs->dest->end->nro,
//                        true
//                    );
//                    if (isset($this->std->infdps->ibscbs->dest->end->xcpl)) {
//                        $this->dom->addChild(
//                            $ibscbs_dest_end_inner,
//                            'xCpl',
//                            $this->std->infdps->ibscbs->dest->end->xcpl,
//                        );
//                    }
//                    $this->dom->addChild(
//                        $ibscbs_dest_end_inner,
//                        'xBairro',
//                        $this->std->infdps->ibscbs->dest->end->xbairro,
//                        true
//                    );
//                }
//                if (isset($this->std->ibscbs->dest->fone)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'fone',
//                        $this->std->ibscbs->dest->fone
//                    );
//                }
//                if (isset($this->std->ibscbs->dest->email)) {
//                    $this->dom->addChild(
//                        $ibscbs_dest_inner,
//                        'email',
//                        $this->std->ibscbs->dest->email
//                    );
//                }
//            }
//
//            //TODO Fazer grupo imovel
//
//            if (isset($this->std->infdps->ibscbs->valores)) {
//                $ibscbs_valores_inner = $this->dom->createElement('valores');
//                $ibscbs_inner->appendChild($ibscbs_valores_inner);
//
//                $ibscbs_valores_trib_inner = $this->dom->createElement('trib');
//                $ibscbs_valores_inner->appendChild($ibscbs_valores_trib_inner);
//
//                $ibscbs_valores_trib_gibscbs_inner = $this->dom->createElement('gIBSCBS');
//                $ibscbs_valores_trib_inner->appendChild($ibscbs_valores_trib_gibscbs_inner);
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gibscbs_inner,
//                    'CST',
//                    $this->std->infdps->ibscbs->valores->trib->gibscbs->cst,
//                    true
//                );
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gibscbs_inner,
//                    'cClassTrib',
//                    $this->std->infdps->ibscbs->valores->trib->gibscbs->cclasstrib,
//                    true
//                );
//                if (isset($this->std->infdps->ibscbs->valores->trib->gibscbs->ccredpres)) {
//                    $this->dom->addChild(
//                        $ibscbs_valores_trib_gibscbs_inner,
//                        'cCredPres',
//                        $this->std->infdps->ibscbs->valores->trib->gibscbs->ccredpres
//                    );
//                }
//
//                $ibscbs_valores_trib_gtribregular_inner = $this->dom->createElement('gTribRegular');
//                $ibscbs_valores_trib_inner->appendChild($ibscbs_valores_trib_gtribregular_inner);
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gtribregular_inner,
//                    'CSTReg',
//                    $this->std->infdps->ibscbs->valores->trib->gtribregular->cstreg,
//                    true
//                );
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gtribregular_inner,
//                    'cClassTribReg',
//                    $this->std->infdps->ibscbs->valores->trib->gtribregular->cclasstribreg,
//                    true
//                );
//
//                $ibscbs_valores_trib_gdif_inner = $this->dom->createElement('gDif');
//                $ibscbs_valores_trib_inner->appendChild($ibscbs_valores_trib_gdif_inner);
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gdif_inner,
//                    'pDifUF',
//                    $this->std->infdps->ibscbs->valores->trib->gdif->pdifuf,
//                    true
//                );
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gdif_inner,
//                    'pDifMun',
//                    $this->std->infdps->ibscbs->valores->trib->gdif->pdifmun,
//                    true
//                );
//                $this->dom->addChild(
//                    $ibscbs_valores_trib_gdif_inner,
//                    'pDifCBS',
//                    $this->std->infdps->ibscbs->valores->trib->gdif->pdifcbs,
//                    true
//                );
//
//                //TODO Fazer grupo gReeRepRes
//
//
//            }
//
//        }

        $ibsCbsSerializer->render($infdps_inner, $this->std->infdps);

        $dps = $this->dom->createElement('DPS');
        $dps->setAttribute('versao', $this->std->version);
        $dps->setAttribute('xmlns', 'http://www.sped.fazenda.gov.br/nfse');
        $this->dps->appendChild($infdps_inner);
        $this->dom->appendChild($this->dps);
        return $this->dom->saveXML();
    }

    public function renderEvento(?stdClass $std = null)
    {
        if ($this->dom->hasChildNodes()) {
            $this->dom = new Dom('1.0', 'UTF-8');
            $this->dom->preserveWhiteSpace = false;
            $this->dom->formatOutput = false;
        }

        $this->init($std);
        $inf = $this->std->infpedreg ?? null;
        if (!$inf instanceof stdClass) {
            throw new \InvalidArgumentException('infPedReg é obrigatório para registrar evento.');
        }
        foreach (['tpamb', 'veraplic', 'dhevento', 'chnfse'] as $field) {
            if (!isset($inf->{$field}) || trim((string) $inf->{$field}) === '') {
                throw new \InvalidArgumentException("infPedReg.{$field} é obrigatório.");
            }
        }
        if ((isset($inf->cnpjautor) ? 1 : 0) + (isset($inf->cpfautor) ? 1 : 0) !== 1) {
            throw new \InvalidArgumentException('Informe exatamente CNPJAutor ou CPFAutor.');
        }
        if (!self::isAccessKey((string) $inf->chnfse)) {
            throw new \InvalidArgumentException('chNFSe deve conter exatamente 50 caracteres alfanuméricos.');
        }
        if (!isset($inf->e101101) && !isset($inf->e105102)) {
            throw new \InvalidArgumentException('Evento não suportado ou não informado.');
        }
        $this->evento = $this->dom->createElement('pedRegEvento');
        $this->evento->setAttribute('versao', $this->std->version);
        $this->evento->setAttribute('xmlns', 'http://www.sped.fazenda.gov.br/nfse');

        $infpedreg_inner = $this->dom->createElement('infPedReg');
        $infpedreg_inner->setAttribute('Id', $this->generatePre());

        $this->dom->addChild(
            $infpedreg_inner,
            'tpAmb',
            $inf->tpamb,
            true
        );
        $this->dom->addChild(
            $infpedreg_inner,
            'verAplic',
            $inf->veraplic,
            true
        );
        $this->dom->addChild(
            $infpedreg_inner,
            'dhEvento',
            $inf->dhevento,
            true
        );
        if (isset($inf->cnpjautor)) {
            $this->dom->addChild(
                $infpedreg_inner,
                'CNPJAutor',
                $inf->cnpjautor,
                true
            );
        }
        if (isset($inf->cpfautor)) {
            $this->dom->addChild(
                $infpedreg_inner,
                'CPFAutor',
                $inf->cpfautor,
                true
            );
        }
        $this->dom->addChild(
            $infpedreg_inner,
            'chNFSe',
            $inf->chnfse,
            true
        );


        if (isset($inf->e101101)) {
            $event = $inf->e101101;
            foreach (['xdesc', 'cmotivo', 'xmotivo'] as $field) {
                if (!isset($event->{$field}) || trim((string) $event->{$field}) === '') {
                    throw new \InvalidArgumentException("e101101.{$field} é obrigatório.");
                }
            }
            if ((string) $event->xdesc !== 'Cancelamento de NFS-e') {
                throw new \InvalidArgumentException('e101101.xDesc possui valor inválido.');
            }
            $e101101_inner = $this->dom->createElement('e101101');
            $infpedreg_inner->appendChild($e101101_inner);
            $this->dom->addChild(
                $e101101_inner,
                'xDesc',
                $event->xdesc,
                true
            );
            $this->dom->addChild(
                $e101101_inner,
                'cMotivo',
                $event->cmotivo,
                true
            );
            $this->dom->addChild(
                $e101101_inner,
                'xMotivo',
                $event->xmotivo,
                true
            );
        } elseif (isset($inf->e105102)) {
            $event = $inf->e105102;
            foreach (['xdesc', 'cmotivo', 'chsubstituta'] as $field) {
                if (!isset($event->{$field}) || trim((string) $event->{$field}) === '') {
                    throw new \InvalidArgumentException("e105102.{$field} é obrigatório.");
                }
            }
            if ((string) $event->xdesc !== 'Cancelamento de NFS-e por Substituição') {
                throw new \InvalidArgumentException('e105102.xDesc possui valor inválido.');
            }
            if (!self::isAccessKey((string) $event->chsubstituta)) {
                throw new \InvalidArgumentException(
                    'e105102.chSubstituta deve conter exatamente 50 caracteres alfanuméricos.'
                );
            }
            $e105102_inner = $this->dom->createElement('e105102');
            $infpedreg_inner->appendChild($e105102_inner);
            $this->dom->addChild($e105102_inner, 'xDesc', $event->xdesc, true);
            $this->dom->addChild($e105102_inner, 'cMotivo', $event->cmotivo, true);
            if (isset($event->xmotivo)) {
                $this->dom->addChild($e105102_inner, 'xMotivo', $event->xmotivo, true);
            }
            $this->dom->addChild($e105102_inner, 'chSubstituta', $event->chsubstituta, true);
        }

        $dps = $this->dom->createElement('DPS');
        $dps->setAttribute('versao', $this->std->version);
        $dps->setAttribute('xmlns', 'http://www.sped.fazenda.gov.br/nfse');
        $this->evento->appendChild($infpedreg_inner);
        $this->dom->appendChild($this->evento);
        /*        return str_replace('<?xml version="1.0" encoding="UTF-8"?>', '', $this->dom->saveXML());*/
        return $this->dom->saveXML();
    }

    public function setFormatOutput(bool $formatOutput)
    {
        $this->dom->formatOutput = $formatOutput;
    }

    public function setStd(stdClass $std)
    {
        $this->init($std);
    }

    public function setLayoutProfile(string $layoutProfile): self
    {
        IbsCbsLayout::assertSupported($layoutProfile);
        $this->layoutProfile = $layoutProfile;
        return $this;
    }

    public function getLayoutProfile(): string
    {
        return $this->layoutProfile;
    }

    /**
     * Grupos obrigatórios do leiaute que o render acessa diretamente
     * @return void
     */
    /**
     * Pessoa no leiaute TCInfoPessoa (intermediário): uma identificação entre CNPJ, CPF, NIF e cNaoNIF.
     */
    private function renderParty(DOMElement $node, stdClass $party, string $group): void
    {
        $ids = array_values(array_filter(['cnpj', 'cpf', 'nif', 'cnaonif'], static fn ($key) => isset($party->{$key})));
        if (count($ids) !== 1) {
            throw new \InvalidArgumentException("{$group} deve conter exatamente um entre CNPJ, CPF, NIF ou cNaoNIF.");
        }
        $tags = ['cnpj' => 'CNPJ', 'cpf' => 'CPF', 'nif' => 'NIF', 'cnaonif' => 'cNaoNIF'];
        $this->dom->addChild($node, $tags[$ids[0]], (string) $party->{$ids[0]}, true);
        $this->dom->addChild($node, 'CAEPF', $party->caepf ?? null);
        $this->dom->addChild($node, 'IM', $party->im ?? null);
        $this->dom->addChild($node, 'xNome', $party->xnome ?? null, true);
        if (isset($party->end)) {
            $end = $this->dom->createElement('end');
            $node->appendChild($end);
            if (isset($party->end->endnac) === isset($party->end->endext)) {
                throw new \InvalidArgumentException("{$group}/end deve conter endNac ou endExt.");
            }
            if (isset($party->end->endnac)) {
                $national = $this->dom->createElement('endNac');
                $end->appendChild($national);
                $this->dom->addChild($national, 'cMun', $party->end->endnac->cmun ?? null, true);
                $this->dom->addChild($national, 'CEP', $party->end->endnac->cep ?? null, true);
            } else {
                $external = $this->dom->createElement('endExt');
                $end->appendChild($external);
                foreach (['cPais', 'cEndPost', 'xCidade', 'xEstProvReg'] as $tag) {
                    $this->dom->addChild($external, $tag, $party->end->endext->{strtolower($tag)} ?? null, true);
                }
            }
            $this->renderStreet($end, $party->end);
        }
        $this->dom->addChild($node, 'fone', $party->fone ?? null);
        $this->dom->addChild($node, 'email', $party->email ?? null);
    }

    /**
     * Obra: inscrição imobiliária opcional e uma identificação entre cObra, cCIB e endereço.
     */
    private function renderObra(DOMElement $node, stdClass $obra): void
    {
        $this->dom->addChild($node, 'inscImobFisc', $obra->inscimobfisc ?? null);
        $ids = array_values(array_filter(['cobra', 'ccib', 'end'], static fn ($key) => isset($obra->{$key})));
        if (count($ids) !== 1) {
            throw new \InvalidArgumentException('obra deve conter exatamente um entre cObra, cCIB ou end.');
        }
        if ($ids[0] === 'end') {
            $this->renderSimpleAddress($node, $obra->end, 'obra/end');
            return;
        }
        $this->dom->addChild($node, $ids[0] === 'cobra' ? 'cObra' : 'cCIB', (string) $obra->{$ids[0]}, true);
    }

    /**
     * Evento: nome e período, cMun só no leiaute NT-009 e uma identificação entre idAtvEvt e endereço.
     */
    private function renderAtvEvento(DOMElement $node, stdClass $evento): void
    {
        $this->dom->addChild($node, 'xNome', $evento->xnome ?? null, true);
        $this->dom->addChild($node, 'dtIni', $evento->dtini ?? null, true);
        $this->dom->addChild($node, 'dtFim', $evento->dtfim ?? null, true);
        if (isset($evento->cmun)) {
            if ($this->layoutProfile !== IbsCbsLayout::NT009_V104) {
                throw new \InvalidArgumentException(sprintf(
                    'atvEvento/cMun não existe no leiaute %s da DPS.',
                    IbsCbsLayout::VERSIONS[$this->layoutProfile]
                ));
            }
            $this->dom->addChild($node, 'cMun', (string) $evento->cmun, true);
        }
        if (isset($evento->idatvevt) === isset($evento->end)) {
            throw new \InvalidArgumentException('atvEvento deve conter idAtvEvt ou end.');
        }
        if (isset($evento->idatvevt)) {
            $this->dom->addChild($node, 'idAtvEvt', (string) $evento->idatvevt, true);
            return;
        }
        $this->renderSimpleAddress($node, $evento->end, 'atvEvento/end');
    }

    /**
     * Endereço simples de obra e evento: CEP ou endExt sem país.
     */
    private function renderSimpleAddress(DOMElement $parent, stdClass $address, string $group): void
    {
        $end = $this->dom->createElement('end');
        $parent->appendChild($end);
        if (isset($address->cep) === isset($address->endext)) {
            throw new \InvalidArgumentException("{$group} deve conter CEP ou endExt.");
        }
        if (isset($address->cep)) {
            $this->dom->addChild($end, 'CEP', (string) $address->cep, true);
        } else {
            $external = $this->dom->createElement('endExt');
            $end->appendChild($external);
            foreach (['cEndPost', 'xCidade', 'xEstProvReg'] as $tag) {
                $this->dom->addChild($external, $tag, $address->endext->{strtolower($tag)} ?? null, true);
            }
        }
        $this->renderStreet($end, $address);
    }

    private function renderStreet(DOMElement $end, stdClass $address): void
    {
        $this->dom->addChild($end, 'xLgr', $address->xlgr ?? null, true);
        $this->dom->addChild($end, 'nro', $address->nro ?? null, true);
        $this->dom->addChild($end, 'xCpl', $address->xcpl ?? null);
        $this->dom->addChild($end, 'xBairro', $address->xbairro ?? null, true);
    }

    /**
     * Benefício municipal: nBM e, no máximo, um entre valor (vRedBCBM) e percentual (pRedBCBM) de redução da base.
     */
    private function renderBeneficioMunicipal(DOMElement $node, stdClass $bm): void
    {
        if (isset($bm->vredbcbm) && isset($bm->predbcbm)) {
            throw new \InvalidArgumentException('BM aceita vRedBCBM ou pRedBCBM, não os dois.');
        }
        $this->dom->addChild($node, 'nBM', $bm->nbm ?? null, true);
        $this->dom->addChild($node, 'vRedBCBM', $bm->vredbcbm ?? null);
        $this->dom->addChild($node, 'pRedBCBM', $bm->predbcbm ?? null);
    }

    /**
     * Grupo comExt: o leiaute NT-009 (1.02) troca vServMoeda, nDI e nRE por nFatura, vFatura, nDUIMP, nDUE e
     * nContCambio. Campo do outro leiaute é recusado para não sumir do XML sem aviso.
     */
    private function renderComExt(DOMElement $comExt, stdClass $data): void
    {
        $nt009 = $this->layoutProfile === IbsCbsLayout::NT009_V104;
        $otherProfile = $nt009
            ? ['vservmoeda' => 'vServMoeda', 'ndi' => 'nDI', 'nre' => 'nRE']
            : [
                'nfatura' => 'nFatura',
                'vfatura' => 'vFatura',
                'nduimp' => 'nDUIMP',
                'ndue' => 'nDUE',
                'ncontcambio' => 'nContCambio',
            ];

        foreach ($otherProfile as $field => $name) {
            if (isset($data->{$field})) {
                throw new \InvalidArgumentException(sprintf(
                    'comExt/%s não existe no leiaute %s da DPS.',
                    $name,
                    IbsCbsLayout::VERSIONS[$this->layoutProfile]
                ));
            }
        }

        $fields = $nt009
            ? [
                'mdPrestacao' => true,
                'vincPrest' => true,
                'tpMoeda' => true,
                'nFatura' => false,
                'vFatura' => false,
                'mecAFComexP' => true,
                'mecAFComexT' => true,
                'movTempBens' => true,
                'nDUIMP' => false,
                'nDUE' => false,
                'mdic' => true,
                'nContCambio' => false,
            ]
            : [
                'mdPrestacao' => true,
                'vincPrest' => true,
                'tpMoeda' => true,
                'vServMoeda' => true,
                'mecAFComexP' => true,
                'mecAFComexT' => true,
                'movTempBens' => true,
                'nDI' => false,
                'nRE' => false,
                'mdic' => true,
            ];

        foreach ($fields as $name => $required) {
            $value = $data->{strtolower($name)} ?? null;
            $this->dom->addChild($comExt, $name, $value === null ? null : (string) $value, $required);
        }
    }

    private function assertRequiredGroups(): void
    {
        $groups = ['prest', 'prest.regTrib', 'serv', 'serv.locPrest', 'serv.cServ', 'valores', 'valores.vServPrest', 'valores.trib', 'valores.trib.tribMun'];
        foreach ($groups as $path) {
            $node = $this->std->infdps ?? null;
            foreach (explode('.', strtolower($path)) as $name) {
                $node = is_object($node) ? ($node->{$name} ?? null) : null;
            }
            if (!is_object($node)) {
                throw new \InvalidArgumentException("Campo obrigatório ausente: infDPS.{$path}.");
            }
        }
    }

    /**
     * Erros de preenchimento acumulados pelo DOM durante o último render()
     * @return array<int, string>
     */
    public function getErrors(): array
    {
        return $this->dom->errors;
    }

    /**
     * A partir da release 3 da NT-009 o código aleatório da chave tem 4 caracteres alfanuméricos, e o CNPJ
     * alfanumérico também entra na chave.
     */
    private static function isAccessKey(string $key): bool
    {
        return preg_match('/^[0-9A-Z]{50}$/D', $key) === 1;
    }

    /**
     * Valida o XML da DPS contra o XSD oficial do perfil de leiaute
     * @param string $xml
     * @return array<int, string> erros encontrados; vazio quando o XML é válido
     */
    public function validate(string $xml): array
    {
        $schema = IbsCbsLayout::SCHEMAS[$this->layoutProfile] ?? null;
        if ($schema === null) {
            throw new \RuntimeException(sprintf('O perfil %s não possui XSD oficial publicado.', $this->layoutProfile));
        }
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            if (!$dom->loadXML($xml, LIBXML_NONET)) {
                $errors = array_map(static fn (\LibXMLError $error): string => trim($error->message), libxml_get_errors());
                return $errors !== [] ? $errors : ['XML da DPS inválido.'];
            }
            $dom->schemaValidate(__DIR__ . '/../storage/schemes/' . $schema);
            $errors = [];
            foreach (libxml_get_errors() as $error) {
                $message = trim($error->message);
                if (!self::isKnownSerieSchemaIssue($message)) {
                    $errors[] = $message;
                }
            }
            return $errors;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * O pattern oficial de TSSerieDPS usa ^ e $, que em XML Schema são literais;
     * somente uma série que atende ao pattern pretendido é tolerada.
     * @param string $message
     * @return bool
     */
    private static function isKnownSerieSchemaIssue(string $message): bool
    {
        $pattern = '/^Element \'\{http:\/\/www\.sped\.fazenda\.gov\.br\/nfse\}serie\': \[facet \'pattern\'\] '
            . 'The value \'([^\']*)\' is not accepted by the pattern \'' . preg_quote('^0{0,4}\d{1,5}$', '/') . '\'\.$/D';
        return preg_match($pattern, $message, $matches) === 1 && preg_match('/^0{0,4}\d{1,5}$/D', $matches[1]) === 1;
    }

    /**
     * Mudar todas proprioedades da stdClass para minúsculas
     * @param stdClass $data
     * @return stdClass
     */
    public static function propertiesToLower(stdClass $data)
    {
        $properties = get_object_vars($data);
        $clone = new stdClass();
        foreach ($properties as $key => $value) {
            if ($value instanceof stdClass) {
                $value = self::propertiesToLower($value);
            } elseif (is_array($value)) {
                $value = array_map(static function ($item) {
                    return $item instanceof stdClass ? self::propertiesToLower($item) : $item;
                }, $value);
            }
            $newkey = strtolower($key);
            $clone->{$newkey} = $value;
        }
        return $clone;
    }

    public function getDpsId()
    {
        return $this->dpsId;
    }

    public function getEventoId()
    {
        return $this->preId;
    }

    private function generateId()
    {
        $string = 'DPS';
        $string .= substr($this->std->infdps->clocemi, 0, 7); //Cód.Mun. (7) +
        $string .= isset($this->std->infdps->prest->cnpj) ? 2 : 1; //Tipo de Inscrição Federal (1) +
        if (isset($this->std->infdps->prest->cnpj)) {
            $inscricao = $this->std->infdps->prest->cnpj;
        } else {
            $inscricao = $this->std->infdps->prest->cpf;
        }
        $string .= str_pad($inscricao, 14, 0, STR_PAD_LEFT); //Inscrição Federal (14 - CPF completar com 000 à esquerda) +
        $string .= str_pad($this->std->infdps->serie, 5, 0, STR_PAD_LEFT); //Série DPS (5) +
        $string .= str_pad($this->std->infdps->ndps, 15, 0, STR_PAD_LEFT); //Série DPS (5) +
        $this->dpsId = $string;
        return $string;
    }

    private function generatePre()
    {
        $string = 'PRE';
        $string .= $this->std->infpedreg->chnfse; //Chave de acesso da NFS-e (50) +
        $string .= $this->codigoEvento(); //Código do evento (6)
        $this->preId = $string;
        return $string;
    }

    private function codigoEvento()
    {
        $codigo = '000000';
        switch (true) {
            case isset($this->std->infpedreg->e101101):
                $codigo = '101101';
                break;
            case isset($this->std->infpedreg->e105102):
                $codigo = '105102';
                break;
        }

        return $codigo;
    }

}
