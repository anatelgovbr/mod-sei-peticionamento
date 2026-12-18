<?php
/**
 * Created by PhpStorm.
 * User: jhon.carvalho
 * Date: 21/11/2017
 * Time: 09:13
 */

require_once dirname(__FILE__) . '/../../../SEI.php';

class MdPetRegrasGeraisRN extends InfraRN
{

    public function __construct()
    {
        parent::__construct();
    }

    protected function inicializarObjInfraIBanco()
    {
        return BancoSEI::getInstance();
    }

    public function _retornaObjAtributoAndamentoAPI($nome, $valor, $idOrigem = null)
    {
        $objAtributoAndamentoAPI = new AtributoAndamentoAPI();
        $objAtributoAndamentoAPI->setNome($nome);
        $objAtributoAndamentoAPI->setValor($valor);

        if($idOrigem != null){
            $objAtributoAndamentoAPI->setIdOrigem($idOrigem); //ID do prédio, pode ser null
        }

        return $objAtributoAndamentoAPI;
    }

    protected function verificarCumprimentoIntimacaoConectado($idAcessoExterno){


            $objMdPetIntRelDestinatarioDTO = new MdPetIntRelDestinatarioDTO();
            $objMdPetIntRelDestinatarioDTO->setNumIdAcessoExterno($idAcessoExterno);
            $objMdPetIntRelDestinatarioDTO->retNumIdMdPetIntRelDestinatario();


            $objMdPetIntRelDestinatarioRN = new MdPetIntRelDestinatarioRN();
            $arrMdPetIntRelDestinatario = $objMdPetIntRelDestinatarioRN->listar($objMdPetIntRelDestinatarioDTO);

            foreach ($arrMdPetIntRelDestinatario as $objMdPetIntRelDestinatario){

                $objMdPetIntAceiteDTO = new MdPetIntAceiteDTO();
                $objMdPetIntAceiteDTO->setNumIdMdPetIntRelDestinatario($objMdPetIntRelDestinatario->getNumIdMdPetIntRelDestinatario());
                $objMdPetIntAceiteDTO->retNumIdMdPetIntAceite();

                $objMdPetIntAceiteRN = new MdPetIntAceiteRN();
                $obj = $objMdPetIntAceiteRN->contar($objMdPetIntAceiteDTO)>0;


                if(!$obj){
                    return false;
                }
          }

        return true;
    }
    
    protected function verificarDocumentoTipoIntegralConectado($IdAcessoExterno){
        
     
        $objRelAcessoExtProtocoloDTO = new RelAcessoExtProtocoloDTO();
        $objRelAcessoExtProtocoloDTO->setNumIdAcessoExterno($IdAcessoExterno);
        $objRelAcessoExtProtocoloDTO->retTodos();
        $objRelAcessoExtProtocoloRN = new RelAcessoExtProtocoloRN();
        $objRelAcessoExtProtocolo = $objRelAcessoExtProtocoloRN->contar($objRelAcessoExtProtocoloDTO) >0;

        if($objRelAcessoExtProtocolo){
            return false;
        }
        
        return true;
        
    }
    protected function verificarDocumentoIndisponibilidadeConectado($objDocumentoAPI){

        $acao =$objDocumentoAPI[1];
        $objDocumentoDTO = $objDocumentoAPI[0];
        $msg='';

        $objMdPetIndisponibilidadeDocDTO = new MdPetIndisponibilidadeDocDTO();
        $objMdPetIndisponibilidadeDocDTO->setDblIdDocumento($objDocumentoDTO->getIdDocumento());
        $objMdPetIndisponibilidadeDocDTO->retDblIdDocumento();

        $objMdPetIndisponibilidadeDocRN = new MdPetIndisponibilidadeDocRN();
        $existeDocumento = $objMdPetIndisponibilidadeDocRN->contar($objMdPetIndisponibilidadeDocDTO)>0;

        if($existeDocumento){
            $msg.='Não é permitido '.$acao.' o documento pois o mesmo está vinculado a uma indisponibilidade.';
        }
        return $msg;
    }

    protected function verificarExcluirDesativarUsuarioExternoConectado($arrObjUsuarioAPI)
    {

        $acao = $arrObjUsuarioAPI[1];
        $arrObjUsuarioAPI = $arrObjUsuarioAPI[0];
        $msg = $msgVinc = $msgInt = $msgIntVinc = '';

        foreach ($arrObjUsuarioAPI as $objUsuario) {

            $objUsuarioDTO = new UsuarioDTO();
            $objUsuarioDTO->retNumIdContato();
            $objUsuarioDTO->setNumIdUsuario($objUsuario->getIdUsuario());
            $objUsuarioDTO->setBolExclusaoLogica(false);
            $objUsuarioDTO = (new UsuarioBD($this->getObjInfraIBanco()))->consultar($objUsuarioDTO);

            if($objUsuarioDTO){

                if($acao == 'excluir'){
                    if((new MdPetVincRepresentantRN())->existeVinculoPorContato($objUsuarioDTO->getNumIdContato())){
                        $msgVinc .= '- '.$objUsuario->getNome().' ('.$objUsuario->getSigla().')\n';
                    }
                    if((new MdPetIntimacaoRN())->existeIntimacaoPorContato($objUsuarioDTO->getNumIdContato())){
                        $msgInt .= '- '.$objUsuario->getNome().' ('.$objUsuario->getSigla().')\n';
                    }
                }

                if($acao == 'desativar'){
                    if((new MdPetVincRepresentantRN())->existeVinculoPorContato($objUsuarioDTO->getNumIdContato(), true)){
                        $msgVinc .= '- '.$objUsuario->getNome().' ('.$objUsuario->getSigla().')\n';
                    }
                    if ((new MdPetIntimacaoRN())->existeIntimacoesEmCursoPorContato($objUsuarioDTO->getNumIdContato())) {
                        $msgInt .= '- '.$objUsuario->getNome().' ('.$objUsuario->getSigla().')\n';
                    }
                    if ((new MdPetIntimacaoRN())->verificarVinculoComIntimacoesEmCurso($objUsuarioDTO->getNumIdContato())) {
                        $msgIntVinc .= '- '.$objUsuario->getNome().' ('.$objUsuario->getSigla().')\n';
                    }
                }

            }

        }

        $preMsg = 'Não é permitido '.$acao.' os Usuários Externos abaixo porque possuem registro de Vinculação, Procuração Eletrônica '.($acao == 'desativar' ? 'ativa' : '').' ou Intimação Eletrônica'.($acao == 'desativar' ? ' em curso' : '').'.\n\n';

        if(!empty($msgVinc)){
            $msg .= $msgVinc.'\n';
        }else{
            if(!empty($msgInt) || !empty($msgIntVinc)){
                $msg .= $msgInt.$msgIntVinc.'\n';
            }
        }

        return !empty($msg) ? $preMsg.$msg : $msg;

    }

