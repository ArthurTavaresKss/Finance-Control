/* Finance Control: comportamento da interface. Sem dependências e sem
   JavaScript inline (a Content-Security-Policy bloqueia scripts inline). */
(function () {
    'use strict';

    const $ = (sel, raiz = document) => raiz.querySelector(sel);
    const $$ = (sel, raiz = document) => Array.from(raiz.querySelectorAll(sel));
    const reduzMovimento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------------------------------------------------------- Diálogos */

    function resetarFormulario(dialogo) {
        const form = $('form', dialogo);
        if (!form || !form.dataset.actionOriginal) return;
        form.reset();
        form.action = form.dataset.actionOriginal;
        const titulo = $('[data-titulo]', dialogo);
        if (titulo && titulo.dataset.original) titulo.textContent = titulo.dataset.original;
        const id = $('input[name="id"]', form);
        if (id) id.value = '';
        $$('select[data-categoria]', form).forEach(atualizarCategoria);
    }

    function abrir(dialogo) {
        if (!dialogo || dialogo.open) return;
        const form = $('form', dialogo);
        if (form && !form.dataset.actionOriginal) form.dataset.actionOriginal = form.getAttribute('action');
        const titulo = $('[data-titulo]', dialogo);
        if (titulo && !titulo.dataset.original) titulo.dataset.original = titulo.textContent;
        dialogo.showModal();
        const primeiro = $('[autofocus]', dialogo) || $('.sheet-body input:not([type=hidden]):not([type=radio]), .sheet-body select, .sheet-body input[type=radio]:checked', dialogo);
        if (primeiro) primeiro.focus();
    }

    document.addEventListener('click', (ev) => {
        const abrirBtn = ev.target.closest('[data-open-dialog]');
        if (abrirBtn) {
            const d = document.getElementById(abrirBtn.dataset.openDialog);
            if (d) {
                if (d.dataset.modo === 'edicao') { resetarFormulario(d); d.dataset.modo = ''; }
                abrir(d);
            }
            return;
        }
        const fechar = ev.target.closest('[data-close-dialog]');
        if (fechar) {
            fechar.closest('dialog').close();
            return;
        }
        // Clique no fundo escurecido fecha o diálogo
        if (ev.target.tagName === 'DIALOG' && ev.target.open) {
            const r = ev.target.getBoundingClientRect();
            const dentro = ev.clientX >= r.left && ev.clientX <= r.right && ev.clientY >= r.top && ev.clientY <= r.bottom;
            if (!dentro) ev.target.close();
        }
    });

    /* Preenche um formulário a partir de um objeto {campo: valor}. */
    function preencher(form, valores) {
        Object.entries(valores || {}).forEach(([nome, valor]) => {
            if (nome === '_csrf' || nome === 'voltar') return;
            const campos = $$(`[name="${CSS.escape(nome)}"]`, form);
            campos.forEach((c) => {
                if (c.type === 'radio') c.checked = c.value === String(valor);
                else c.value = valor == null ? '' : String(valor);
            });
        });
        // Categoria que não está na lista vira "Nova categoria…"
        const sel = $('select[data-categoria]', form);
        if (sel && valores && valores.categoria !== undefined) {
            const existe = Array.from(sel.options).some((o) => o.value === valores.categoria);
            if (valores.categoria === '__nova__') {
                sel.value = '__nova__';
            } else if (!existe && valores.categoria) {
                sel.value = '__nova__';
                const nova = sel.parentElement.querySelector('.nova-categoria');
                if (nova) nova.value = valores.categoria;
            }
            atualizarCategoria(sel);
        }
    }

    // Botões de editar: abrem o mesmo diálogo de criação, preenchido.
    document.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-edit]');
        if (!btn) return;
        const dialogo = document.getElementById(btn.dataset.edit);
        const form = $('form', dialogo);
        if (!form.dataset.actionOriginal) form.dataset.actionOriginal = form.getAttribute('action');
        const titulo = $('[data-titulo]', dialogo);
        if (titulo && !titulo.dataset.original) titulo.dataset.original = titulo.textContent;
        form.reset();
        form.action = btn.dataset.action;
        if (titulo) titulo.textContent = btn.dataset.titulo;
        const modelo = $('[data-modelo]', form);
        if (modelo) modelo.closest('.field').hidden = true;
        preencher(form, JSON.parse(btn.dataset.valores));
        dialogo.dataset.modo = 'edicao';
        abrir(dialogo);
    });

    $$('dialog').forEach((d) => d.addEventListener('close', () => {
        const modelo = $('[data-modelo]', d);
        if (modelo) modelo.closest('.field').hidden = false;
    }));

    // Reabre o diálogo depois de um erro de validação, com o que foi digitado.
    const reabrir = $('#reabrir-dialogo');
    if (reabrir) {
        try {
            const dados = JSON.parse(reabrir.textContent);
            const d = document.getElementById(dados.dialogo);
            if (d) {
                const form = $('form', d);
                if (form) form.dataset.actionOriginal = form.getAttribute('action');
                if (dados.valores) {
                    const id = dados.valores.id;
                    if (id && form) {
                        const editar = $(`[data-edit="${d.id}"]`);
                        if (editar) form.action = editar.dataset.action;
                        const titulo = $('[data-titulo]', d);
                        if (titulo && editar) { titulo.dataset.original = titulo.textContent; titulo.textContent = editar.dataset.titulo; }
                        d.dataset.modo = 'edicao';
                    }
                    preencher(form, dados.valores);
                }
                abrir(d);
            }
        } catch (e) { /* sem reabertura */ }
    }

    /* -------------------------------------------------------- Categorias */

    function atualizarCategoria(sel) {
        const nova = sel.parentElement.querySelector('.nova-categoria');
        if (!nova) return;
        const ativa = sel.value === '__nova__';
        nova.hidden = !ativa;
        nova.required = ativa;
        if (ativa && document.activeElement === sel) nova.focus();
    }
    document.addEventListener('change', (ev) => {
        if (ev.target.matches('select[data-categoria]')) atualizarCategoria(ev.target);
    });

    /* ----------------------------------------------------------- Modelos */

    document.addEventListener('change', (ev) => {
        const sel = ev.target;
        if (!sel.matches('[data-modelo]')) return;
        const opt = sel.options[sel.selectedIndex];
        if (!opt.value) return;
        preencher(sel.form, {
            tipo: opt.dataset.tipo,
            descricao: opt.dataset.descricao,
            valor: opt.dataset.valor,
            categoria: opt.dataset.categoria,
        });
    });

    /* ------------------------------------------------------ Menus e envio */

    document.addEventListener('change', (ev) => {
        if (ev.target.matches('[data-autosubmit]')) ev.target.form.submit();
    });

    // Fecha menus <details> ao clicar fora ou pressionar Esc
    document.addEventListener('click', (ev) => {
        $$('details.menu[open]').forEach((m) => { if (!m.contains(ev.target)) m.open = false; });
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape') $$('details.menu[open]').forEach((m) => { m.open = false; $('summary', m).focus(); });
    });

    // Evita envio duplo
    document.addEventListener('submit', (ev) => {
        const f = ev.target;
        if (f.method.toLowerCase() !== 'post') return;
        if (f.dataset.enviando) { ev.preventDefault(); return; }
        f.dataset.enviando = '1';
        setTimeout(() => { delete f.dataset.enviando; }, 4000);
    });

    /* ------------------------------------------------- Mostrar a senha */

    document.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-reveal]');
        if (!btn) return;
        const campo = document.getElementById(btn.dataset.reveal);
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(mostrar));
        btn.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });

    /* ------------------------------------------- Campo de mês (Safari) */

    const teste = document.createElement('input');
    teste.setAttribute('type', 'month');
    if (teste.type !== 'month') {
        $$('input[type="month"]').forEach((i) => {
            i.placeholder = 'AAAA-MM';
            i.pattern = '\\d{4}-\\d{2}|\\d{1,2}/\\d{4}';
            i.title = 'Use o formato AAAA-MM, por exemplo 2026-03';
        });
    }

    /* ------------------------------------------------------------ Avisos */

    $$('.toast').forEach((t) => {
        const fechar = () => { t.classList.add('is-leaving'); setTimeout(() => t.remove(), reduzMovimento ? 0 : 200); };
        $('[data-toast-close]', t).addEventListener('click', fechar);
        let tempo = t.dataset.persistente ? 10000 : 5000;
        let timer = setTimeout(fechar, tempo);
        // Pausa enquanto o ponteiro ou o foco estão no aviso
        ['mouseenter', 'focusin'].forEach((e) => t.addEventListener(e, () => clearTimeout(timer)));
        ['mouseleave', 'focusout'].forEach((e) => t.addEventListener(e, () => { clearTimeout(timer); timer = setTimeout(fechar, 4000); }));
    });

    /* --------------------------------------------------- Barras e gráficos */

    $$('[data-largura]').forEach((b) => { b.style.width = Math.max(0, Math.min(100, parseFloat(b.dataset.largura))) + '%'; });

    const dadosPainel = $('#dados-painel');
    if (dadosPainel && window.Chart) {
        const d = JSON.parse(dadosPainel.textContent);
        const css = getComputedStyle(document.documentElement);
        const cor = (v) => css.getPropertyValue(v).trim();
        const moeda = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

        Chart.defaults.font.family = cor('--font-text');
        Chart.defaults.font.size = 13;
        Chart.defaults.color = cor('--text-secondary');
        Chart.defaults.borderColor = cor('--separator');
        Chart.defaults.animation = reduzMovimento ? false : { duration: 400 };
        const tooltip = { callbacks: { label: (c) => `${c.dataset.label}: ${moeda(c.parsed.y)}` } };
        const eixoY = { ticks: { callback: (v) => moeda(v).replace(',00', '') }, grid: { color: cor('--separator') } };

        new Chart($('#grafico-anual'), {
            type: 'bar',
            data: {
                labels: d.meses,
                datasets: [
                    { label: 'Entradas', data: d.entradas, backgroundColor: cor('--positive'), borderRadius: 4, order: 2 },
                    { label: 'Saídas', data: d.saidas, backgroundColor: cor('--negative'), borderRadius: 4, order: 2 },
                    { label: 'Saldo', data: d.saldo, type: 'line', borderColor: cor('--text-primary'), backgroundColor: cor('--text-primary'),
                      pointStyle: 'rectRot', pointRadius: 4, borderWidth: 2, tension: 0.25, order: 1 },
                ],
            },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { tooltip, legend: { position: 'bottom', labels: { usePointStyle: true } } },
                scales: { y: eixoY, x: { grid: { display: false } } } },
        });

        new Chart($('#grafico-acumulado'), {
            type: 'line',
            data: { labels: d.meses, datasets: [{ label: 'Saldo acumulado', data: d.acumulado, borderColor: cor('--accent'),
                backgroundColor: cor('--accent-fill'), fill: true, tension: 0.25, pointRadius: 3 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { tooltip, legend: { display: false } },
                scales: { y: eixoY, x: { grid: { display: false } } } },
        });
    }
})();
