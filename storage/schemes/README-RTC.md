# Schemas RTC utilizados

## Perfil atualmente implantado

Os testes do perfil `nt004-v1.01` usam o conjunto XSD de Produção atualmente
publicado no Portal NFS-e. A página oficial de Documentação Atual foi
atualizada em 15/08/2026 e referencia o pacote:

<https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/documentacao-atual/nfse-esquemas_xsd-v1-01-20260209.zip>

SHA-256 do pacote: `e7935cbd9470527c6cc32984c1b2263e614183bf0139ce2733eaaed2de9a8072`.
Os arquivos efetivamente referenciados são `DPS_v1.01.xsd`,
`tiposComplexos_v1.01.xsd`, `tiposSimples_v1.01.xsd` e
`xmldsig-core-schema.xsd`. Seus SHA-256 são, respectivamente:

```text
fe45e5250a48e519aba89fc6a472863b8e602ed957778fb64692804933a00d0c
e8e09d525574cc224ca6d1f8d8eb0366043ab2a3aa8d0d234058e6244d60e371
830ea116c34d7310699e34b214b7214a65f7e3d5b1f09aeaa702f7e3f4283b17
49848f732663aecb618d72ad6130c5c3240f0a10f3a1a8544b7d48a6c726046f
```

Embora os filenames permaneçam `v1.01`, este pacote não é o snapshot de
10/12/2025: há alterações de conteúdo em tipos simples e complexos, incluindo
`tpRetPisCofins`, campos opcionais adicionais e regras de identificadores.
O tipo `TSCNPJ` do pacote de Produção, entretanto, ainda é `[0-9]{14}`.

### Validação em runtime

`Dps::validate($xml)` valida a DPS contra o XSD do perfil (`IbsCbsLayout::SCHEMAS`)
sem alterar o arquivo oficial. O `TSSerieDPS` oficial declara o pattern
`^0{0,4}\d{1,5}$`; em XML Schema `^` e `$` são caracteres literais, então nenhuma
série numérica é aceita pelo libxml. Somente esse erro é descartado, e apenas
quando o valor da série atende ao pattern pretendido (`^0{0,4}\d{1,5}$` com
âncoras). Qualquer outro erro, inclusive o `maxLength` da série, é devolvido.
`Dps::getErrors()` expõe os campos obrigatórios vazios acumulados no render.

## Produção Restrita / homologação — CNPJ alfanumérico

O comunicado oficial de 28/07/2026 informa a disponibilização em 27/07/2026
dos schemas atualizados para CNPJ alfanumérico. O pacote oficial é:

<https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/producao-restrita/esquemas-nfse-rtc-v1-01-20260727.zip>

SHA-256 do pacote: `6c7e0510d3ecff4454f291f4e10b742d27a4818f23aab181494f96d0ea79f3dc`.
Ele mantém os filenames `DPS_v1.01.xsd`, `tiposComplexos_v1.01.xsd` e
`tiposSimples_v1.01.xsd`; os tipos simples relacionados a CNPJ e às
chaves/identificadores passam a aceitar `[0-9A-Z]`. O `DPS_v1.01.xsd` e os
tipos complexos permanecem estruturalmente equivalentes ao pacote de Produção.
Esse pacote é referência de homologação e não é usado para validar
`LAYOUT_CURRENT`.

## Perfil NT-009 (Produção Restrita de 24/11/2026)

Desde 20/10/2026 a Sefin da Produção Restrita valida a DPS pelo leiaute da NT
SE/CGNFS-e 009. A DPS no leiaute NT-004 é rejeitada com `E1235` (por exemplo,
`cLocEmi` onde se espera `finNFSe`). O pacote oficial usado pelo perfil
`nt009-v1.04` é:

<https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/producao-restrita/esquemas-xsd-producao-restrita-20261124.zip>