    protected function verificarExcluirDesativarContatoConectado($arrObjContatoAPI)
    {
        $acao = $arrObjContatoAPI[1];
        $arrObjContatoAPI = $arrObjContatoAPI[0];
        $msg = $msgVinc = $msgInt = $msgIntVinc = '';

        foreach ($arrObjContatoAPI as $objContato) {

            if($objContato instanceof ContatoAPI){

                if($acao == 'excluir'){
                    if((new MdPetVincRepresentantRN())->existeVinculoPorContato($objContato->getIdContato())){
                        $msgVinc .= '- '.$objContato->getNome().' ('.$objContato->getSigla().')\n';
                    }
                    if((new MdPetIntimacaoRN())->existeIntimacaoPorContato($objContato->getIdContato())){
                        $msgInt .= '- '.$objContato->getNome().' ('.$objContato->getSigla().')\n';
                    }
                }

                if($acao == 'desativar'){
                    if((new MdPetVincRepresentantRN())->existeVinculoPorContato($objContato->getIdContato(), true)){
                        $msgVinc .= '- '.$objContato->getNome().' ('.$objContato->getSigla().')\n';
                    }
                    if ((new MdPetIntimacaoRN())->existeIntimacoesEmCursoPorContato($objContato->getIdContato())) {
                        $msgInt .= '- '.$objContato->getNome().' ('.$objContato->getSigla().')\n';
                    }
                    if ((new MdPetIntimacaoRN())->verificarVinculoComIntimacoesEmCurso($objContato->getIdContato())) {
                        $msgIntVinc .= '- '.$objContato->getNome().' ('.$objContato->getSigla().')\n';
                    }
                }

            }

        }

        $preMsg = 'Não é permitido '.$acao.' Contato que possua registro de Vinculação, Procuração Eletrônica '.($acao == 'desativar' ? 'ativa' : '').' ou Intimação Eletrônica'.($acao == 'desativar' ? ' em curso' : '').'.\n\n';

        if(!empty($msgVinc)){
            $msg .= 'Contatos com registros de Vinculações ou Procurações Eletrônicas'.($acao == 'desativar' ? ' ainda ativas' : '').':\n'.$msgVinc.'\n';
        }else{
            if(!empty($msgInt) || !empty($msgIntVinc)){
                $msg .= 'Contatos com registros de Intimação Eletrônica'.($acao == 'desativar' ? ' ainda em curso' : '').':\n'.$msgInt.$msgIntVinc.'\n';
            }
        }

        return !empty($msg) ? substr($preMsg.$msg, 0, -2) : $msg;

    }


    protected function verificarExistenciaUnidadeConectado($arrObjUnidadeAPI)
    {

        $acao = $arrObjUnidadeAPI[1];
        $arrObjUnidadeAPI = $arrObjUnidadeAPI[0];
        $arrIds = array();
        $msg = '';
        foreach ($arrObjUnidadeAPI as $objUnidade) {
            $arrIds[] = $objUnidade->getIdUnidade();
        }

        $objMdPetRelTpProcessoUnidDTO = new MdPetRelTpProcessoUnidDTO();
        $objMdPetRelTpProcessoUnidDTO->setNumIdUnidade($arrIds, InfraDTO::$OPER_IN);
        $objMdPetRelTpProcessoUnidRN = new MdPetRelTpProcessoUnidRN();

        $existeMdPetRelTpProcessoUnid = $objMdPetRelTpProcessoUnidRN->contar($objMdPetRelTpProcessoUnidDTO) > 0;


        if ($existeMdPetRelTpProcessoUnid) {
            $msg = $this->_retornaMsgTipoProcessoUnidade($objMdPetRelTpProcessoUnidDTO, $acao);
            return $msg;
        }

        if ($acao === 'desativar') {
            $msg = $this->verificarIntimacoesNaDesativacao($arrObjUnidadeAPI, $arrIds);
        } else {
            $msg = $this->verificarIntimacoesNaExclusao($arrIds, $acao);
        }
        if ($msg !== '') {
            return $msg;
        }

        $objMdPetIndispDocDTO = new MdPetIndisponibilidadeDocDTO();
        $objMdPetIndispDocDTO->setNumIdUnidade($arrIds, InfraDTO::$OPER_IN);
        $objMdPetIndispDocRN = new MdPetIndisponibilidadeDocRN();
        $existeobjMdPetIndispDoc = $objMdPetIndispDocRN->contar($objMdPetIndispDocDTO) > 0;

        if($existeobjMdPetIndispDoc){

            $msg = $this->_retornaMsgAnexoUnidade($objMdPetIndispDocDTO,$acao);
            return $msg;
        }

        $objMdPetVincTpProcessoDTO = new MdPetVincTpProcessoDTO();
        $objMdPetVincTpProcessoRN = new MdPetVincTpProcessoRN();

        $objMdPetVincTpProcessoDTO->setNumIdUnidade($arrIds, InfraDTO::$OPER_IN);
        $existeVinculo = $objMdPetVincTpProcessoRN->contar($objMdPetVincTpProcessoDTO)>0;

        if($existeVinculo){
            $msg ="Não é permitido " . $acao . " esta Unidade, pois ela é utilizada pelo Módulo de Peticionamento e Intimação Eletrônicos em Vínculo de Usuário Externo.";
            return $msg;
        }

        return $msg;
        //return true;



    }

    /** @param int[] $arrIds */
    private function verificarIntimacoesNaExclusao(array $arrIds, string $acao): string
    {
        $objDestino = new MdPetIntRelDestinatarioDTO();
        $objDestino->setNumIdUnidade($arrIds, InfraDTO::$OPER_IN);
        $objDestino->setDthDataAceite(null, InfraDTO::$OPER_IGUAL);
        $objDestino->retNumIdMdPetIntimacao();
        $objDestino->retNumIdUnidade();
        $objRN = new MdPetIntRelDestinatarioRN();
        if (!$objRN->contar($objDestino)) {
            return '';
        }
        $arrPendentes = $this->_prazoIntimacaoUnidade($objRN->listar($objDestino));
        return $arrPendentes ? $this->_retornaMsgIntimacaoUnidadeDestinatario($arrPendentes, $acao) : '';
    }

