jQuery(document).ready(function($){
    if($('#adpnsy_layout').length > 0){
        localStorage.removeItem('gjs-html');
        localStorage.removeItem('gjs-css');
        localStorage.removeItem('gjs-components');
        localStorage.removeItem('gjs-styles');
        
        const editor = grapesjs.init({
            container: '#adpnsy_layout',
            fromElement: false,
            height: 'calc(100vh - 115px)',
            showOffsets: true,
            storageManager: false,
            assetManager: {
                upload: '?edit=true&upload_files=true',
                uploadName: 'files',
                embedAsBase64: false,
                assets: window.adpnsy_layout.assets
            },
            selectorManager: { componentFirst: true },
            plugins: window.adpnsy_layout.plugins,
            pluginsOpts: {
                'gjs-blocks-basic': { flexGrid: true },
                'grapesjs-tui-image-editor': {
                    script: [
                    // 'https://cdnjs.cloudflare.com/ajax/libs/fabric.js/1.6.7/fabric.min.js',
                    'https://uicdn.toast.com/tui.code-snippet/v1.5.2/tui-code-snippet.min.js',
                    'https://uicdn.toast.com/tui-color-picker/v2.2.7/tui-color-picker.min.js',
                    'https://uicdn.toast.com/tui-image-editor/v3.15.2/tui-image-editor.min.js'
                    ],
                    style: [
                    'https://uicdn.toast.com/tui-color-picker/v2.2.7/tui-color-picker.min.css',
                    'https://uicdn.toast.com/tui-image-editor/v3.15.2/tui-image-editor.min.css',
                    ],
                },
                'grapesjs-tabs': {
                    tabsBlock: { category: 'Extra' }
                },
                'grapesjs-typed': {
                    block: {
                        category: 'Extra',
                        content: {
                            type: 'typed',
                            'type-speed': 40,
                            strings: [
                            'Text row one',
                            'Text row two',
                            'Text row three',
                            ],
                        }
                    }
                },
                'grapesjs-preset-webpage': {
                    exportCss: false,
                    exportTemplate: false,
                    clearCanvas: false,
                    modalImportTitle: 'Import Template',
                    modalImportLabel: '<div style="margin-bottom: 10px; font-size: 13px;">Paste here your HTML/CSS and click Import</div>',
                    modalImportContent: function(editor) {
                        return editor.getHtml() + '<style>'+editor.getCss()+'</style>'
                    },
                },
                'select2HrefNavegable': {
                    'enlaces': window.adpnsy_layout.links
                }
            }
        });

        editor.Panels.addButton('options', {
            id: 'guardar-layout',
            className: 'fa fa-save',
            attributes: { title: 'Guardar', id: 'guardar-layout' },
            command: 'save',
        });

        editor.on('asset:update', (asset, updatedProps) => { 
            console.log('asset:', asset);
             console.log('updatedProps:', updatedProps);
        });

        editor.on('asset:upload:start', () => { 
            loading("Cargando");
        });

        editor.on('asset:upload:end', (rsp) => { 
            loading_end();
            const _rsp = JSON.parse(rsp);
            if(_rsp.r == 1){
                editor.AssetManager.add(_rsp.url);
                if(_rsp.errores.length){
                    alert(_rsp.errores.join("<br>"));
                }
            }else{
                alert(_rsp.m);
            }
        });

        editor.on('asset:remove', (asset) => {
            const src = asset.get('src');

            // Construir URL con parámetros GET
            const url = new URL(window.location.href);
            url.searchParams.set('edit', 'true');
            url.searchParams.set('delete_file', 'true');

            // Enviar POST con fetch
            $.ajax({
                type : "POST",
                url : url.toString(),
                dataType: 'json',
                data : {
                    image_url: src
                },
                error: function(error) {
                    editor.AssetManager.add(src);
                    if(isObject(error.responseJSON) && "m" in error.responseJSON){
                        alert(error.responseJSON.m);
                    }else{
                        alert("Sistema no disponible. Por favor, inténtelo más tarde.");
                    }
                }
            });
        });

        editor.Commands.add('save', {
            run(editor, sender) {
                sender.set('active', false);
                loading("Guardando");

                const url = new URL(window.location.href);
                url.searchParams.set('edit', 'true');
                url.searchParams.set('save_data', 'true');

                // Obtenemos datos del editor
                const data = {
                    components: editor.getComponents(),
                    styles: editor.getStyle(),
                };

                const render = `
                    <style>${editor.getCss()}</style>
                    ${editor.getHtml()}
                `;

                $.ajax({
                    type: "POST",
                    url: url.toString(),
                    dataType: 'json',
                    contentType: "application/json; charset=UTF-8",
                    processData: false,
                    data: JSON.stringify({
                        content: data, // ya es un objeto, no hace falta volver a JSON.stringify dentro
                        render: render
                    }),
                    success: function (rsp) {
                        loading_end();
                        alert(rsp.m, rsp.r);
                    },
                    error: function (error) {
                        loading_end();
                        if (isObject(error.responseJSON) && "m" in error.responseJSON) {
                            alert(error.responseJSON.m);
                        } else {
                            alert("Sistema no disponible. Por favor, inténtelo más tarde.");
                        }
                    }
                });

            }
        });

        const bloques = [
            { tag: 'h2', label: 'Título H2', icon: 'title' },
            { tag: 'h3', label: 'Título H3', icon: 'title' },
            { tag: 'h4', label: 'Título H4', icon: 'title' },
            { tag: 'h5', label: 'Título H5', icon: 'title' },
            { tag: 'h6', label: 'Título H6', icon: 'title' },
            { tag: 'p',  label: 'Párrafo',    icon: 'notes' },
        ];

        editor.BlockManager.remove('text');

        bloques.forEach(({ tag, label, icon }) => {
            editor.BlockManager.add(`bloque-${tag}`, {
                media: `<i class="material-symbols-outlined">${icon}</i>`,
                label: label,
                content: {
                    type: 'text',
                    tagName: tag,
                    content: label,
                },
                category: 'Basic',
                attributes: {
                    'title': label
                }
            });
        });

        function loading_data(){
            loading("Cargando");

            const url = new URL(window.location.href);
            url.searchParams.set('edit', 'true');
            url.searchParams.set('load_data', 'true');

            $.ajax({
                type: "POST",
                url: url.toString(),
                dataType: 'json',
                contentType: "application/json; charset=UTF-8",
                processData: false,
                success: function (rsp) {
                    loading_end();
                    if(rsp.content){
                        editor.setComponents(rsp.content.components);
                        editor.setStyle(rsp.content.styles);
                    }else if(rsp.render){
                        importarHTMLaGrapes(editor, rsp.render);
                    }

                },
                error: function (error) {
                    loading_end();
                    if (isObject(error.responseJSON) && "m" in error.responseJSON) {
                        alert(error.responseJSON.m);
                    } else {
                        alert("Sistema no disponible. Por favor, inténtelo más tarde.");
                    }
                }
            });


        }

        function importarHTMLaGrapes(editor, fullHtml) {
            // Parsear el HTML
            const parser = new DOMParser();
            const doc = parser.parseFromString(fullHtml, 'text/html');

            // Extraer contenido del body
            const bodyContent = doc.body ? doc.body.innerHTML : '';

            // Extraer estilos internos <style>
            let cssContent = '';
            doc.querySelectorAll('style').forEach(style => {
                cssContent += style.innerHTML + '\n';
            });

            // Insertar en GrapesJS
            editor.setComponents(bodyContent);
            editor.setStyle(cssContent);
        }

        loading_data();

    }    
    setTimeout(function() {
        $("#menu_toggle_sp").click();
    }, 100);
})

