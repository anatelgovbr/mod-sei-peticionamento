<?php

/** @phpstan-type ConteudoPrincipal array<string, mixed>|string|null */
class MdPetDocPrincipalINT extends InfraINT
{
    public const PARAMETRO = 'md_pet_tentativa';
    public const MSG_TENTATIVA_INVALIDA = 'Este peticionamento perdeu a validade. Volte ao peticionamento atual e abra o Documento Principal.';
    private const PREFIXO_SESSAO = 'mdPetTentativaProcessoNovo_';

    /** Cada abertura do cadastro tem seu documento, mesmo para o mesmo tipo de processo. */
    public static function iniciar(MdPetTipoProcessoDTO $objTipo): string
    {
        $strTentativa = bin2hex(random_bytes(16));
        SessaoSEIExterna::getInstance()->setAtributo(self::PREFIXO_SESSAO . $strTentativa, [
            'tentativa' => $strTentativa,
            'tipo' => (string) $objTipo->getNumIdTipoProcessoPeticionamento(),
            'serie' => (string) $objTipo->getNumIdSerie(),
            'acao' => self::obterAcao($objTipo),
            'conteudo' => null,
        ]);
        return $strTentativa;
    }

    public static function encerrar(string $strTentativa): void
    {
        SessaoSEIExterna::getInstance()->removerAtributo(self::PREFIXO_SESSAO . $strTentativa);
    }

    /** Verifica os dados do link assinado antes de abrir ou salvar o documento. */
    public static function validarDocumento(mixed $tentativa, mixed $serie, string $strAcao): void
    {
        $arrContexto = self::obterContexto($tentativa);
        if ($arrContexto['serie'] !== $serie || $arrContexto['acao'] !== $strAcao) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
    }

    /** @return ConteudoPrincipal */
    public static function obterConteudo(mixed $tentativa): array|string|null
    {
        return self::obterContexto($tentativa)['conteudo'];
    }

    /** @param array<string, mixed>|string $conteudo */
    public static function salvar(mixed $tentativa, array|string $conteudo): void
    {
        $arrContexto = self::obterContexto($tentativa);
        if (!(is_array($conteudo) && $arrContexto['acao'] === 'md_pet_formulario_gerar')
            && !(is_string($conteudo) && $arrContexto['acao'] === 'md_pet_editor_montar')) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
        $arrContexto['conteudo'] = $conteudo;
        SessaoSEIExterna::getInstance()->setAtributo(self::PREFIXO_SESSAO . $arrContexto['tentativa'], $arrContexto);
    }

    /** @return ConteudoPrincipal */
    public static function obterConteudoParaAssinatura(mixed $tentativa, mixed $tipo, bool $bolObrigatorio): array|string|null
    {
        $arrContexto = self::obterContexto($tentativa);
        if ($arrContexto['tipo'] !== $tipo) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
        if ($bolObrigatorio) {
            self::validarConteudoObrigatorio($arrContexto['acao'], $arrContexto['conteudo']);
        }
        return $arrContexto['conteudo'];
    }

    /** @param array<string, mixed> $arrParametros */
    public static function validarGeracao(array $arrParametros, MdPetTipoProcessoDTO $objTipo): void
    {
        $arrContexto = self::obterContexto($arrParametros[self::PARAMETRO] ?? null);
        if ($arrContexto['tipo'] !== (string) $objTipo->getNumIdTipoProcessoPeticionamento()
            || $arrContexto['serie'] !== (string) $objTipo->getNumIdSerie()
            || $arrContexto['acao'] !== self::obterAcao($objTipo)
            || $arrContexto['conteudo'] !== ($arrParametros['docPrincipalConteudoHTML'] ?? null)) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
        self::validarConteudoObrigatorio($arrContexto['acao'], $arrContexto['conteudo']);
    }

    /** Mostra a recusa na janela, sem renderizar o formulario da tentativa invalida. */
    public static function exibirRecusa(InfraException $e): void
    {
        if (!$e->contemValidacoes()) {
            throw $e;
        }

        http_response_code(409);
        $pagina = PaginaSEIExterna::getInstance();
        $pagina->montarDocType();
        $pagina->abrirHtml();
        $pagina->abrirHead();
        $pagina->montarMeta();
        $pagina->montarTitle('Documento Principal');
        $pagina->montarStyle();
        $pagina->montarJavaScript();
        $pagina->fecharHead();
        $pagina->abrirBody('Documento Principal');
        $pagina->abrirAreaDados();
        echo '<p role="alert">' . PaginaSEI::tratarHTML($e->__toString()) . '</p>';
        $pagina->fecharAreaDados();
        $pagina->fecharBody();
        $pagina->fecharHtml();
    }

    /** @param ConteudoPrincipal $conteudo */
    private static function validarConteudoObrigatorio(?string $strAcao, array|string|null $conteudo): void
    {
        if ($strAcao !== null && empty($conteudo)) {
            (new InfraException())->lancarValidacao('Abra e salve o Documento Principal do peticionamento atual antes de continuar.');
        }
    }

    /** @return array{tentativa: string, tipo: string, serie: string, acao: ?string, conteudo: ConteudoPrincipal} */
    private static function obterContexto(mixed $tentativa): array
    {
        if (!is_string($tentativa) || !preg_match('/^[a-f0-9]{32}$/D', $tentativa)) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
        $arrContexto = SessaoSEIExterna::getInstance()->getAtributo(self::PREFIXO_SESSAO . $tentativa);
        if (!is_array($arrContexto) || $arrContexto['tentativa'] !== $tentativa) {
            (new InfraException())->lancarValidacao(self::MSG_TENTATIVA_INVALIDA);
        }
        return $arrContexto;
    }

    private static function obterAcao(MdPetTipoProcessoDTO $objTipo): ?string
    {
        if ($objTipo->getStrSinDocFormulario() === 'S') {
            return 'md_pet_formulario_gerar';
        }
        return $objTipo->getStrSinDocGerado() === 'S' ? 'md_pet_editor_montar' : null;
    }
}
