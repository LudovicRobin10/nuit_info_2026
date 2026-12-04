(() => {
    const $ = s => document.querySelector(s);
    const messages = $('#mcp-messages');
    const form = $('#mcp-form');
    const input = $('#mcp-input');
    const suggestions = $('#mcp-suggestions');

    // ═══════ MARKDOWN SIMPLE ═══════
    function md(text) {
        return text
            .replace(/### (.+)/g, '<h3>$1</h3>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.+?)\*/g, '<em>$1</em>')
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>')
            .replace(/\n/g, '<br>');
    }

    // ═══════ CHAT ═══════
    function addMessage(role, html) {
        const div = document.createElement('div');
        div.className = `mcp-msg mcp-msg--${role}`;
        const avatar = role === 'user' ? '👤' : '🤖';
        div.innerHTML = `
            <div class="mcp-msg__avatar">${avatar}</div>
            <div class="mcp-msg__body">
                <div class="mcp-msg__text">${html}</div>
            </div>`;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
        return div;
    }

    function addTyping() {
        const div = document.createElement('div');
        div.className = 'mcp-msg mcp-msg--bot';
        div.id = 'mcp-typing';
        div.innerHTML = `
            <div class="mcp-msg__avatar">🤖</div>
            <div class="mcp-msg__body">
                <div class="mcp-typing"><span></span><span></span><span></span></div>
            </div>`;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
    }

    function removeTyping() {
        const el = $('#mcp-typing');
        if (el) el.remove();
    }

    function renderSteps(steps) {
        if (!steps || !steps.length) return '';
        let html = '<div class="mcp-msg__steps">';
        for (const s of steps) {
            const argsStr = Object.keys(s.args).length
                ? ' → ' + Object.entries(s.args).map(([k, v]) => `${k}=${JSON.stringify(v)}`).join(', ')
                : '';
            html += `<div class="mcp-step"><span class="mcp-step__tool">${s.tool}</span>${argsStr}</div>`;
        }
        html += '</div>';
        return html;
    }

    function renderCards(cards) {
        if (!cards || !cards.length) return '';
        let html = '<div class="mcp-cards">';
        for (const c of cards) {
            const statut = c.statut === 'verifie' ? '✅' : '⚠️';
            html += `<div class="mcp-inv-card" data-id="${c.id}">
                <div class="mcp-inv-card__title">${c.titre}</div>
                <div class="mcp-inv-card__meta">${c.annee} · ${c.categorie} · ${statut} · ${c.rarete}</div>
                <div class="mcp-inv-card__resume">${c.resume}</div>
            </div>`;
        }
        html += '</div>';
        return html;
    }

    async function sendQuestion(question) {
        addMessage('user', question);
        suggestions.style.display = 'none';
        addTyping();

        try {
            const res = await fetch('/api/mcp/chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ question }),
            });
            const data = await res.json();
            removeTyping();

            if (data.error) {
                addMessage('bot', `❌ ${data.error}`);
                return;
            }

            const stepsHtml = renderSteps(data.steps);
            const cardsHtml = renderCards(data.cards);
            const msgDiv = addMessage('bot', md(data.message) + cardsHtml);

            if (stepsHtml) {
                const body = msgDiv.querySelector('.mcp-msg__body');
                body.insertAdjacentHTML('afterbegin', stepsHtml);
            }

            // Click on invention card → consulter_fiche
            msgDiv.querySelectorAll('.mcp-inv-card').forEach(card => {
                card.addEventListener('click', () => {
                    sendQuestion(`Donne-moi la fiche détaillée de la carte ${card.dataset.id}`);
                });
            });
        } catch (e) {
            removeTyping();
            addMessage('bot', '❌ Erreur réseau : ' + e.message);
        }
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const q = input.value.trim();
        if (!q) return;
        input.value = '';
        sendQuestion(q);
    });

    suggestions.addEventListener('click', e => {
        const btn = e.target.closest('.mcp-suggestion');
        if (!btn) return;
        sendQuestion(btn.dataset.q);
    });

    // ═══════ DEMO TECHNIQUE ═══════
    const methodSel = $('#mcp-method');
    const toolSel = $('#mcp-tool');
    const argsTa = $('#mcp-args');
    const reqPre = $('#mcp-request');
    const resPre = $('#mcp-response');
    const sendBtn = $('#mcp-send');
    const toolSection = $('#mcp-tool-section');
    const argsSection = $('#mcp-args-section');

    if (!methodSel) return;

    const defaultArgs = {
        rechercher_inventions: '{"mot_cle": ""}',
        consulter_fiche: '{"id": 1}',
        controler_sources: '{"carte_id": 1, "decision": "fiable", "justification": "Sources vérifiées via démo MCP"}',
        tourner_la_roue: '{}',
    };

    function updateVisibility() {
        const isCall = methodSel.value === 'tools/call';
        toolSection.style.display = isCall ? '' : 'none';
        argsSection.style.display = isCall ? '' : 'none';
    }

    function buildPayload() {
        const method = methodSel.value;
        const payload = { jsonrpc: '2.0', id: Date.now(), method };
        if (method === 'initialize') {
            payload.params = { protocolVersion: '2024-11-05', capabilities: {}, clientInfo: { name: 'playground', version: '1.0.0' } };
        } else if (method === 'tools/call') {
            let args = {};
            try { args = JSON.parse(argsTa.value); } catch {}
            payload.params = { name: toolSel.value, arguments: args };
        } else {
            payload.params = {};
        }
        return payload;
    }

    function updatePreview() {
        if (reqPre) reqPre.textContent = JSON.stringify(buildPayload(), null, 2);
    }

    async function sendRaw() {
        const payload = buildPayload();
        reqPre.textContent = JSON.stringify(payload, null, 2);
        resPre.textContent = 'Envoi…';
        resPre.style.opacity = '.4';
        try {
            const res = await fetch('/api/mcp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-MCP-Key': $('#mcp-key').value },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            resPre.textContent = JSON.stringify(data, null, 2);
        } catch (e) {
            resPre.textContent = 'Erreur : ' + e.message;
        }
        resPre.style.opacity = '1';
    }

    methodSel.addEventListener('change', () => { updateVisibility(); updatePreview(); });
    toolSel.addEventListener('change', () => { argsTa.value = defaultArgs[toolSel.value] || '{}'; updatePreview(); });
    argsTa.addEventListener('input', updatePreview);
    sendBtn.addEventListener('click', sendRaw);
    updateVisibility();
    updatePreview();
})();
