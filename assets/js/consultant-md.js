// =============================================================
// Money Planner — renderizador leve de Markdown para o chat do
// Consultor IA. Suporta apenas o subconjunto que o system prompt
// autoriza o modelo a usar: parágrafos, **negrito**, *itálico*,
// `código`, títulos (#), listas (-, *, 1.) e linha horizontal.
// O texto é escapado ANTES de qualquer transformação — nenhum HTML
// vindo do modelo chega ao DOM.
// =============================================================
(function (global) {
    'use strict';

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function inline(s) {
        return s
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/__(.+?)__/g, '<strong>$1</strong>')
            .replace(/(^|[\s(])\*(?!\s)([^*]+?)\*(?=[\s.,;:!?)]|$)/g, '$1<em>$2</em>')
            .replace(/(^|[\s(])_(?!\s)([^_]+?)_(?=[\s.,;:!?)]|$)/g, '$1<em>$2</em>');
    }

    function render(src) {
        const lines = esc(src).replace(/\r/g, '').split('\n');
        let html = '';
        let list = null;   // 'ul' | 'ol' | null
        let para = [];

        const flushPara = () => {
            if (para.length) {
                html += '<p>' + para.map(inline).join('<br>') + '</p>';
                para = [];
            }
        };
        const closeList = () => {
            if (list) { html += '</' + list + '>'; list = null; }
        };

        for (const raw of lines) {
            const line = raw.replace(/\s+$/, '');
            let m;

            if (!line.trim()) { flushPara(); closeList(); continue; }

            if ((m = line.match(/^\s{0,3}#{1,6}\s+(.*)$/))) {
                flushPara(); closeList();
                html += '<div class="md-h">' + inline(m[1]) + '</div>';
                continue;
            }
            if (/^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test(line)) {
                flushPara(); closeList();
                html += '<hr>';
                continue;
            }
            if ((m = line.match(/^\s*[-*•]\s+(.*)$/))) {
                flushPara();
                if (list !== 'ul') { closeList(); html += '<ul>'; list = 'ul'; }
                html += '<li>' + inline(m[1]) + '</li>';
                continue;
            }
            if ((m = line.match(/^\s*\d{1,3}[.)]\s+(.*)$/))) {
                flushPara();
                if (list !== 'ol') { closeList(); html += '<ol>'; list = 'ol'; }
                html += '<li>' + inline(m[1]) + '</li>';
                continue;
            }
            if (list && /^\s{2,}/.test(raw)) {
                // Linha indentada logo após um item: continuação do item.
                html = html.replace(/<\/li>$/, '<br>' + inline(line.trim()) + '</li>');
                continue;
            }

            closeList();
            para.push(line);
        }

        flushPara(); closeList();
        return html;
    }

    global.renderMarkdownLite = render;
})(typeof window !== 'undefined' ? window : globalThis);
