grapesjs.plugins.add('select2HrefNavegable', (editor, opts = {}) => {
  const enlacesInternos = opts.enlaces || [];

  editor.TraitManager.addType('select2-href-extendable', {
    createInput({ trait, component }) {
      const el = document.createElement('select');
      el.style.width = '100%';
      el.className = 'select2-trait';

      const attrs = component.getAttributes();
      const currentHref = attrs.href || '';
      const currentNavigate = attrs.navigate || null;

      el.appendChild(new Option('Escribe o selecciona un enlace', '', false, false));

      let matched = false;
      enlacesInternos.forEach(link => {
        const isSelected = String(link.id) === String(currentNavigate);
        if (isSelected) matched = true;
        el.appendChild(new Option(link.name, link.url, isSelected, isSelected));
      });

      if (currentHref && !matched) {
        el.appendChild(new Option(currentHref, currentHref, true, true));
      }

      setTimeout(() => {
        $(el).select2({
          tags: true,
          placeholder: 'Escribe o selecciona un enlace',
          createTag: params => ({
            id: params.term,
            text: params.term,
            newOption: true
          })
        });

        $(el).on('change', function () {
          const val = $(this).val();
          const seleccionado = enlacesInternos.find(e => e.url === val);

          if (seleccionado) {
            const url = new URL(window.location.href);
            const pathParts = url.pathname.split('/').filter(Boolean);
            pathParts.pop();
            const basePath = `${url.origin}/${pathParts.join('/')}`;

            component.addAttributes({
              href: `${basePath}/${seleccionado.url}/`,
              navigate: String(seleccionado.id)
            });
          } else {
            component.addAttributes({ href: val });
            component.removeAttributes('navigate');
          }
        });
      }, 0);

      return el;
    }
  });

  editor.on('component:selected', comp => {
    if (comp.is('link')) {
        const traits = comp.get('traits');

        traits.forEach((trait, index) => {
            const name = trait.get('name');
            if (name === 'href' || name === 'target') {
                traits.remove(trait);
            }
        });

        comp.addTrait({
            type: 'select2-href-extendable',
            name: 'href',
            label: 'Enlace'
        });

        // Forzar render del panel de traits
        setTimeout(() => {
            editor.TraitManager.renderTraits(comp);
        }, 0);
    }
  });
});
