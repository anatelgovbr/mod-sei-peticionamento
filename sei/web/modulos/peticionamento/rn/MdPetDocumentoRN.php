<?php
/**
* ANATEL
*
* 28/06/2016 - criado por marcelo.bezerra - CAST
*
*/

require_once dirname(__FILE__).'/../../../SEI.php';

class MdPetDocumentoRN extends InfraRN { 
	
	public function __construct() {
		
		//session_start();
		
		//////////////////////////////////////////////////////////////////////////////
		InfraDebug::getInstance()->setBolLigado(true);
		InfraDebug::getInstance()->setBolDebugInfra(true);
		InfraDebug::getInstance()->limpar();
		//////////////////////////////////////////////////////////////////////////////
		
		parent::__construct ();
	}
	
	protected function inicializarObjInfraIBanco() {
		return BancoSEI::getInstance ();
	}
	
	public function assinar(AssinaturaDTO $objAssinaturaDTO){
	
		$arrObjAssinaturaDTO = $this->assinarInterno($objAssinaturaDTO);
	
		if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_SENHA){
	
			$objIndexacaoDTO = new IndexacaoDTO();
			$objIndexacaoDTO->setArrIdProtocolos(InfraArray::converterArrInfraDTO($objAssinaturaDTO->getArrObjDocumentoDTO(),'IdDocumento'));
			$objIndexacaoDTO->setStrStaOperacao(IndexacaoRN::$TO_PROTOCOLO_METADADOS);
	
			$objIndexacaoRN = new IndexacaoRN();
			$objIndexacaoRN->indexarProtocolo($objIndexacaoDTO);
		}
	