SHA-256 do pacote: `1ca83c1a7929f6d5684c9a17700fe3d3a375e4ea12b7ccb832bfc369768902c0`.
Os arquivos `DPS_v1.01.xsd`, `tiposComplexos_v1.01.xsd`, `tiposSimples_v1.01.xsd`
e `xmldsig-core-schema.xsd` estão em `producao-restrita-20261124/`, com os finais
de linha normalizados pelo Git. `Dps::validate()` usa esse XSD no perfil NT-009.

Diferenças em relação ao perfil atual que o perfil NT-009 aplica:

- `finNFSe` na raiz de `infDPS`, entre `cMotivoEmisTI` e `chNFSeRej`
  (o XSD aceita somente `0`, NFS-e regular);
- `indDest` (obrigatório) e `dest` na raiz de `infDPS`, logo depois de `toma`,
  e não mais em `IBSCBS`;
- `xDescServ` passa a ser o último elemento de `cServ`;
- em `IBSCBS/valores/trib`, `CST` e `cClassTrib` ficam direto em `trib`, e
  `gIBSCBS` vira opcional, só com `cCredPres`, `gTribRegular` e `gDif`. A
  entrada continua em `trib/gIBSCBS`, como no perfil atual;
- `vDedRed`/`gReeRepRes` dão lugar a `valores/vAjusteBC`, com `vAjusteAplic`
  (a grafia `vAjuteAplic` do Anexo VI v1.04.00 continua aceita na entrada) e
  `vAjusteBCIBSCBSComExt`.

### Versão 1.02 (release 3 da NT-009, 07/12/2026)

Em 07/12/2026 a Sefin da Produção Restrita (`SefinNacional_1.8.0`) passou a
recusar `versao="1.01"` com `E1235` (pattern de `TVerNFSe`). O perfil NT-009
monta a DPS e o pedido de evento com `versao="1.02"` (`IbsCbsLayout::VERSIONS`);
o perfil atual continua em `1.01`. Até o portal publicar o XSD 1.02, o único
ajuste local no pacote de 24/11/2026 é o pattern de `TVerNFSe` em
`producao-restrita-20261124/tiposSimples_v1.01.xsd`, que passa a aceitar `1.02`.
A DPS com essa versão foi autorizada na Produção Restrita em 07/12/2026.

A release 3 também muda a chave da NFS-e: o código aleatório passa a ter 4
caracteres alfanuméricos (ex.: `...00001WJ2X5`). `chNFSe` e `chSubstituta` dos
eventos aceitam 50 caracteres `[0-9A-Z]`.

Campos do Anexo VI v1.04 que não constam no XSD de 24/11/2026 (`tpNFSeCredito`,
`tpNFSeDebito`, `indZFMALC`, `indDoacao`, `gPgtoVinc`, `gIBSCBSAjuste`,
`gEstornoCred`, `gPagAntecipado`) continuam sendo montados, mas são apontados
por `Dps::validate()`. O grupo `condominios` não foi adaptado ao XSD novo.

`obra` e `atvEvento` seguem as escolhas do XSD (cObra, cCIB ou endereço; idAtvEvt
ou endereço com CEP ou endExt); `atvEvento/cMun` só existe no perfil NT-009 e a
Sefin o aceita apenas para os subitens 12.13 e 17.10 (E0393).

`comExt` segue o leiaute do perfil: no NT-009 (1.02) saem `vServMoeda`, `nDI` e
`nRE` e entram `nFatura`, `vFatura`, `nDUIMP`, `nDUE` e `nContCambio`; campo do
outro leiaute é recusado com `InvalidArgumentException`. Tomador estrangeiro com
`comExt` no leiaute 1.02 foi autorizado na Produção Restrita em 11/12/2026.

## Municípios

`storage/municipios-ibge.json` é um snapshot local da API oficial de
Localidades do IBGE, obtido em 11/09/2026. A geração do DANFSe não consulta
rede.

## Extensões de imagem

GD/Imagick não é requisito da emissão da DPS. O TCPDF exige uma dessas
extensões apenas quando o `DanfsePdf` carrega o logo PNG RGBA; a verificação é
feita no momento da geração do DANFSe. A dependência Composer é uma sugestão,
não um requisito global do pacote.