    /**
     * @param UnidadeAPI[] $arrUnidades
     * @param int[] $arrIds
     */
    private function verificarIntimacoesNaDesativacao(array $arrUnidades, array $arrIds): string
    {
        $objDestino = new MdPetIntRelDestinatarioDTO();
        $objDestino->setNumIdUnidade($arrIds, InfraDTO::$OPER_IN);
        $objDestino->setStrSinAtivo('S');
        $objDestino->retNumIdUnidade();
        $objDestino->retNumIdMdPetIntimacao();
        $objDestino->retNumIdMdPetIntRelDestinatario();
        $objDestino->retDthDataAceite();
        $objDestino->retStrNomeTipoRespostaAceita();
        $objDestino->setOrdNumIdMdPetIntRelDestinatario(InfraDTO::$TIPO_ORDENACAO_ASC);
        $numLote = 500;
        $objDestino->setNumMaxRegistrosRetorno($numLote);
        $objRN = new MdPetIntRelDestinatarioRN();
        $arrBloqueadas = [];
        $strHoje = InfraData::getStrDataAtual();

        do {
            $arrDestinos = $objRN->listar($objDestino);
            $arrCumpridas = [];
            foreach ($arrDestinos as $objDest) {
                $numUnidade = $objDest->getNumIdUnidade();
                if ($objDest->getDthDataAceite() === null) {
                    $arrBloqueadas[$numUnidade] = true;
                } elseif (in_array($objDest->getStrNomeTipoRespostaAceita(), ['E', 'F'], true)) {
                    $arrCumpridas[$objDest->getNumIdMdPetIntRelDestinatario()] = $objDest;
                }
            }
            if (count($arrBloqueadas) === count($arrIds)) {
                break;
            }
            if ($arrCumpridas) {
                $arrBloqueadas += $this->unidadesComRespostaPendente($arrCumpridas, $strHoje);
            }
            if (count($arrDestinos) < $numLote) {
                break;
            }
            $objDestino->setNumIdMdPetIntRelDestinatario(end($arrDestinos)->getNumIdMdPetIntRelDestinatario(), InfraDTO::$OPER_MAIOR);
        } while (count($arrBloqueadas) < count($arrIds));

        $arrSiglas = [];
        foreach ($arrUnidades as $objUnidade) {
            if (isset($arrBloqueadas[$objUnidade->getIdUnidade()])) {
                $arrSiglas[$objUnidade->getIdUnidade()] = $objUnidade->getSigla();
            }
        }
        if (!$arrSiglas) {
            return '';
        }
        sort($arrSiglas);
        return "O módulo de Peticionamento e Intimação Eletrônicos impede a desativação das seguintes unidades com intimações pendentes de cumprimento ou de resposta:\n\n   - " . implode("\n   - ", $arrSiglas);
    }

    /**
     * @param array<int, MdPetIntRelDestinatarioDTO> $arrCumpridas
     * @return array<int, true>
     */
    private function unidadesComRespostaPendente(array $arrCumpridas, string $strHoje): array
    {
        $arrIds = array_keys($arrCumpridas);
        $objTipo = new MdPetIntRelTipoRespDTO();
        $objTipo->setNumIdMdPetIntimacao(array_unique(InfraArray::converterArrInfraDTO(array_values($arrCumpridas), 'IdMdPetIntimacao')), InfraDTO::$OPER_IN);
        $objTipo->setStrSinAtivo('S');
        $objTipo->retNumIdMdPetIntimacao();
        $objTipo->retNumIdMdPetIntRelTipoResp();
        $arrTipos = [];
        foreach ((new MdPetIntRelTipoRespRN())->listar($objTipo) as $objRelacao) {
            $arrTipos[$objRelacao->getNumIdMdPetIntimacao()][] = $objRelacao->getNumIdMdPetIntRelTipoResp();
        }
        if (!$arrTipos) {
            return [];
        }

        $objResposta = new MdPetIntDestRespostaDTO();
        $objResposta->setNumIdMdPetIntRelDestinatario($arrIds, InfraDTO::$OPER_IN);
        $objResposta->retNumIdMdPetIntRelDestinatario();
        $objResposta->retNumIdMdPetIntRelTipoResp();
        $arrEncerradas = [];
        foreach ((new MdPetIntDestRespostaRN())->listar($objResposta) as $objEnviada) {
            $arrEncerradas[$objEnviada->getNumIdMdPetIntRelDestinatario()][$objEnviada->getNumIdMdPetIntRelTipoResp()] = true;
        }

        $objPrazo = $this->_retornaObjPadraoIntRelTipoRespDest($arrIds);
        $objPrazo->retNumIdMdPetIntRelTipoResp();
        foreach ((new MdPetIntRelTipoRespDestRN())->listar($objPrazo) as $objLimite) {
            $strFim = $objLimite->getDthDataProrrogada() ?: $objLimite->getDthDataLimite();
            if ($strFim && InfraData::compararDatas(substr($strFim, 0, 10), $strHoje) > 0) {
                $arrEncerradas[$objLimite->getNumIdMdPetIntRelDest()][$objLimite->getNumIdMdPetIntRelTipoResp()] = true;
            }
        }

        $arrBloqueadas = [];
        foreach ($arrCumpridas as $numDest => $objDest) {
            foreach ($arrTipos[$objDest->getNumIdMdPetIntimacao()] ?? [] as $numTipo) {
                if (!isset($arrEncerradas[$numDest][$numTipo])) {
                    $arrBloqueadas[$objDest->getNumIdUnidade()] = true;
                    break;
                }
            }
        }
        return $arrBloqueadas;
    }

    // Retorna o Id's do MdPetIntimacao que ainda estão em curso
    private function  _prazoIntimacaoUnidade($objMdPetIntRelDestDTO){

            $arrIdsInt = InfraArray::converterArrInfraDTO($objMdPetIntRelDestDTO, 'IdMdPetIntimacao');
            $arrIdsInt = array_unique($arrIdsInt);
        //Dto com intimações ainda em curso
        $objIntimacaoCursoDTO = array();
            if (count($arrIdsInt) > 0) {

                $objMdPetIntRelDestRN = new MdPetIntRelDestinatarioRN();
                $objMdPetIntRelDestDTO = new MdPetIntRelDestinatarioDTO();
                $objMdPetIntRelDestDTO->retDthDataAceite();
                $objMdPetIntRelDestDTO->retNumIdMdPetIntimacao();
                $objMdPetIntRelDestDTO->retNumIdMdPetIntRelDestinatario();
                $objMdPetIntRelDestDTO->retStrNomeTipoRespostaAceita();
                $objMdPetIntRelDestDTO->setStrSinPrincipalDoc('S');
                $objMdPetIntRelDestDTO->retStrNomeSerie();
                $objMdPetIntRelDestDTO->retStrNumero();
                $objMdPetIntRelDestDTO->retStrProtocoloFormatadoDocumento();

                $objMdPetIntRelDestDTO->setNumIdMdPetIntimacao($arrIdsInt, InfraDTO::$OPER_IN);

                $arrDTO = $objMdPetIntRelDestRN->listar($objMdPetIntRelDestDTO);

                $objMdPetIntDestRespostaDto = new MdPetIntDestRespostaDTO();
                $objMdPetIntDestRespostaDto->retNumIdMdPetIntRelDestinatario();

                $objMdPetIntTpRespRN = new MdPetIntRelTipoRespRN();
                $objMdPetIntTpRespDTO = new MdPetIntRelTipoRespDTO();
                $objMdPetIntTpRespDTO->retNumIdMdPetIntTipoResp();
                $objMdPetIntTpRespDTO->retDthDataLimite();
                $objMdPetIntTpRespDTO->retDthDataProrrogada();


                foreach ($arrDTO as $objDTO) {
                    /**
                     * Verifica se a intimacao foi cumprida, caso nao tenha sido fica bloqueado.
                     */
                    if (is_null($objDTO->getDthDataAceite())) {
                        $objIntimacaoCursoDTO[]=$objDTO;
                    }

                    /**
                     * Verifica se o tipo de resposta da intimação é sem resposta
                     */
                    if($objDTO->getStrNomeTipoRespostaAceita() != 'S'){
                        $objMdPetIntDestRespostaDto->setNumIdMdPetIntRelDestinatario($objDTO->getNumIdMdPetIntRelDestinatario());

                        $objMdPetIntTpRespDTO->setNumIdMdPetIntimacao($objDTO->getNumIdMdPetIntimacao());

                        /**
                         * Verifica se o tipo de resposta, para verificar se tem mais de uma intimação a ser respondida
                         */
                        $arrRespostaFacultada = $objMdPetIntTpRespRN->listar($objMdPetIntTpRespDTO);
                        foreach ($arrRespostaFacultada as $arrResposta){
                            $dataFim = !is_null($arrResposta->getDthDataProrrogada()) ? $arrResposta->getDthDataProrrogada() : $arrResposta->getDthDataLimite();
                            if (is_null($dataFim)) {
                                $objIntimacaoCursoDTO[]=$objDTO;
                            }else{
                                $arrData = explode(' ', $dataFim);
                                $arrData = count($arrData) > 0 ? explode('/', $arrData[0]) : null;

                                if (count($arrData) > 0) {
                                    $objDateTimeBd = new DateTime();
                                    $objDateTimeBd->setDate($arrData[2], $arrData[1], $arrData[0]);
                                    $objDateTimeAtual = new DateTime();
                                    $isValidoInt = $objDateTimeBd >= $objDateTimeAtual;
                                    if($isValidoInt){
                                        $objIntimacaoCursoDTO[]=$objDTO;
                                    }
                                }
                            }
                        }

                    }
                }
            }
        return array_unique($objIntimacaoCursoDTO);
    }

