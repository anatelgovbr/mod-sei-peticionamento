<style type="text/css">

	/**
	 * ANATEL
	 *
	 * 26/08/2024 - Atualização por gabrielg.colab - SPASSU
	 *
	 */
    
    #orientacoesTipoProcesso {height: auto; padding-top: 15px; padding-bottom: 15px; margin-bottom: 15px;}
    #formularioPeticionamento {height: auto; padding-top: 15px; padding-bottom: 15px; margin-bottom: 15px;}
    .sizeFieldset {
        padding: 15px
    }

    .fieldsetClear {
        border: none !important;
    }

    [id^="lblPublico"] img[name=ajuda] {
        height: 20px;
        width: 20px;
        margin-bottom: -4px;
    }

    /* .row div{margin-top: 15px;} */
    .infraImgModulo{width: 20px; height: 20px}
    input[type=button]{margin-left: 5px;}
    .divClean{margin-top: 0px !important;}
    #tbInteressadosIndicados{margin-top: -50px}

    .input-group>.custom-select:not(:first-child), .input-group>.form-control:not(:first-child) {
        border-top-left-radius: 0.2rem;
        border-bottom-left-radius:  0.2rem;
    }
    .input-group>.custom-select:not(:last-child), .input-group>.form-control:not(:last-child) {
        border-top-right-radius: 0.2rem;
        border-bottom-right-radius:  0.2rem;
    }

    fieldset .infraCheckboxDiv, fieldset .infraRadioDiv {
        margin-left: 0em;
    }
    .infraCheckboxDiv, .infraRadioDiv {
        margin-left: 0px;
    }
    fieldset .infraCheckboxDiv, fieldset .infraRadioDiv {
        margin-left: 0em;
    }
    /* #ifrProgressofrmDocumentoPrincipal, #ifrProgressofrmDocumentosEssenciais, #ifrProgressofrmDocumentosComplementares {
        max-width: 100%;
    } */

    #divArquivo, #divArquivoEssencial, #divArquivoComplementar {
        height: 95px;
        position: relative;
    }

    #ifrProgressofrmDocumentoPrincipal,
    #ifrProgressofrmDocumentosEssenciais,
    #ifrProgressofrmDocumentosComplementares {
        width: calc(100% - 6rem);
    }

    #btnUploadCancelarfrmDocumentoPrincipal,
    #btnUploadCancelarfrmDocumentosEssenciais,
    #btnUploadCancelarfrmDocumentosComplementares {
        /* A InfraPHP define left com base na largura inicial do campo. */
        left: auto !important;
        right: 0;
    }

    .drop-zone-style {
        width: 100%;
        border: 2px dashed #ccc;
        border-radius: 5px;
        padding: 18px;
        text-align: left;
        font-family: sans-serif;
        color: #555;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: start;
        justify-content: start;
        min-height: 40px;
        transition: all 0.1s ease-in-out;
    }

    .drop-zone-style:hover {
        background: #eee;
    }

    .drop-zone-style::file-selector-button {
        background: #FFF;
        color: #555;
        border: 1px solid #666;
        padding: 4px 10px;
        border-radius: 4px;
        cursor: pointer;
        margin-right: 10pxç
    }

    .drop-zone-style::file-selector-button:hover {
        background: #0494C7;
        color: white;
    }

    label.labelDocumentoArea {
        font-size: 1rem !important;
    }

    .subFieldset {
       background-color: #f8f9fa; 
       border: 0px solid #ced4da; 
       border-radius: 0.25rem;
    }

</style>
