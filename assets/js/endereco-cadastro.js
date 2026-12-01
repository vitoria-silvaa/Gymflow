(() => {
    document.querySelectorAll('[data-gym-endereco]').forEach(box => {
        const get = name => box.querySelector(`[name="${name}"]`);
        const cep = get('addr_cep');
        const msg = box.querySelector('[data-cep-status]');
        const mapa = {addr_rua:'logradouro', addr_bairro:'bairro', addr_cidade:'localidade', addr_uf:'uf'};
        let timer, controller, seq = 0, ultimo = '', buscando = false;
        const digitos = () => cep.value.replace(/\D/g, '');
        function cancelar() {
            clearTimeout(timer); seq++; controller?.abort(); buscando = false;
        }
        async function buscar() {
            const n = digitos();
            if (n.length !== 8) { msg.textContent = 'Informe um CEP com 8 dígitos.'; return; }
            if (n === ultimo || buscando) return;
            cancelar(); const id = seq;
            controller = new AbortController(); buscando = true;
            const ativo = controller;
            const limite = setTimeout(() => ativo.abort(), 8000);
            const antes = Object.fromEntries(Object.keys(mapa).map(k => [k,get(k).value]));
            msg.textContent = 'Consultando CEP...';
            try {
                const res = await fetch(`https://viacep.com.br/ws/${n}/json/`, {signal:ativo.signal});
                if (!res.ok) throw new Error('consulta');
                const data = await res.json();
                if (id !== seq || digitos() !== n) return;
                if (data.erro) { cep.setCustomValidity('CEP não encontrado. Confira o número.'); msg.textContent = 'CEP não encontrado. Confira o número.'; return; }
                cep.setCustomValidity('');
                for (const [k, prop] of Object.entries(mapa)) {
                    if (get(k).value === antes[k]) get(k).value = data[prop] || '';
                }
                ultimo = n;
                msg.textContent = 'Confira o endereço e informe o número.';
            } catch (_) {
                if (id === seq) msg.textContent = 'Consulta indisponível. Preencha o endereço manualmente.';
            } finally { clearTimeout(limite); if (id === seq) buscando = false; }
        }
        cep.addEventListener('input', () => {
            const n = digitos().slice(0,8);
            cep.value = n.length > 5 ? n.slice(0,5)+'-'+n.slice(5) : n;
            cancelar(); ultimo = ''; cep.setCustomValidity('');
            msg.textContent = n.length === 8 ? 'Consultando CEP...' : 'Digite os 8 números do CEP.';
            if (n.length === 8) timer = setTimeout(buscar, 300);
        });
        cep.addEventListener('blur', () => {
            if (digitos().length === 8 && !ultimo && !buscando) buscar();
        });
        box.querySelector('[data-cep-buscar]').addEventListener('click', () => { ultimo = ''; cep.setCustomValidity(''); buscar(); });
        const obrigatorios = ['addr_cep','addr_rua','numero','addr_bairro','addr_cidade','addr_uf'];
        function validarCampos() {
            const base = ['addr_cep','addr_rua','addr_bairro','addr_cidade','addr_uf'];
            if (box.dataset.filial !== '1') base.push('numero','complemento');
            const antigo = get('endereco').value.trim();
            const iniciado = base.some(k => get(k).value.trim() !== '') || (!antigo && !!(get('numero').value.trim() || get('complemento').value.trim()));
            obrigatorios.forEach(k => {get(k).required = iniciado;});
        }
        box.addEventListener('input', validarCampos);
        validarCampos();
        get('addr_uf').addEventListener('input', e => {e.target.value = e.target.value.toUpperCase();});
    });
})();