    protected function verificarExistenciaTipoProcessoConectado($arrObjTipoProcessoDTO)
    {

        $acao = $arrObjTipoProcessoDTO[1];
        $arrObjTipoProcessoDTO = $arrObjTipoProcessoDTO[0];
        $msg = '';


        $arrIds = array();
        foreach ($arrObjTipoProcessoDTO as $objTipoProcedimentoAPI) {
            $arrIds[] = $objTipoProcedimentoAPI->getIdTipoProcedimento();
        }

        //Mensagem padrão de erro para 1 ou mais processos
        if (count($arrIds) > 1)
            $msgErro = 'Não é permitido ' . $acao . ' estes Tipos de Processos, pois eles são utilizados';
        else
            $msgErro = 'Não é permitido ' . $acao . ' este Tipo de Processo, pois ele é utilizado';

        $objMdPetTipoProcessoDTO = new MdPetTipoProcessoDTO();
        $objMdPetTipoProcessoDTO->setNumIdProcedimento($arrIds, InfraDTO::$OPER_IN);
        $objMdPetTipoProcessoRN = new MdPetTipoProcessoRN();

        $existeMdPetTipoProcesso = $objMdPetTipoProcessoRN->contar($objMdPetTipoProcessoDTO) > 0;
        $existeProcesso = $existeMdPetTipoProcesso;


        if (!$existeProcesso) {

          /**
           * Retirada a validação de desativar tipo de processo para peticionamento a partir de criterios
           * cadastrados Item 103.2 - Planilha de peticionamento
           * @since 10/01/2018
           */
          /**
           * Fim de retirada de validação de tipo de processo para peticionamento a partir de criterios
           * Para descomentar devera ser retirado o bloco de codigo  $existeProcesso = false;
          */
            $existeProcesso = false;

        }

        //Condições para retornar a mensagem de erro
        if ($existeProcesso) {

            $msgErro .= ' pelo Módulo de Peticionamento e Intimação Eletrônicos. Verifique as parametrizações no menu';

            if ($existeMdPetTipoProcesso)
                $msgErro .= ' Administração > Peticionamento Eletrônico > Tipos para Peticionamento';
            else
                $msgErro .= ' Administração > Peticionamento Eletrônico > Critérios para Intercorrente .';

            return $msgErro;
        }

        $objMdPetVincTpProcessoDTO = new MdPetVincTpProcessoDTO();
        $objMdPetVincTpProcessoRN = new MdPetVincTpProcessoRN();

        $objMdPetVincTpProcessoDTO->setNumIdTipoProcedimento($arrIds, InfraDTO::$OPER_IN);
        $existeVinculo = $objMdPetVincTpProcessoRN->contar($objMdPetVincTpProcessoDTO)>0;

        if($existeVinculo){
            $msgErro .=' pelo Módulo de Peticionamento e Intimação Eletrônicos em Vínculo de Usuário Externo.';
            return $msgErro;
        }

        return $msg;
    }

    private function _retornaMsgAnexoUnidade($objMdPetIndispDocDTO, $acao){


        $objMdPetIndispDocDTO->retNumIdIndisponibilidade();
        $objMdPetIndispDocRN = new MdPetIndisponibilidadeDocRN();
        $objMdPetIndispDoc = $objMdPetIndispDocRN->listar($objMdPetIndispDocDTO);

        $arrId =array();

        foreach ($objMdPetIndispDoc as $obj){
            $arrId []= $obj->getNumIdIndisponibilidade();
        }
        
        $objMdPetIndisponibilidadeDTO = new MdPetIndisponibilidadeDTO();
        $objMdPetIndisponibilidadeDTO->setNumIdIndisponibilidade($arrId,InfraDTO::$OPER_IN);
        $objMdPetIndisponibilidadeDTO->retDthDataInicio();
        $objMdPetIndisponibilidadeDTO->retDthDataFim();
        
        
        $objMdPetIndisponibilidadeRN = new MdPetIndisponibilidadeRN();
        $objMdPetIndisponibilidade = $objMdPetIndisponibilidadeRN->listar($objMdPetIndisponibilidadeDTO);

        $msg ="Não é permitido ".$acao ." esta Unidade, pois ela é utilizada pelo Módulo de Peticionamento e Intimação ";
        $msg.="Eletrônicos. Verifique os Documentos vinculados a esta Unidade no menu Administração > Peticionamento Eletrônico > Indisponibilidades do SEI.\n\n Referente ao período:\n\n";
        foreach ($objMdPetIndisponibilidade as $obj){
            $dtInicio = str_replace(' ', ' - ',substr($obj->getDthDataInicio(), 0, -3));
            $dtFim= str_replace(' ', ' - ',substr($obj->getDthDataFim(), 0, -3));
            $msg.="     \" ". $dtInicio." a ".$dtFim." \"\n";
        }
        return $msg;

    }

    private function _retornaMsgIntimacaoUnidadeDestinatario($objMdPetIntRelDestDTO, $acao)
    {

        $msg = "Não é permitido " . $acao . " esta Unidade, pois ela é utilizada pelo Módulo de Peticionamento e Intimação Eletrônicos ";
        $msg .= "para as intimações abaixo criadas nesta Unidade, que ainda estão em curso (não cumpridas ou com prazo externo não vencido):\n\n";

        foreach ($objMdPetIntRelDestDTO as $obj) {
            $numeroDoc='';
            if($obj->getStrNumero()>0){
                $numeroDoc = 'nº'.$obj->getStrNumero();
            }

            $msg .= "     - Intimação do Documento Principal ". $obj->getStrNomeSerie() ." ".$numeroDoc . " ( SEI nº" . $obj->getStrProtocoloFormatadoDocumento() . " )\n";
        }

        return $msg;
    }