		return $arrObjAssinaturaDTO;
	}
	
	protected function assinarInternoControlado(AssinaturaDTO $objAssinaturaDTO) {
		try{
	
			global $SEI_MODULOS;
	
			//Valida Permissao
			$objAssinaturaDTOAuditoria = clone($objAssinaturaDTO);
			$objAssinaturaDTOAuditoria->unSetStrSenhaUsuario();
	
			SessaoSEI::getInstance()->validarAuditarPermissao('documento_assinar',__METHOD__,$objAssinaturaDTOAuditoria);
	
			//Regras de Negocio
			$objInfraException = new InfraException();
	
			$objInfraParametro = new InfraParametro(BancoSEI::getInstance());
	
			$objUsuarioDTOPesquisa = new UsuarioDTO();
			$objUsuarioDTOPesquisa->setBolExclusaoLogica(false);
			$objUsuarioDTOPesquisa->retNumIdUsuario();
			$objUsuarioDTOPesquisa->retStrSigla();
			$objUsuarioDTOPesquisa->retStrNome();
            $objUsuarioDTOPesquisa->retStrNomeRegistroCivil();
            $objUsuarioDTOPesquisa->retStrNomeSocial();
			$objUsuarioDTOPesquisa->retDblCpfContato();
			$objUsuarioDTOPesquisa->retStrStaTipo();
			$objUsuarioDTOPesquisa->retStrSenha();
			$objUsuarioDTOPesquisa->retNumIdContato();
			$objUsuarioDTOPesquisa->setNumIdUsuario($objAssinaturaDTO->getNumIdUsuario());
	
			$objUsuarioRN = new UsuarioRN();
			$objUsuarioDTO = $objUsuarioRN->consultarRN0489($objUsuarioDTOPesquisa);
	
			if ($objUsuarioDTO==null){
				throw new InfraException('Assinante não cadastrado como usuário do sistema.');
			}

            $objUsuarioDTO->setStrNome(SeiINT::formatarNomeSocial($objUsuarioDTO->getStrNomeRegistroCivil(), $objUsuarioDTO->getStrNomeSocial()));
	
			if ($objUsuarioDTO->getStrStaTipo()==UsuarioRN::$TU_EXTERNO_PENDENTE){
				$objInfraException->lancarValidacao('Usuário externo '.$objUsuarioDTO->getStrSigla().' não foi liberado.');
			}
	
			if ($objUsuarioDTO->getStrStaTipo()!=UsuarioRN::$TU_SIP && $objUsuarioDTO->getStrStaTipo()!=UsuarioRN::$TU_EXTERNO){
				throw new InfraException('Tipo do usuário ['.$objUsuarioDTO->getStrStaTipo().'] inválido para assinatura.');
			}
	
			if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_CERTIFICADO_DIGITAL &&
					InfraString::isBolVazia($objUsuarioDTO->getDblCpfContato()) &&
					$objInfraParametro->getValor('SEI_HABILITAR_VALIDACAO_CPF_CERTIFICADO_DIGITAL')=='1'){
						$objInfraException->lancarValidacao('Assinante não possui CPF cadastrado.');
			}
	
			if (SessaoSEI::getInstance()->getNumIdUsuario()==$objAssinaturaDTO->getNumIdUsuario()){
				$objUsuarioDTOLogado = clone($objUsuarioDTO);
			}else{
				$objUsuarioDTOPesquisa->setNumIdUsuario(SessaoSEI::getInstance()->getNumIdUsuario());
				$objUsuarioDTOLogado = $objUsuarioRN->consultarRN0489($objUsuarioDTOPesquisa);
			}
			
			$docDTOVerificacao = $objAssinaturaDTO->getArrObjDocumentoDTO()[0];
						
			if( $docDTOVerificacao != null 
				&& 	$docDTOVerificacao->isSetStrDescricaoTipoConferencia() 
				&& $docDTOVerificacao->getStrDescricaoTipoConferencia() == "do próprio documento nato-digital"  ){
				    
					//instanciando RN especifica, para viabilizar customizaçao da tarja de assinatura para documentos do tipo nato-digital
					$objAssinaturaRN = new MdPetAssinaturaRN();
				
			} else {
				
				    $objAssinaturaRN = new AssinaturaRN();
			}
				
			$objSecaoDocumentoRN = new SecaoDocumentoRN();
	
			$arrIdDocumentoAssinatura = array_unique(InfraArray::converterArrInfraDTO($objAssinaturaDTO->getArrObjDocumentoDTO(),'IdDocumento'));
	
			//verifica permissão de acesso ao documento
			$objPesquisaProtocoloDTO = new PesquisaProtocoloDTO();
			$objPesquisaProtocoloDTO->setStrStaTipo(ProtocoloRN::$TPP_DOCUMENTOS);
			$objPesquisaProtocoloDTO->setStrStaAcesso(ProtocoloRN::$TAP_TODOS);
			$objPesquisaProtocoloDTO->setDblIdProtocolo($arrIdDocumentoAssinatura);
	
			$objProtocoloRN = new ProtocoloRN();
			$arrObjProtocoloDTO = $objProtocoloRN->pesquisarRN0967($objPesquisaProtocoloDTO);
	
			$numDocOrigem = count($arrIdDocumentoAssinatura);
			$numDocEncontrado = count($arrObjProtocoloDTO);
			$n = $numDocOrigem - $numDocEncontrado;
	
			if ($n == 1){
				if ($numDocOrigem == 1){
					$objInfraException->lancarValidacao('Documento não encontrado para assinatura.');
				}else{
					$objInfraException->lancarValidacao('Um documento não está mais disponível para assinatura.');
				}
			}else if ($n > 1){
				$objInfraException->lancarValidacao($n.' documentos não estão mais disponíveis para assinatura.');
			}
		
			$objProtocoloDTOProcedimento = new ProtocoloDTO();
			$objProtocoloDTOProcedimento->retStrProtocoloFormatado();
			$objProtocoloDTOProcedimento->retStrStaEstado();
			$objProtocoloDTOProcedimento->retStrSinEliminado();
			$objProtocoloDTOProcedimento->setDblIdProtocolo(InfraArray::converterArrInfraDTO($arrObjProtocoloDTO,'IdProcedimentoDocumento'),InfraDTO::$OPER_IN);
	
			$objProtocoloRN = new ProtocoloRN();
			$arrObjProtocoloDTOProcedimentos = $objProtocoloRN->listarRN0668($objProtocoloDTOProcedimento);
	
			$objProcedimentoRN = new ProcedimentoRN();
			foreach($arrObjProtocoloDTOProcedimentos as $objProtocoloDTOProcedimento){
				$objProcedimentoRN->verificarEstadoProcedimento($objProtocoloDTOProcedimento);
			}
	
	
			$objAcessoExternoRN = new AcessoExternoRN();
	
			foreach($arrObjProtocoloDTO as $objProtocoloDTO){
	
				if ($objProtocoloDTO->getStrStaEstado()==ProtocoloRN::$TE_DOCUMENTO_CANCELADO){
	
					$objInfraException->adicionarValidacao('Documento '.$objProtocoloDTO->getStrProtocoloFormatado().' foi cancelado.');
	
				}else if ($objUsuarioDTOLogado->getStrStaTipo()==UsuarioRN::$TU_SIP && $objProtocoloDTO->getNumCodigoAcesso() < 0){
	
					$objInfraException->adicionarValidacao('Usuário '.$objUsuarioDTOLogado->getStrSigla().' não possui acesso ao documento '.$objProtocoloDTO->getStrProtocoloFormatado().'.');
	
					//só valida se o usuário externo estiver logado pois ele pode estar na instituição para assinar através do login de outro usuário
				}elseif ($objUsuarioDTO->getStrStaTipo()==UsuarioRN::$TU_EXTERNO && $objUsuarioDTO->getNumIdUsuario()==$objUsuarioDTOLogado->getNumIdUsuario()){
	
					$objAcessoExternoDTO = new AcessoExternoDTO();
					$objAcessoExternoDTO->retNumIdAcessoExterno();
					$objAcessoExternoDTO->setNumIdContatoParticipante($objUsuarioDTO->getNumIdContato());
					$objAcessoExternoDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
					$objAcessoExternoDTO->setStrStaTipo(AcessoExternoRN::$TA_ASSINATURA_EXTERNA);
					$objAcessoExternoDTO->setNumMaxRegistrosRetorno(1);
	
					if ($objAcessoExternoRN->consultar($objAcessoExternoDTO) == null){
						$objInfraException->adicionarValidacao('Usuário externo '.$objUsuarioDTO->getStrSigla().' não recebeu liberação para assinar o documento '.$objProtocoloDTO->getStrProtocoloFormatado().'.');
					}
				}
	
				if ($objProtocoloDTO->getStrStaProtocolo()==ProtocoloRN::$TP_DOCUMENTO_GERADO){
					if ($objProtocoloDTO->getStrSinPublicado()=='S'){
						$objInfraException->adicionarValidacao('Documento '.$objProtocoloDTO->getStrProtocoloFormatado().' já foi publicado.');
					}
	
					if ($objProtocoloDTO->getStrStaDocumentoDocumento()==DocumentoRN::$TD_FORMULARIO_AUTOMATICO){
						$objInfraException->adicionarValidacao('Formulário '.$objProtocoloDTO->getStrProtocoloFormatado().' não pode receber assinatura.');
					}
	
					if ($objProtocoloDTO->getStrStaDocumentoDocumento()==DocumentoRN::$TD_EDITOR_EDOC){
						$objInfraException->adicionarValidacao('Não é possível assinar documentos gerados pelo e-Doc ('.$objProtocoloDTO->getStrProtocoloFormatado().').');
					}
				}
	
				$dto = new AssinaturaDTO();
				$dto->retStrNomeUsuario();
				$dto->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
				$dto->setNumIdUsuario($objAssinaturaDTO->getNumIdUsuario());
				$dto = $objAssinaturaRN->consultarRN1322($dto);
	
				if ($dto != null){
					$objInfraException->adicionarValidacao('Documento '.$objProtocoloDTO->getStrProtocoloFormatado().' já foi assinado por "'.$dto->getStrNomeUsuario().'".');
				}
	
				if ($objProtocoloDTO->getStrStaDocumentoDocumento()==DocumentoRN::$TD_EDITOR_INTERNO) {
					$objSecaoDocumentoDTO = new SecaoDocumentoDTO();
					$objSecaoDocumentoDTO->retNumIdSecaoDocumento();
					$objSecaoDocumentoDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
					$objSecaoDocumentoDTO->setStrSinAssinatura('S');
					$objSecaoDocumentoDTO->setNumMaxRegistrosRetorno(1);
	
					if ($objSecaoDocumentoRN->consultar($objSecaoDocumentoDTO) == null) {
						$objInfraException->adicionarValidacao('Documento ' . $objProtocoloDTO->getStrProtocoloFormatado() . ' não contém seção de assinatura.');
					}
				}
	
				if ($objProtocoloDTO->getStrStaProtocolo()==ProtocoloRN::$TP_DOCUMENTO_RECEBIDO && $objProtocoloDTO->getNumIdTipoConferenciaDocumento()==null){
					$objInfraException->adicionarValidacao('Documento ' . $objProtocoloDTO->getStrProtocoloFormatado() . ' não possui Tipo de Conferência informado.');
				}
			}
	
			$objInfraException->lancarValidacoes();
	
			$objInfraException->lancarValidacoes();
	
			if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_SENHA){
	
				if ($objUsuarioDTO->getStrStaTipo()==UsuarioRN::$TU_SIP){
	
					$objInfraSip = new InfraSip(SessaoSEI::getInstance());
					$objInfraSip->autenticar($objAssinaturaDTO->getNumIdOrgaoUsuario(),
							$objAssinaturaDTO->getNumIdUsuario(),
							$objUsuarioDTO->getStrSigla(),
							$objAssinaturaDTO->getStrSenhaUsuario());
	
				}else{
	
					$bcrypt = new InfraBcrypt();
//					if (!$bcrypt->verificar(md5($objAssinaturaDTO->getStrSenhaUsuario()), $objUsuarioDTO->getStrSenha())) {
//						$objInfraException->lancarValidacao('Senha inválida.');
//					}
	
				}
			}
	
			foreach($arrObjProtocoloDTO as $objProtocoloDTO){
				
				if ($objProtocoloDTO->getStrStaProtocolo()==ProtocoloRN::$TP_DOCUMENTO_GERADO){
				
					if ($objProtocoloDTO->getStrSinAssinado()=='N'){
	
						if ($objProtocoloDTO->getStrStaDocumentoDocumento()==DocumentoRN::$TD_EDITOR_INTERNO) {
		
							/////////
							$objEditorDTO = new EditorDTO();
							$objEditorDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
							$objEditorDTO->setNumIdBaseConhecimento(null);
							$objEditorDTO->setStrSinCabecalho('S');
							$objEditorDTO->setStrSinRodape('S');
							$objEditorDTO->setStrSinIdentificacaoVersao('N');
							$objEditorDTO->setStrSinCarimboPublicacao('S');

							$objEditorRN = new EditorRN();
							$strDocumentoHTML = $objEditorRN->consultarHtmlVersao($objEditorDTO);
	
						}else if ($objProtocoloDTO->getStrStaDocumentoDocumento()==DocumentoRN::$TD_FORMULARIO_GERADO){
	
							$dto = new DocumentoDTO();
							$dto->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
							$strDocumentoHTML = (new DocumentoRN())->consultarHtmlFormulario($dto);
	
						}
	
						$objDocumentoConteudoDTO = new DocumentoConteudoDTO();
						$objDocumentoConteudoDTO->setStrConteudoAssinatura($strDocumentoHTML);
						$objDocumentoConteudoDTO->setStrCrcAssinatura(strtoupper(hash('crc32b', $strDocumentoHTML)));
						$this->gerarQrCode($objProtocoloDTO, $objDocumentoConteudoDTO);
						$objDocumentoConteudoDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
	
						$objDocumentoConteudoBD = new DocumentoConteudoBD($this->getObjInfraIBanco());
						$objDocumentoConteudoBD->alterar($objDocumentoConteudoDTO);
	
					}
	
				}
				
				else{
	
					$objAnexoDTO = new AnexoDTO();
					$objAnexoDTO->retNumIdAnexo();
					$objAnexoDTO->retDthInclusao();
					$objAnexoDTO->setDblIdProtocolo($objProtocoloDTO->getDblIdProtocolo());
	
					$objAnexoRN = new AnexoRN();
					$objAnexoDTO = $objAnexoRN->consultarRN0736($objAnexoDTO);
	
					if ($objAnexoDTO==null){
						$objInfraException->lancarValidacao('Documento '.$objProtocoloDTO->getStrProtocoloFormatado().' não possui anexo associado.');
					}
	
					$objDocumentoConteudoBD = new DocumentoConteudoBD($this->getObjInfraIBanco());
	
					$objDocumentoConteudoDTO = new DocumentoConteudoDTO();
					$objDocumentoConteudoDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
	
					if ($objDocumentoConteudoBD->contar($objDocumentoConteudoDTO) == 0){
						$objDocumentoConteudoDTO->setStrConteudo(null);
						$objDocumentoConteudoDTO->setStrConteudoAssinatura(null);
						$objDocumentoConteudoDTO->setStrCrcAssinatura(strtoupper(hash_file('crc32b', $objAnexoRN->obterLocalizacao($objAnexoDTO))));
						$this->gerarQrCode($objProtocoloDTO, $objDocumentoConteudoDTO);
						$objDocumentoConteudoBD->cadastrar($objDocumentoConteudoDTO);
					}else{
						$objDocumentoConteudoDTO->setStrCrcAssinatura(strtoupper(hash_file('crc32b', $objAnexoRN->obterLocalizacao($objAnexoDTO))));
						$this->gerarQrCode($objProtocoloDTO, $objDocumentoConteudoDTO);
						$objDocumentoConteudoBD->alterar($objDocumentoConteudoDTO);
					}
				}
			}
	
			$objTarjaAssinaturaDTO = new TarjaAssinaturaDTO();
			$objTarjaAssinaturaDTO->retNumIdTarjaAssinatura();

            if ($objUsuarioDTO->getStrStaTipo() == UsuarioRN::$TU_EXTERNO) {
                $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura( MdPetAssinaturaRN::$TT_ASSINATURA_SENHA_PETICIONAMENTO );
            } else {
                if ($objProtocoloDTO->getStrStaProtocolo()==ProtocoloRN::$TP_DOCUMENTO_GERADO) {
                    if ($objAssinaturaDTO->getStrStaFormaAutenticacao() == AssinaturaRN::$TA_SENHA) {
                        $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura(TarjaAssinaturaRN::$TT_ASSINATURA_SENHA);
                        // $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura(TarjaAssinaturaRN::$TT_AUTENTICACAO_SENHA);
                    } else {
                        $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura(TarjaAssinaturaRN::$TT_ASSINATURA_CERTIFICADO_DIGITAL);
                    }
                }else{

                    //CUSTOMIZACAO DA TARJA DE ASSINATURA PARA DOC ANEXO NATO-DIGITAL
                    $arrDocs = $objAssinaturaDTO->getArrObjDocumentoDTO();

                    if( is_array( $arrDocs ) && count( $arrDocs ) > 0 ) {

                        $documentoDTOParaAssinar = $arrDocs[0];

                        if( $documentoDTOParaAssinar->isSetStrDescricaoTipoConferencia()
                            && $documentoDTOParaAssinar->getStrDescricaoTipoConferencia() == "do próprio documento nato-digital" ){

                            //vai usar tarja customizada
                            $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura( MdPetAssinaturaRN::$TT_ASSINATURA_SENHA_PETICIONAMENTO );

                        } else {

                            //vai usar a tarja normal
                            $objTarjaAssinaturaDTO->setStrStaTarjaAssinatura(TarjaAssinaturaRN::$TT_AUTENTICACAO_SENHA);

                        }
                    }

                }
            }
	

				
			$objTarjaAssinaturaRN = new TarjaAssinaturaRN();
			$objTarjaAssinaturaDTO = $objTarjaAssinaturaRN->consultar($objTarjaAssinaturaDTO);

			$objAtividadeRN = new AtividadeRN();
			$arrObjAssinaturaDTO = array();
			$arrObjDocumentoDTOCredencialAssinatura = array();
			foreach($arrObjProtocoloDTO as $objProtocoloDTO){
	
				$numIdAtividade = null;
				if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_SENHA){
	
					//lança tarefa de assinatura
					$arrObjAtributoAndamentoDTO = array();
					$objAtributoAndamentoDTO = new AtributoAndamentoDTO();
					$objAtributoAndamentoDTO->setStrNome('DOCUMENTO');
					$objAtributoAndamentoDTO->setStrValor($objProtocoloDTO->getStrProtocoloFormatado());
					$objAtributoAndamentoDTO->setStrIdOrigem($objProtocoloDTO->getDblIdProtocolo());
					$arrObjAtributoAndamentoDTO[] = $objAtributoAndamentoDTO;
	
					$objAtributoAndamentoDTO = new AtributoAndamentoDTO();
					$objAtributoAndamentoDTO->setStrNome('USUARIO');
					$objAtributoAndamentoDTO->setStrValor($objUsuarioDTO->getStrSigla().'¥'.$objUsuarioDTO->getStrNome());
					$objAtributoAndamentoDTO->setStrIdOrigem($objUsuarioDTO->getNumIdUsuario());
					$arrObjAtributoAndamentoDTO[] = $objAtributoAndamentoDTO;
	
					//Define se o propósito da operação é assinar ou autenticar o documento
					$numIdTarefaAssinatura = TarefaRN::$TI_ASSINATURA_DOCUMENTO;
					if($objProtocoloDTO->getStrStaProtocolo() == ProtocoloRN::$TP_DOCUMENTO_RECEBIDO) {
						$numIdTarefaAssinatura = TarefaRN::$TI_AUTENTICACAO_DOCUMENTO;
					}
	
					$objAtividadeDTO = new AtividadeDTO();
					$objAtividadeDTO->setDblIdProtocolo($objProtocoloDTO->getDblIdProcedimentoDocumento());
					$objAtividadeDTO->setNumIdUnidade(SessaoSEI::getInstance()->getNumIdUnidadeAtual());
					$objAtividadeDTO->setNumIdTarefa($numIdTarefaAssinatura);
					$objAtividadeDTO->setArrObjAtributoAndamentoDTO($arrObjAtributoAndamentoDTO);
	
					$objAtividadeDTO = $objAtividadeRN->gerarInternaRN0727($objAtividadeDTO);
					$numIdAtividade = $objAtividadeDTO->getNumIdAtividade();
				}
	
				//remove ocorrência pendente, se existir
				$dto = new AssinaturaDTO();
				$dto->retNumIdAssinatura();
				$dto->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
				$dto->setNumIdUsuario($objAssinaturaDTO->getNumIdUsuario());
				$dto->setBolExclusaoLogica(false);
				$dto->setStrSinAtivo('N');
				$dto = $objAssinaturaRN->consultarRN1322($dto);
	
				if ($dto!=null){
					$objAssinaturaRN->excluirRN1321(array($dto));
				}
	
				$dto = new AssinaturaDTO();
				$dto->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
				$dto->setStrProtocoloDocumentoFormatado($objProtocoloDTO->getStrProtocoloFormatado());
				$dto->setNumIdUsuario($objAssinaturaDTO->getNumIdUsuario());
				$dto->setNumIdUnidade(SessaoSEI::getInstance()->getNumIdUnidadeAtual());
				$dto->setNumIdAtividade($numIdAtividade);
				$dto->setNumIdTarjaAssinatura($objTarjaAssinaturaDTO->getNumIdTarjaAssinatura());
				$dto->setStrSiglaUsuario($objUsuarioDTO->getStrSigla());
				$dto->setStrNome($objUsuarioDTO->getStrNome());
				$dto->setStrTratamento($objAssinaturaDTO->getStrCargoFuncao());
				$dto->setDblCpf($objUsuarioDTO->getDblCpfContato());
				$dto->setStrStaFormaAutenticacao($objAssinaturaDTO->getStrStaFormaAutenticacao());
				$dto->setStrP7sBase64(null);
	
				if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_CERTIFICADO_DIGITAL){
					$dto->setStrSinAtivo('N');
				}else{
					$dto->setStrSinAtivo('S');
				}
	
				$arrObjAssinaturaDTO[] = $objAssinaturaRN->cadastrarRN1319($dto);
	
				if ($objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_SENHA && $objProtocoloDTO->getStrSinCredencialAssinatura()=='S'){
					$objDocumentoDTO = new DocumentoDTO();
					$objDocumentoDTO->setDblIdDocumento($objProtocoloDTO->getDblIdProtocolo());
					$arrObjDocumentoDTOCredencialAssinatura[] = $objDocumentoDTO;
				}
			}
	
			if (count($arrObjDocumentoDTOCredencialAssinatura)){
				$objAtividadeRN->concluirCredencialAssinatura($arrObjDocumentoDTOCredencialAssinatura);
			}
	
			if (count($SEI_MODULOS) && $objAssinaturaDTO->getStrStaFormaAutenticacao()==AssinaturaRN::$TA_SENHA){
				$arrObjDocumentoAPI = array();
				foreach($arrObjProtocoloDTO as $objProtocoloDTO){
					$objDocumentoAPI = new DocumentoAPI();
					$objDocumentoAPI->setIdDocumento($objProtocoloDTO->getDblIdProtocolo());
					$objDocumentoAPI->setNumeroProtocolo($objProtocoloDTO->getStrProtocoloFormatado());
					$objDocumentoAPI->setIdSerie($objProtocoloDTO->getNumIdSerieDocumento());
					$objDocumentoAPI->setIdUnidadeGeradora($objProtocoloDTO->getNumIdUnidadeGeradora());
					$objDocumentoAPI->setTipo($objProtocoloDTO->getStrStaProtocolo());
					$objDocumentoAPI->setSubTipo($objProtocoloDTO->getStrStaDocumentoDocumento());
					$objDocumentoAPI->setNivelAcesso($objProtocoloDTO->getStrStaNivelAcessoGlobal());
					$arrObjDocumentoAPI[] = $objDocumentoAPI;
				}
	
				foreach($SEI_MODULOS as $seiModulo){
					$seiModulo->executar('assinarDocumento', $arrObjDocumentoAPI);
				}
			}
	
	
			return $arrObjAssinaturaDTO;
	
		}catch(Exception $e){
			throw new InfraException('Erro assinando documento.',$e);
		}
	}
	
	private function gerarQrCode(ProtocoloDTO $objProtocoloDTO, DocumentoConteudoDTO $objDocumentoConteudoDTO){
		try{
	
			$objAnexoRN = new AnexoRN();
			$strArquivoQRCaminhoCompleto = DIR_SEI_TEMP.'/'.$objAnexoRN->gerarNomeArquivoTemporario();
			$strUrlVerificacao = ConfiguracaoSEI::getInstance()->getValor('SEI','URL').'/controlador_externo.php?acao=documento_conferir&id_orgao_acesso_externo='.$objProtocoloDTO->getNumIdOrgaoUnidadeGeradora().'&cv='.$objProtocoloDTO->getStrProtocoloFormatado().'&crc='.$objDocumentoConteudoDTO->getStrCrcAssinatura();
	
			InfraQRCode::gerar($strUrlVerificacao, $strArquivoQRCaminhoCompleto,'L',2,1);
	
			$objInfraException = new InfraException();
	
	
			if (!file_exists($strArquivoQRCaminhoCompleto)){
				$objInfraException->lancarValidacao('Arquivo do QRCode não encontrado.');
			}
	
			if (filesize($strArquivoQRCaminhoCompleto)==0){
				$objInfraException->lancarValidacao('Arquivo do QRCode vazio.');
			}
	
			if (($binQrCode = file_get_contents($strArquivoQRCaminhoCompleto))===false){
				$objInfraException->lancarValidacao('Não foi possível ler o arquivo do QRCode.');
			}
	
			$objDocumentoConteudoDTO->setStrQrCodeAssinatura(base64_encode($binQrCode));
	
			unlink($strArquivoQRCaminhoCompleto);
	
		}catch(Exception $e){
			throw new InfraException('Erro gerando QRCode da assinatura.',$e);
		}
	}
	
}
?>