    private function _retornaMsgTipoProcessoUnidade($objMdPetRelTpProcessoUnidDTO, $acao)
    {

        $arrayUnidade = array();

        $objMdPetRelTpProcessoUnidDTO->retNumIdUnidade();
        $objMdPetRelTpProcessoUnidDTO->retStrsiglaUnidade();
        $objMdPetRelTpProcessoUnidDTO->retStrdescricaoUnidade();
        $objMdPetRelTpProcessoUnidDTO->retNumIdTipoProcessoPeticionamento();


        $objMdPetRelTpProcUnidadeRN = new MdPetRelTpProcessoUnidRN();
        $objMdPetRelTpProcUnidade = $objMdPetRelTpProcUnidadeRN->listar($objMdPetRelTpProcessoUnidDTO);
        $arrIdTipoProcessoPeticionamento = InfraArray::converterArrInfraDTO($objMdPetRelTpProcUnidade, 'IdTipoProcessoPeticionamento');
        $arrIdUnidade = InfraArray::converterArrInfraDTO($objMdPetRelTpProcUnidade, 'IdUnidade');

        foreach ($objMdPetRelTpProcUnidade as $key => $obj) {

            $arrayUnidade['idUnidade'] = $obj->getNumIdUnidade();
            $arrayUnidade['siglaUnidade'] = $obj->getStrsiglaUnidade();
            $arrayUnidade['descricaoUnidade'] = $obj->getStrdescricaoUnidade();

        }

        $objMdPetTipoProcessoDTO = new MdPetTipoProcessoDTO();
        $objMdPetTipoProcessoDTO->setNumIdTipoProcessoPeticionamento($arrIdTipoProcessoPeticionamento, InfraDTO::$OPER_IN);
        $objMdPetTipoProcessoDTO->retNumIdTipoProcessoPeticionamento();
        $objMdPetTipoProcessoDTO->retStrNomeProcesso();


        $objMdPetTipoProcessoRN = new MdPetTipoProcessoRN();
        $objMdPetTipoProcesso = $objMdPetTipoProcessoRN->listar($objMdPetTipoProcessoDTO);

        foreach ($objMdPetTipoProcesso as $obj) {

            if (array_key_exists($obj->getNumIdTipoProcessoPeticionamento(), $arrayUnidade)) ;
            {

                if (!array_key_exists('NomeProcesso', $arrayUnidade)) {
                    $arrayUnidade['NomeProcesso'] = array();
                }
                array_push($arrayUnidade['NomeProcesso'], $obj->getStrNomeProcesso());

            }

        }


        $msg = "Não é permitido " . $acao . " esta Unidade, pois ela é utilizada pelo Módulo de Peticionamento e Intimação Eletrônicos.";
        $msg .= "Verifique as parametrizações no menu Administração > Peticionamento Eletrônico > Tipos para Peticionamento relativo aos Tipos de Processos:";
        $msg .= "\n\n* Tipo de processo:\n";

        foreach ($arrayUnidade['NomeProcesso'] as $tipoProcesso) {
            $msg .= "        - " . $tipoProcesso . "\n";
        }

        return $msg;

    }

    private function _retornaDocumentoPrincipalProcesso($objDTO)
    {
        
        $arrIdTipoProcessoPeticionamento = InfraArray::converterArrInfraDTO($objDTO, 'IdTipoProcessoPeticionamento');

        $objMdPetTipoProcessoDTO = new MdPetTipoProcessoDTO();
        $objMdPetTipoProcessoDTO->setNumIdTipoProcessoPeticionamento($arrIdTipoProcessoPeticionamento, InfraDTO::$OPER_IN);
        $objMdPetTipoProcessoDTO->retNumIdTipoProcessoPeticionamento();
        $objMdPetTipoProcessoDTO->retStrNomeProcesso();
        $objMdPetTipoProcessoDTO->retStrNomeSerie();
        $objMdPetTipoProcessoDTO->retNumIdSerie();
        $objMdPetTipoProcesso = (new MdPetTipoProcessoRN())->listar($objMdPetTipoProcessoDTO);

        $arrTpProcesso = [];

        foreach ($objMdPetTipoProcesso as $tpProcesso) {
            $arrTpProcesso[$tpProcesso->getNumIdTipoProcessoPeticionamento()] = [
                'NomeProcesso' => $tpProcesso->getStrNomeProcesso(),
                'Documento' => $tpProcesso->getStrNomeSerie(),
            ];
        }

        return $arrTpProcesso;

    }

    private function _retornaTipoDocEssenCompl($objDTO)
    {
        $arrIdTipoProcessoPeticionamento = InfraArray::converterArrInfraDTO($objDTO, 'IdTipoProcessoPeticionamento');
        $arrIdSerie = InfraArray::converterArrInfraDTO($objDTO, 'IdSerie');
        

        $objMdPetTipoProcessoDTO = new MdPetTipoProcessoDTO();
        $objMdPetTipoProcessoDTO->setNumIdTipoProcessoPeticionamento($arrIdTipoProcessoPeticionamento, InfraDTO::$OPER_IN);
        $objMdPetTipoProcessoDTO->retNumIdTipoProcessoPeticionamento();
        $objMdPetTipoProcessoDTO->retStrNomeProcesso();

        $objMdPetTipoProcessoRN = new MdPetTipoProcessoRN();
        $objMdPetTipoProcesso = $objMdPetTipoProcessoRN->listar($objMdPetTipoProcessoDTO);

        $arrProcesso = array();

        foreach ($objMdPetTipoProcesso as $objProcesso) {
            if (!array_key_exists($objProcesso->getNumIdTipoProcessoPeticionamento(), $arrProcesso)) {
                $arrProcesso[$objProcesso->getNumIdTipoProcessoPeticionamento()] = array();
            }
            if (!array_key_exists($objProcesso->getNumIdTipoProcessoPeticionamento(), $arrProcesso)) {
                $arrProcesso[$objProcesso->getNumIdTipoProcessoPeticionamento()]['NomeProcesso'] = array();
            }

            $arrProcesso[$objProcesso->getNumIdTipoProcessoPeticionamento()]['NomeProcesso'] = $objProcesso->getStrNomeProcesso();

        }

        $objMdPetRelTpProcSerieDTO = new MdPetRelTpProcSerieDTO();
        $objMdPetRelTpProcSerieDTO->setNumIdTipoProcessoPeticionamento($arrIdTipoProcessoPeticionamento, InfraDTO::$OPER_IN);
        $objMdPetRelTpProcSerieDTO->setNumIdSerie($arrIdSerie, InfraDTO::$OPER_IN);
        $objMdPetRelTpProcSerieDTO->retNumIdTipoProcessoPeticionamento();
        $objMdPetRelTpProcSerieDTO->retStrNomeSerie();

        $objMdPetRelTpProcSerieRn = new MdPetRelTpProcSerieRN();
        $objMdPetRelTpProcSerie = $objMdPetRelTpProcSerieRn->listar($objMdPetRelTpProcSerieDTO);

        foreach ($objMdPetRelTpProcSerie as $objProcSerie) {

            if (!array_key_exists('Documento', $arrProcesso[$objProcSerie->getNumIdTipoProcessoPeticionamento()])) {
                $arrProcesso[$objProcSerie->getNumIdTipoProcessoPeticionamento()]['Documento'] = array();
            }
            array_push($arrProcesso[$objProcSerie->getNumIdTipoProcessoPeticionamento()]['Documento'], $objProcSerie->getStrNomeSerie());

        }
        return $arrProcesso;

    }

    private function _retornaMsgTipoDocumento($arrObj, $acao)
    {

        $msg = 'Não é permitido ' . $acao . ' este Tipo de Documento, pois ele é utilizado pelo Módulo de Peticionamento e Intimação ';
        $msg .= 'Eletrônicos. Verifique as parametrizações no menu Administração > Peticionamento Eletrônico > Tipos para ';
        $msg .= "Peticionamento relativo aos Tipos de Processos:\n";

        for ($i = 0; $i < count($arrObj); $i++) {

            $msg .= "\n * " . $arrObj[$i]['NomeProcesso'];
            if (!is_array($arrObj[$i]['Documento'])) {
                $msg .= "\n   - " . $arrObj[$i]['Documento'];
            } else {
                for ($cont = 0; $cont < count($arrObj[$i]['Documento']); $cont++) {
                    $msg .= "\n   - " . $arrObj[$i]['Documento'][$cont];
                }
            }


            $msg .= "\n";
        }

        return $msg;

    }

    protected function verificarExistenciaTipoDocumentoConectado($arrObjSerieAPI)
    {

        $arrSerieAPI = $arrObjSerieAPI[0];
        $acao = $arrObjSerieAPI[1];
        $msg = '';
        $arrIds = array();
        $arrDocumento = array();

        foreach ($arrSerieAPI as $objSerieAPI) {
            $arrIds[] = $objSerieAPI->getIdSerie();
        }

        // Verifica se existe Documento principal no processo
        $objMdPetTipoProcessoDTO = new MdPetTipoProcessoDTO();
        $objMdPetTipoProcessoDTO->setNumIdSerie($arrIds, InfraDTO::$OPER_IN);
        $objMdPetTipoProcessoRN = new MdPetTipoProcessoRN();

        if ($objMdPetTipoProcessoRN->contar($objMdPetTipoProcessoDTO) > 0) {

            $objMdPetTipoProcessoDTO->retNumIdSerie();
            $objMdPetTipoProcessoDTO->retNumIdTipoProcessoPeticionamento();
            $objMdPetTipoProcesso = $objMdPetTipoProcessoRN->listar($objMdPetTipoProcessoDTO);

            $objMdPetTipoProcesso = $this->_retornaDocumentoPrincipalProcesso($objMdPetTipoProcesso);
            $existeDocumento = true;

        }


        // Verifica se existe Tipos dos Documentos Essenciais ou Tipos dos Documentos Complementares
        $objMdPetRelTpProcSerieDTO = new MdPetRelTpProcSerieDTO();
        $objMdPetRelTpProcSerieDTO->setNumIdSerie($arrIds, InfraDTO::$OPER_IN);
        $objMdPetRelTpProcSerieRN = new MdPetRelTpProcSerieRN();

        if ($objMdPetRelTpProcSerieRN->contar($objMdPetRelTpProcSerieDTO) > 0) {

            $objMdPetRelTpProcSerieDTO->retNumIdSerie();
            $objMdPetRelTpProcSerieDTO->retNumIdTipoProcessoPeticionamento();
            $objMdPetRelTpProcSerie = $objMdPetRelTpProcSerieRN->listar($objMdPetRelTpProcSerieDTO);

            $objMdPetRelTpProcSerie = $this->_retornaTipoDocEssenCompl($objMdPetRelTpProcSerie);

            if (isset($objMdPetTipoProcesso) && is_array($objMdPetTipoProcesso)) {
                foreach ($objMdPetRelTpProcSerie as $key => $doc) {
                    if (array_key_exists($key, $objMdPetRelTpProcSerie)) {
                        array_push($doc['Documento'], $objMdPetTipoProcesso[$key]['Documento']);
                        array_push($arrDocumento, $doc);
                    }
                }

            } else {
                foreach ($objMdPetRelTpProcSerie as $key => $doc) {
                    array_push($arrDocumento, $doc);
                }
            }

            $existeDocumento = true;

        } else {
            if (isset($objMdPetTipoProcesso) && is_array($objMdPetTipoProcesso)) {
                foreach ($objMdPetTipoProcesso as $key => $doc) {
                    array_push($arrDocumento, $doc);
                }
            }
        }

        if ($existeDocumento) {
            $msg = $this->_retornaMsgTipoDocumento($arrDocumento, $acao);
            return $msg;
        } else {

            $objMdPetIntSerieDTO = new MdPetIntSerieDTO();
            $objMdPetIntSerieDTO->setNumIdSerie($arrIds, InfraDTO::$OPER_IN);
            $objMdPetIntSerieRN = new MdPetIntSerieRN();

            $existeMdPetIntSerie = $objMdPetIntSerieRN->contar($objMdPetIntSerieDTO) > 0;
            $existeDocumento = $existeMdPetIntSerie;

            if ($existeDocumento) {
                $msg = "Não é permitido " . $acao . " este Tipo de Documento, pois ele é utilizado pelo Módulo de Peticionamento e Intimação ";
                $msg .= "Eletrônicos. Verifique as parametrizações no menu Administração > Peticionamento Eletrônico > Intimação Eletrônica > ";
                $msg .= "Tipos de Documentos para Intimação.";
                return $msg;
            }
        }

        $objMdPetVincRelSerieDTO = new MdPetVincRelSerieDTO();
        $objMdPetVincRelSerieRN = new MdPetVincRelSerieRN();

        $objMdPetVincRelSerieDTO->setNumIdSerie($arrIds, InfraDTO::$OPER_IN);
        $numRegistros = $objMdPetVincRelSerieRN->contar($objMdPetVincRelSerieDTO);

        if($numRegistros>0){
            $msg ="Não é permitido " . $acao . " este Tipo de Documento, pois ele é utilizado pelo Módulo de Peticionamento e Intimação Eletrônicos em Vínculo de Usuário Externo.";
            return $msg;
        }

        return $msg;

    }

    protected function verificarParametroTipoDocumentoConectado($arrObjSerieAPI)
    {
        $arrSerieAPI = $arrObjSerieAPI[0];
        $acao = $arrObjSerieAPI[1];
        $msg = '';
        $arrIds = array();

        foreach ($arrSerieAPI as $objSerieAPI) {
            $arrIds[] = $objSerieAPI->getIdSerie();
        }

        $objInfraParametro = new InfraParametro(BancoSEI::getInstance());

	    $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_CERTIDAO_INTIMACAO_CUMPRIDA');
	    $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_ELETRONICA_ESPECIAL');
	    $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_ELETRONICA_SIMPLES');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_RENUNCIA');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_RESTABELECIMENTO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_REVOGACAO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_PROCURACAO_SUSPENSAO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_RECIBO_PETICIONAMENTO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_VINC_FORMULARIO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_VINC_RESTABELECIMENTO');
        $arrayTiposDocumento[] = $objInfraParametro->getValor('MODULO_PETICIONAMENTO_ID_SERIE_VINC_SUSPENSAO');

        if (array_intersect($arrIds, array_map('intval', $arrayTiposDocumento))) {
	        return 'Não é possível ' . $acao . ' este Tipo de Documento, pois o seu ID ainda está associado a parâmetros afetos à geração de documentos do módulo SEI Peticionamento, Intimação e Procuração.';
        }
    }


    private function _verificaSituacaoRespondida($idsRelDest, $arrIdsRelDest){
        $objMdPetIntDestRespRN = new MdPetIntDestRespostaRN();

        $objMdPetIntDestRespDTO = new MdPetIntDestRespostaDTO();
        $objMdPetIntDestRespDTO->setNumIdMdPetIntRelDestinatario($idsRelDest, InfraDTO::$OPER_IN);
        $objMdPetIntDestRespDTO->retNumIdMdPetIntDestResposta();
        $objMdPetIntDestRespDTO->retNumIdMdPetIntRelDestinatario();

        $count = $objMdPetIntDestRespRN->contar($objMdPetIntDestRespDTO);

        if($count > 0)
        {
            $arrObjDTOResp = $objMdPetIntDestRespRN->listar($objMdPetIntDestRespDTO);

            foreach($arrObjDTOResp as $objDTO){
                $arrIdsRelDest[$objDTO->getNumIdMdPetIntRelDestinatario()] = MdPetIntimacaoRN::$INTIMACAO_RESPONDIDA;
            }
        }

        return $arrIdsRelDest;
    }

    /*
     * Realiza uma consulta verificando todas as situações das intimações, em cima dos ids enviados
     *
     */
    protected function retornaSituacoesIntimacoesConectado($arrDados){

        //Ids das situação (Vínculo de Intimação x Contato = MdPetIntRelDestinatario)
        $idsRelDest         = array_key_exists(0, $arrDados) ? $arrDados[0] : null;

        //Se for setado para TRUE irá retornar além das situações padrões, retornara uma situação para o prazo da resposta vencido.
        $addSitPrazoVencido = array_key_exists(1, $arrDados) ? $arrDados[1] : false;

        $arrIdsRelDest = array();

        if(!is_null($idsRelDest) && count($idsRelDest) > 0)
        {
            //Gera um array com o id do relacionamento do contato e intimação como Key
            $arrIdsRelDest = $this->_formatarArrayChaveIdRelDest($idsRelDest);

            //Verifica a primeira condicional-> Respondida
            $arrIdsRelDest = $this->_verificaSituacaoRespondida($idsRelDest, $arrIdsRelDest);

            // Remove os ids que já possuem situação identificada
            $idsRelDest = $this->_removerIdsSituacoesIdentificadas($idsRelDest, $arrIdsRelDest);

            // Verifica se Situacao é cumprida, prazo tácito, ou vencida
            $arrIdsRelDest = $this->_verificaSituacaoCumpridaEPrazoExterno($idsRelDest, $arrIdsRelDest, $addSitPrazoVencido);

        }

        //Retorna um array com todas as situações e como key o idRelDest da intimação
        return $arrIdsRelDest;
    }



    private function _verificaSituacaoCumpridaEPrazoExterno($idsRelDest, $arrIdsRelDest, $addSitPrazoVencido){
        if(count($idsRelDest) > 0) {
            $objMdPetIntAceiteDTO = new MdPetIntAceiteDTO();
            $objMdPetIntAceiteRN = new MdPetIntAceiteRN();

            $objMdPetIntAceiteDTO->setNumIdMdPetIntRelDestinatario($idsRelDest, InfraDTO::$OPER_IN);
            $objMdPetIntAceiteDTO->retNumIdMdPetIntRelDestinatario();
            $objMdPetIntAceiteDTO->retNumIdMdPetIntAceite();
            $objMdPetIntAceiteDTO->retStrTipoAceite();

            $count = $objMdPetIntAceiteRN->contar($objMdPetIntAceiteDTO);

            if ($count > 0) {
                $arrObjDTOAceite = $objMdPetIntAceiteRN->listar($objMdPetIntAceiteDTO);
                $idsIntimacoesCumpridas = array();

                foreach ($arrObjDTOAceite as $objDTO) {
                    $tipoAceite = $objDTO->getStrTipoAceite();
                    $acessoDireto = ($tipoAceite == MdPetIntimacaoRN::$TP_MANUAL_USUARIO_EXTERNO_ACEITE);
                    $arrIdsRelDest[$objDTO->getNumIdMdPetIntRelDestinatario()] = $acessoDireto ? MdPetIntimacaoRN::$INTIMACAO_CUMPRIDA_POR_ACESSO : MdPetIntimacaoRN::$INTIMACAO_CUMPRIDA_PRAZO;
                    array_push($idsIntimacoesCumpridas, $objDTO->getNumIdMdPetIntRelDestinatario());
                }
            }

            if ($addSitPrazoVencido) {
                $arrIdsRelDest = $this->_verificaSituacaoPrazoExternoVencido($idsIntimacoesCumpridas, $arrIdsRelDest);
            }
        }

        return $arrIdsRelDest;
    }

    private function _retornaObjPadraoIntRelTipoRespDest($idsIntimacoesCumpridas){
        $objMdPetIntRelRpDtDTO = new MdPetIntRelTipoRespDestDTO();
        $objMdPetIntRelRpDtDTO->setNumIdMdPetIntRelDest($idsIntimacoesCumpridas, InfraDTO::$OPER_IN);
        $objMdPetIntRelRpDtDTO->retNumIdMdPetIntRelDest();
        $objMdPetIntRelRpDtDTO->retDthDataProrrogada();
        $objMdPetIntRelRpDtDTO->retDthDataLimite();

        return $objMdPetIntRelRpDtDTO;
    }

    private function _verificaSituacaoPrazoExternoVencido($idsIntimacoesCumpridas, $arrIdsRelDest)
    {
        $objMdPetIntRelRpDtRN = new MdPetIntRelTipoRespDestRN();
        $arrControle          = array();
        $arrControleIntResp   = array();

        if(count($idsIntimacoesCumpridas) > 0)
        {
            //Verifica quais intimações devem possuir resposta
            $objMdPetIntRelRpDtDTO2 = $this->_retornaObjPadraoIntRelTipoRespDest($idsIntimacoesCumpridas);
            $arrDadosComResposta = $objMdPetIntRelRpDtRN->listar($objMdPetIntRelRpDtDTO2);
            $arrControleIntResp  = count($arrDadosComResposta) > 0 ? InfraArray::converterArrInfraDTO($arrDadosComResposta, 'IdMdPetIntRelDest') : array();
            $arrControleIntResp = array_unique($arrControleIntResp);

            $dtAtual = InfraData::getStrDataHoraAtual();
            $objMdPetIntRelRpDtRN = new MdPetIntRelTipoRespDestRN();
            $objMdPetIntRelRpDtDTO = $this->_retornaObjPadraoIntRelTipoRespDest($idsIntimacoesCumpridas);
            $objMdPetIntRelRpDtDTO->adicionarCriterio(array('DataProrrogada', 'DataLimite'),
                array(InfraDTO::$OPER_MAIOR, InfraDTO::$OPER_MAIOR),
                array($dtAtual, $dtAtual), array(InfraDTO::$OPER_LOGICO_OR));

            $count = $objMdPetIntRelRpDtRN->contar($objMdPetIntRelRpDtDTO);

            if ($count > 0)
            {
                $arrObjDTOPrazoVenc = $objMdPetIntRelRpDtRN->listar($objMdPetIntRelRpDtDTO);

                foreach ($arrObjDTOPrazoVenc as $objDTO)
                {
                    //Verifica se não possue a data solicitada
                    if(!array_key_exists($objDTO->getNumIdMdPetIntRelDest(), $arrControle))
                    {
                        $arrControle[$objDTO->getNumIdMdPetIntRelDest()] = 0;
                    }
                }
            }



            foreach($idsIntimacoesCumpridas as $idIntimacaoCumprida){

                $existeRespostaValida = array_key_exists($idIntimacaoCumprida, $arrControle);
                $precisaResposta      = in_array($idIntimacaoCumprida, $arrControleIntResp);

                if((!$existeRespostaValida) && $precisaResposta){

                    $arrIdsRelDest[$idIntimacaoCumprida] = MdPetIntimacaoRN::$INTIMACAO_PRAZO_VENCIDO;
                }
            }
        }

        return $arrIdsRelDest;
    }

    private function _removerIdsSituacoesIdentificadas($idsRelDest, $arrIdsRelDest){
        $ids = array();

        foreach($idsRelDest as $key => $id){
            //Condição para verificar se o id deve ser adicionado ou não
            $addSituacao = array_key_exists($id, $arrIdsRelDest) && $arrIdsRelDest[$id] == MdPetIntimacaoRN::$INTIMACAO_PENDENTE;
            if($addSituacao){
                array_push($ids, $id);
            }
        }

        return $ids;
    }

    private function _formatarArrayChaveIdRelDest($idsRelDest, $situacao = true){
        $arrRetorno = array();

        foreach($idsRelDest as $idRel){
            if($situacao) {
                $arrRetorno[$idRel] = MdPetIntimacaoRN::$INTIMACAO_PENDENTE;
            }else{
                $arrRetorno[$idRel] = 'N';
            }
        }

        return $arrRetorno;
    }

    protected function retornarArrIntimacaoAnexoConectado($idsRelDest)
    {
        $arrIdsRelDest = array();

        if (!is_null($idsRelDest) && count($idsRelDest) > 0) {
            //Gera um array com o id do relacionamento do contato e intimação como Key
            $arrIdsRelDest = $this->_formatarArrayChaveIdRelDest($idsRelDest, false);

            //Busca todas as intimações que possuem anexo
            $arrObjMdPetRelDestDTO = $this->_buscaIntimacoesComAnexo($idsRelDest);

            foreach ($arrIdsRelDest as $keyId => $idRelDest) {
                foreach ($arrObjMdPetRelDestDTO as $objDTO){
                    if($keyId == $objDTO->getNumIdMdPetIntRelDestinatario()){
                        $arrIdsRelDest[$keyId]= 'S';
                    }
                }
            }
        }

        return $arrIdsRelDest;

    }

    private function _buscaIntimacoesComAnexo($idsRelDest)
    {
        $objMdPetIntRelDestRN  = new MdPetIntRelDestinatarioRN();
        $objMdPetIntRelDestDTO = new MdPetIntRelDestinatarioDTO();
        $objMdPetIntRelDestDTO->setNumIdMdPetIntRelDestinatario($idsRelDest, InfraDTO::$OPER_IN);
        $objMdPetIntRelDestDTO->setStrSinPrincipalDoc('N');
        $objMdPetIntRelDestDTO->retNumIdMdPetIntRelDestinatario();

        $arrRetorno = $objMdPetIntRelDestRN->listar($objMdPetIntRelDestDTO);

        return $arrRetorno;
    }

    public function formatarArrSituacoes($arrSituacoes){

        $arrRetorno     = array();

        $arrIdsRelDest = array();
        foreach($arrSituacoes as $idRelDest => $idSituacaoIntimacao) {

            if (array_key_exists($idSituacaoIntimacao, $arrRetorno)) {
                $arrDados = $arrRetorno[$idSituacaoIntimacao];
                $arrDados[]= $idRelDest;
                $arrRetorno[$idSituacaoIntimacao] = $arrDados;
            } else {
                $arrRetorno[$idSituacaoIntimacao] = array($idRelDest);
            }
        }

        return $arrRetorno;
    }

    public function retornarArrTiposPeticionamento(){
        $arrRetorno = array();

        $arrRetorno[MdPetReciboRN::$TP_RECIBO_NOVO] = MdPetReciboRN::$STR_TP_RECIBO_NOVO;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_INTERCORRENTE] = MdPetReciboRN::$STR_TP_RECIBO_INTERCORRENTE;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_RESPOSTA_INTIMACAO] = MdPetReciboRN::$STR_TP_RECIBO_RESPOSTA_INTIMACAO;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_RESPONSAVEL_LEGAL_INICIAL] = MdPetReciboRN::$STR_TP_RECIBO_RESPONSAVEL_LEGAL_INICIAL;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_RESPONSAVEL_LEGAL_ALTERACAO] = MdPetReciboRN::$STR_TP_RECIBO_RESPONSAVEL_LEGAL_ALTERACAO;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_ATUALIZACAO_ATOS_CONSTITUTIVOS] = MdPetReciboRN::$STR_TP_RECIBO_ATUALIZACAO_ATOS_CONSTITUTIVOS;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_PROCURACAO_ELETRONICA_EMISSAO] = MdPetReciboRN::$STR_TP_RECIBO_PROCURACAO_ELETRONICA_EMISSAO;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_PROCURACAO_ELETRONICA_REVOGACAO] = MdPetReciboRN::$STR_TP_RECIBO_PROCURACAO_ELETRONICA_REVOGACAO;
        $arrRetorno[MdPetReciboRN::$TP_RECIBO_PROCURACAO_ELETRONICA_RENUNCIA] = MdPetReciboRN::$STR_TP_RECIBO_PROCURACAO_ELETRONICA_RENUNCIA;

        return $arrRetorno;
    }

    public function getTipoPeticionamento($chave, $addPreposicao = false){
        $strRetorno = '';
        $arr = $this->retornarArrTiposPeticionamento();

        if(!is_null($chave)) {
            $strRetorno = array_key_exists($chave, $arr) ? $arr[$chave] : null;

            if (!is_null($strRetorno) && $addPreposicao) {
                $strRetorno = 'de ' . $strRetorno;
            }
        }

        return $strRetorno;
    }

    public function getObjUnidadePorId($idUnidade, $getUndInativas = true){
        try {
            if(!is_null($idUnidade)) {
                $objUnidadeDTO = new UnidadeDTO();
                $objUnidadeDTO->retTodos();
                if ($getUndInativas) {
                    $objUnidadeDTO->setBolExclusaoLogica(false);
                }
                $objUnidadeDTO->setNumIdUnidade($idUnidade);
                $objUnidadeRN = new UnidadeRN();
                $objDTORetorno = $objUnidadeRN->consultarRN0125($objUnidadeDTO);

                return $objDTORetorno;
            }
        }catch(Exception $e){
            throw new InfraException('Não foi possível consultar a Unidade.',$e);
        }
    }

}
