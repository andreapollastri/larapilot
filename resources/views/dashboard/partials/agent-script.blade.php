{{-- The agent chat, in the browser: it reads what the runner wrote a moment at a time and draws it —
     replies, tools, questions, permissions — and sends what the person says. No framework, no build. --}}
<template id="agent-icons">
    @foreach ([
        'shell' => 'terminal', 'read' => 'file', 'edit' => 'pencil', 'write' => 'pencil', 'search' => 'search', 'web' => 'link',
        'task' => 'sparkles', 'todo' => 'plan', 'question' => 'info', 'plan' => 'roadmap', 'skill' => 'skills', 'mcp' => 'plug', 'tool' => 'settings',
        'chevron' => 'chevron', 'check' => 'check', 'close' => 'close', 'copy' => 'copy', 'lock' => 'lock', 'info' => 'info',
        'alert' => 'circle-alert', 'ok' => 'circle-check', 'trash' => 'trash', 'sparkles' => 'sparkles', 'stop' => 'stop', 'clock' => 'clock',
    ] as $agentIconKey => $agentIconName)
        <span data-icon="{{ $agentIconKey }}">@include('larapilot::dashboard.partials.icon', ['name' => $agentIconName])</span>
    @endforeach
</template>
<script>
    (function () {
        'use strict';

        var root = document.querySelector('[data-agent]');
        var bootNode = document.getElementById('agent-boot');

        if (!root || !bootNode) {
            return;
        }

        var boot = JSON.parse(bootNode.textContent || '{}');
        var base = root.getAttribute('data-base').replace(/\/$/, '');
        var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var pageTitle = document.title;

        function find(selector, scope) {
            return (scope || root).querySelector(selector);
        }

        var el = {
            list: find('[data-list]'),
            title: find('[data-title]'),
            meta: find('[data-meta]'),
            status: find('[data-status]'),
            rules: find('[data-rules]'),
            rulesCount: find('[data-rules-count]'),
            rulesList: find('[data-rules-list]'),
            thread: find('[data-thread]'),
            hero: find('[data-hero]'),
            items: find('[data-items]'),
            tail: find('[data-tail]'),
            jump: find('[data-jump]'),
            banner: find('[data-banner]'),
            ask: find('[data-ask]'),
            queue: find('[data-queue]'),
            composer: find('[data-composer]'),
            input: find('[data-input]'),
            slash: find('[data-slash]'),
            send: find('[data-send]'),
            footMode: find('[data-foot-mode]'),
            dialog: find('[data-dialog]'),
            accounts: find('[data-accounts-list]'),
            accountsDot: find('[data-accounts-dot]'),
            recheck: find('[data-recheck]'),
            picks: {
                agent: find('[data-pick="agent"]'),
                model: find('[data-pick="model"]'),
                mode: find('[data-pick="mode"]'),
                effort: find('[data-pick="effort"]')
            }
        };

        var state = {
            agents: boot.agents || [],
            conversations: boot.conversations || [],
            skills: boot.skills || [],
            checked: !!boot.checked,
            current: null,     // the chat that is open, as the server tells it
            draft: null,       // how a chat not started yet is set
            offset: 0,         // where the events were read up to
            ticket: 0,         // which read is the one awaited
            timer: null,
            failures: 0,
            tools: {},         // tool id → its row
            asks: {},          // ask id → its record in the thread
            live: null,        // the reply being typed
            liveText: '',
            todo: null,
            optimistic: [],    // messages sent, not yet told back
            queue: [],         // messages waiting for the turn to end
            sent: {},          // asks answered from here, until the server drops them
            card: null,        // the ask the card shows
            form: null,        // what was picked in it
            slash: null,
            stick: true,
            since: 0,
            turnAt: 0,
            clock: null,
            model: '',
            notice: null,
            creating: null,    // the chat being made by its first message
            drawn: { rail: '', picks: '' }
        };

        // ---- small things ----

        function h(tag, attrs, children) {
            var node = document.createElement(tag);

            Object.keys(attrs || {}).forEach(function (name) {
                var value = attrs[name];

                if (value === null || value === undefined || value === false) {
                    return;
                }

                if (name === 'class') {
                    node.className = value;
                } else if (name === 'text') {
                    node.textContent = value;
                } else if (name === 'html') {
                    // Only ever what the server rendered: Markdown with its HTML stripped, a terminal with its text escaped.
                    node.innerHTML = value;
                } else if (name.indexOf('on') === 0) {
                    node.addEventListener(name.slice(2), value);
                } else {
                    node.setAttribute(name, value === true ? '' : value);
                }
            });

            [].concat(children === undefined || children === null ? [] : children).forEach(function (child) {
                if (child === null || child === undefined || child === false) {
                    return;
                }

                node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
            });

            return node;
        }

        var icons = {};

        Array.prototype.forEach.call(document.getElementById('agent-icons').content.querySelectorAll('[data-icon]'), function (node) {
            icons[node.getAttribute('data-icon')] = node.querySelector('svg');
        });

        function icon(name) {
            return (icons[name] || icons.tool).cloneNode(true);
        }

        // A sentence with its `commands` set as code.
        function prose(text) {
            var fragment = document.createDocumentFragment();

            String(text).split(/(`[^`\n]+`)/).forEach(function (part) {
                if (part.length > 2 && part.charAt(0) === '`' && part.charAt(part.length - 1) === '`') {
                    fragment.appendChild(h('code', { text: part.slice(1, -1) }));
                } else if (part !== '') {
                    fragment.appendChild(document.createTextNode(part));
                }
            });

            return fragment;
        }

        function oneLine(text) {
            return String(text).replace(/\s+/g, ' ').trim();
        }

        function ago(iso) {
            var seconds = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000);

            if (isNaN(seconds)) {
                return '';
            }

            if (seconds < 60) {
                return 'now';
            }

            if (seconds < 3600) {
                return Math.floor(seconds / 60) + 'm';
            }

            if (seconds < 86400) {
                return Math.floor(seconds / 3600) + 'h';
            }

            if (seconds < 86400 * 14) {
                return Math.floor(seconds / 86400) + 'd';
            }

            return new Date(iso).toLocaleDateString();
        }

        function duration(ms) {
            var seconds = ms / 1000;

            if (seconds < 60) {
                return (seconds < 10 ? seconds.toFixed(1) : Math.round(seconds)) + 's';
            }

            var minutes = Math.floor(seconds / 60);
            var rest = Math.round(seconds - minutes * 60);

            if (minutes < 60) {
                return minutes + 'm ' + (rest < 10 ? '0' : '') + rest + 's';
            }

            return Math.floor(minutes / 60) + 'h ' + (minutes % 60) + 'm';
        }

        function compact(number) {
            if (number >= 1000000) {
                return (number / 1000000).toFixed(1) + 'M';
            }

            return number >= 1000 ? (number / 1000).toFixed(1) + 'k' : String(number);
        }

        function request(method, path, body) {
            var options = {
                method: method,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            };

            if (method !== 'GET') {
                options.headers['Content-Type'] = 'application/json';
                options.headers['X-CSRF-TOKEN'] = csrf;
                options.body = JSON.stringify(body || {});
            }

            return fetch(base + path, options).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (!response.ok) {
                        var problem = new Error(response.status === 419
                            ? 'This page is stale: reload it, then send again.'
                            : (data.message || 'The dashboard answered ' + response.status + '.'));
                        problem.status = response.status;

                        throw problem;
                    }

                    return data;
                });
            });
        }

        function agentOf(key) {
            for (var index = 0; index < state.agents.length; index++) {
                if (state.agents[index].key === key) {
                    return state.agents[index];
                }
            }

            return state.agents[0];
        }

        function newDraft(key) {
            var agent = agentOf(key || boot.default_agent);

            return { agent: agent.key, model: agent.settings.model, mode: agent.settings.mode, effort: agent.settings.effort };
        }

        // How the chat is set: the one that is open, or the one about to start.
        function setting() {
            return state.current || state.draft;
        }

        function busy() {
            return !!state.current && state.current.status !== 'idle';
        }

        // ---- the conversations ----

        function renderRail() {
            var open = state.current ? state.current.id : null;
            var drawn = JSON.stringify([open, state.conversations.map(function (chat) { return [chat.id, chat.title, chat.status, chat.agent, ago(chat.updated_at)]; })]);

            if (drawn === state.drawn.rail) {
                return;
            }

            state.drawn.rail = drawn;
            el.list.textContent = '';

            if (!state.conversations.length) {
                el.list.appendChild(h('p', { class: 'ag-rail-empty', text: 'No chat yet. What you ask stays on this machine.' }));

                return;
            }

            state.conversations.forEach(function (chat) {
                var row = h('a', {
                    class: 'ag-conv' + (chat.id === open ? ' is-active' : '') + (chat.status !== 'idle' ? ' is-' + chat.status : ''),
                    href: base + '?c=' + chat.id,
                    title: chat.title || 'New chat',
                    'aria-current': chat.id === open ? 'page' : null
                }, [
                    h('span', { class: 'ag-conv-dot' }),
                    h('span', { class: 'ag-conv-text' }, [
                        h('span', { class: 'ag-conv-title', text: chat.title || 'New chat' }),
                        h('span', { class: 'ag-conv-meta', text: agentOf(chat.agent).short + ' · ' + (chat.status === 'waiting' ? 'waiting for you' : (chat.status === 'running' ? 'working' : ago(chat.updated_at))) })
                    ]),
                    h('button', {
                        type: 'button',
                        class: 'ag-conv-del',
                        title: 'Delete this chat',
                        'aria-label': 'Delete the chat ' + (chat.title || ''),
                        onclick: function (event) {
                            event.preventDefault();
                            event.stopPropagation();
                            removeChat(chat);
                        }
                    }, icon('trash'))
                ]);

                row.addEventListener('click', function (event) {
                    if (event.metaKey || event.ctrlKey || event.shiftKey) {
                        return;
                    }

                    event.preventDefault();
                    openChat(chat.id);
                    root.classList.remove('is-rail-open');
                });

                el.list.appendChild(row);
            });
        }

        function refreshRail() {
            return request('GET', '/conversations').then(function (data) {
                state.conversations = data.conversations;
                renderRail();
            }).catch(function () {});
        }

        function removeChat(chat) {
            if (!window.confirm('Delete “' + (chat.title || 'New chat') + '”? What was said in it is removed from this machine.')) {
                return;
            }

            request('POST', '/conversations/' + chat.id + '/delete').then(function (data) {
                state.conversations = data.conversations;

                if (state.current && state.current.id === chat.id) {
                    startChat();
                } else {
                    renderRail();
                }
            }).catch(function (problem) { warn(problem.message); });
        }

        function clearThread() {
            state.ticket++;
            clearTimeout(state.timer);
            clearInterval(state.clock);
            el.items.textContent = '';
            el.tail.textContent = '';
            state.tools = {};
            state.asks = {};
            state.live = null;
            state.liveText = '';
            state.todo = null;
            state.optimistic = [];
            state.queue = [];
            state.sent = {};
            state.card = null;
            state.form = null;
            state.stick = true;
            state.since = 0;
            state.turnAt = 0;
            state.clock = null;
            state.model = '';
            state.notice = null;
            state.failures = 0;
            state.creating = null;
            el.jump.hidden = true;
            renderQueue();
        }

        function openChat(id) {
            var known = state.conversations.filter(function (chat) { return chat.id === id; })[0] || {};

            clearThread();
            state.current = { id: id, title: known.title || '', agent: known.agent || boot.default_agent, model: '', mode: '', effort: '', status: 'idle', pending: [], rules: [] };
            state.offset = 0;
            history.replaceState(null, '', base + '?c=' + id);
            renderAll();
            poll(true);
        }

        function startChat() {
            clearThread();
            state.current = null;
            state.draft = newDraft(state.draft ? state.draft.agent : null);
            history.replaceState(null, '', base);
            renderAll();
            el.input.focus();
        }

        function renderAll() {
            renderRail();
            renderHead();
            renderPicks();
            renderBanner();
            renderAsk();
            renderWorking();
            renderSend();
            renderHero();
        }

        // The welcome is a new chat's: one that is open is never empty for more than the moment it takes to read.
        function renderHero() {
            el.hero.hidden = state.current !== null || el.items.childElementCount > 0;
        }

        // ---- reading what the agent wrote ----

        function delay() {
            if (state.failures) {
                return Math.min(8000, 1000 * state.failures);
            }

            if (document.hidden) {
                return busy() ? 1500 : 10000;
            }

            // Nothing is written while the agent waits for an answer: the answer itself reads at once.
            if (busy() && state.current.pending.length) {
                return 1200;
            }

            return busy() ? 350 : 3000;
        }

        function poll(now) {
            clearTimeout(state.timer);

            if (!state.current) {
                return;
            }

            var ticket = ++state.ticket;
            var id = state.current.id;

            state.timer = setTimeout(function () {
                request('GET', '/conversations/' + id + '/events?offset=' + state.offset).then(function (data) {
                    if (ticket !== state.ticket) {
                        return;
                    }

                    if (state.failures) {
                        state.failures = 0;
                        renderBanner();
                    }

                    state.offset = data.offset;
                    applyEvents(data.events);
                    setConversation(data.conversation);
                    poll(data.more);
                }).catch(function (problem) {
                    if (ticket !== state.ticket) {
                        return;
                    }

                    if (problem.status === 404) {
                        // Deleted from another tab.
                        refreshRail();
                        startChat();

                        return;
                    }

                    state.failures++;
                    renderBanner();
                    poll(false);
                });
            }, now ? 0 : delay());
        }

        function setConversation(conversation) {
            var was = state.current ? state.current.status : 'idle';
            var listed = false;

            state.current = conversation;

            state.conversations.forEach(function (chat) {
                if (chat.id === conversation.id) {
                    listed = true;
                    chat.title = conversation.title;
                    chat.agent = conversation.agent;
                    chat.updated_at = conversation.updated_at;
                    chat.status = conversation.pending.length ? 'waiting' : conversation.status;
                }
            });

            if (!listed) {
                state.conversations.unshift({ id: conversation.id, title: conversation.title, agent: conversation.agent, status: conversation.status, updated_at: conversation.updated_at });
            }

            renderAll();

            if (was !== 'idle' && conversation.status === 'idle') {
                settle();

                // What was waiting for the turn to end is said now.
                if (state.queue.length && !conversation.pending.length) {
                    var next = state.queue.shift();

                    renderQueue();
                    send(next, false);
                }
            }
        }

        function applyEvents(events) {
            if (!events.length) {
                return;
            }

            events.forEach(function (event) {
                // One line that cannot be drawn does not take the chat with it.
                try {
                    apply(event);
                } catch (problem) {
                    if (window.console) {
                        console.error('Larapilot agent: an event could not be drawn', event, problem);
                    }
                }
            });
            renderHero();
            scroll(false);
        }

        function apply(event) {
            switch (event.type) {
                case 'user':
                    state.turnAt = event.at || 0;
                    state.since = 0;
                    state.todo = null;
                    // Whatever was still asked is answered by what is said next.
                    unasked();

                    if (!event.quiet) {
                        addUser(event.text);
                    }

                    break;
                case 'init':
                    state.model = event.model || state.model;
                    break;
                case 'delta':
                    addDelta(event);
                    break;
                case 'text':
                    addText(event);
                    break;
                case 'thinking':
                    endLive();
                    place(h('details', { class: 'ag-think' }, [
                        h('summary', null, [icon('sparkles'), 'Reasoning']),
                        h('div', { class: 'ag-think-body', text: event.text })
                    ]), event.parent);
                    break;
                case 'tool':
                    addTool(event);
                    break;
                case 'tool_result':
                    addToolResult(event);
                    break;
                case 'ask':
                    addAsked(event);
                    break;
                case 'answered':
                    addAnswered(event);
                    break;
                case 'denied':
                    addNotice({ level: 'warn', text: (event.tool || 'A tool') + ' was not allowed' + (event.reason ? ': ' + event.reason : '.') });
                    break;
                case 'notice':
                    addNotice(event);
                    break;
                case 'result':
                    addResult(event);
                    break;
            }
        }

        function place(node, parent) {
            (parent && state.tools[parent] ? state.tools[parent].kids : el.items).appendChild(node);
        }

        function userBubble(text, pending) {
            var bubble = h('div', { class: 'ag-bubble' });
            var skill = /^\/([A-Za-z0-9][A-Za-z0-9._-]*)(\s|$)/.exec(text);

            if (skill) {
                bubble.appendChild(h('span', { class: 'ag-skillchip', text: '/' + skill[1] }));
                bubble.appendChild(document.createTextNode(text.slice(skill[1].length + 1)));
            } else {
                bubble.textContent = text;
            }

            return h('div', { class: 'ag-user' + (pending ? ' is-pending' : '') }, bubble);
        }

        function addUser(text) {
            endLive();

            // What was sent from here is already drawn: it takes its place in what was said.
            var row = null;

            for (var index = 0; index < state.optimistic.length; index++) {
                if (state.optimistic[index].text === text) {
                    row = state.optimistic.splice(index, 1)[0].row;

                    break;
                }
            }

            row = row || userBubble(text, false);
            row.classList.remove('is-pending');
            el.items.appendChild(row);
        }

        function addDelta(event) {
            if (!state.live) {
                state.live = h('div', { class: 'ag-text ag-plain ag-live' });
                state.liveText = '';
                el.items.appendChild(state.live);
                renderWorking();
            }

            state.liveText += event.text;
            // A question block is drawn as a form once the reply is whole: it is not typed out.
            state.live.textContent = state.liveText.replace(/\n*(`{3,}|~{3,})[ \t]*larapilot-question[\s\S]*$/, '');
        }

        function addText(event) {
            var node = h('div', { class: 'ag-text markdown', html: event.html || null, text: event.html ? null : event.text });

            Array.prototype.forEach.call(node.querySelectorAll('a[href]'), function (link) {
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            });

            if (event.parent) {
                place(node, event.parent);

                return;
            }

            if (state.live) {
                state.live.parentNode.replaceChild(node, state.live);
                state.live = null;
                state.liveText = '';
            } else {
                el.items.appendChild(node);
            }
        }

        // What was typed stays as it is when no whole reply follows it.
        function endLive() {
            if (state.live) {
                state.live.classList.remove('ag-live');

                if (state.live.textContent.trim() === '') {
                    state.live.parentNode.removeChild(state.live);
                }

                state.live = null;
                state.liveText = '';
            }
        }

        function todosOf(event) {
            var input = event.input || {};
            var todos = input.todos || input.items || input.plan;

            return Array.isArray(todos) ? todos : null;
        }

        function addTool(event) {
            endLive();

            if (event.kind === 'todo' && todosOf(event)) {
                addTodo(event);

                return;
            }

            if (state.tools[event.id]) {
                return;
            }

            var body = h('div', { class: 'ag-tool-body' });
            var kids = h('div', { class: 'ag-tool-kids' });
            var mark = h('span', { class: 'ag-tool-state' }, h('span', { class: 'ag-spin' }));
            var row = h('details', { class: 'ag-tool is-run' }, [
                h('summary', null, [
                    h('span', { class: 'ag-tool-ico' }, icon(event.kind)),
                    h('span', { class: 'ag-tool-name', text: event.label || event.name }),
                    h('span', { class: 'ag-tool-sum', text: oneLine(event.summary || ''), title: event.summary || null }),
                    mark,
                    h('span', { class: 'ag-tool-caret' }, icon('chevron'))
                ]),
                body
            ]);

            body.appendChild(toolDetail(event));
            body.appendChild(kids);
            state.tools[event.id] = { row: row, body: body, kids: kids, mark: mark, done: false };
            place(row, event.parent);
        }

        function toolDetail(event) {
            var input = event.input || {};
            var box = document.createDocumentFragment();
            var changes;

            switch (event.kind) {
                case 'shell':
                    if (typeof input.description === 'string' && input.description !== '') {
                        box.appendChild(h('p', { class: 'ag-tool-note', text: input.description }));
                    }

                    box.appendChild(h('pre', { class: 'ag-code', text: '$ ' + (event.summary || '') }));
                    break;
                case 'edit':
                case 'write':
                    changes = diff(input, event.summary);

                    if (changes) {
                        box.appendChild(changes);
                    } else if (Object.keys(input).length) {
                        box.appendChild(pairs(input));
                    }

                    break;
                case 'task':
                    if (typeof input.prompt === 'string') {
                        box.appendChild(h('pre', { class: 'ag-code', text: input.prompt }));
                    }

                    break;
                case 'plan':
                    if (typeof input.plan === 'string') {
                        box.appendChild(h('pre', { class: 'ag-code', text: input.plan }));
                    }

                    break;
                default:
                    if (Object.keys(input).length) {
                        box.appendChild(pairs(input));
                    }
            }

            return box;
        }

        function pairs(input) {
            var list = h('dl', { class: 'ag-kv' });

            Object.keys(input).forEach(function (key) {
                var value = typeof input[key] === 'string' ? input[key] : JSON.stringify(input[key], null, 1);

                list.appendChild(h('dt', { text: key }));
                list.appendChild(h('dd', { text: value.length > 1200 ? value.slice(0, 1200) + '…' : value }));
            });

            return list;
        }

        // What an edit takes away and what it puts in its place.
        function diff(input, path) {
            var changes = [];

            function one(edit) {
                if (edit && (typeof edit.old_string === 'string' || typeof edit.new_string === 'string')) {
                    changes.push([edit.old_string || '', edit.new_string || '']);
                }
            }

            one(input);
            (Array.isArray(input.edits) ? input.edits : []).forEach(one);

            ['content', 'contents', 'file_text'].forEach(function (key) {
                if (!changes.length && typeof input[key] === 'string') {
                    changes.push(['', input[key]]);
                }
            });

            if (!changes.length) {
                return null;
            }

            var box = h('div', { class: 'ag-diff' });

            function lines(text, tone, sign) {
                if (text === '') {
                    return;
                }

                var all = text.split('\n');

                all.slice(0, 80).forEach(function (line) {
                    box.appendChild(h('span', { class: 'ag-diff-line ' + tone, text: sign + line }));
                });

                if (all.length > 80) {
                    box.appendChild(h('span', { class: 'ag-diff-line is-more', text: '… ' + (all.length - 80) + ' more lines' }));
                }
            }

            if (path) {
                box.appendChild(h('div', { class: 'ag-diff-path', text: path }));
            }

            changes.forEach(function (change, index) {
                if (index) {
                    box.appendChild(h('span', { class: 'ag-diff-line is-more', text: '⋯' }));
                }

                lines(change[0], 'is-del', '- ');
                lines(change[1], 'is-add', '+ ');
            });

            return box;
        }

        function addToolResult(event) {
            var tool = state.tools[event.id];

            if (!tool || tool.done) {
                return;
            }

            tool.done = true;
            tool.row.classList.remove('is-run');
            tool.row.classList.add(event.error ? 'is-err' : 'is-ok');
            tool.mark.textContent = '';
            tool.mark.appendChild(icon(event.error ? 'close' : 'check'));

            if (event.text || event.html) {
                tool.body.appendChild(h('div', { class: 'term ag-out' + (event.error ? ' is-err' : '') }, h('div', {
                    class: 'term-body',
                    html: event.html || null,
                    text: event.html ? null : event.text
                })));
            }
        }

        function addTodo(event) {
            var todos = todosOf(event);
            var done = 0;
            var list = h('ul');

            todos.forEach(function (todo) {
                if (!todo) {
                    return;
                }

                var status = todo.status === 'completed' || todo.completed === true ? 'done' : (todo.status === 'in_progress' ? 'doing' : 'todo');

                done += status === 'done' ? 1 : 0;
                list.appendChild(h('li', { class: 'is-' + status }, [
                    h('span', { class: 'ag-todo-box' }, status === 'done' ? icon('check') : null),
                    h('span', { text: String(todo.content || todo.text || todo.step || todo.title || '') })
                ]));
            });

            var box = h('div', { class: 'ag-todo' }, [
                h('div', { class: 'ag-todo-head' }, [icon('todo'), 'To-do', h('span', { text: done + '/' + todos.length })]),
                list
            ]);

            // One list a turn, where the agent last touched it.
            if (state.todo && state.todo.parentNode) {
                state.todo.parentNode.removeChild(state.todo);
            }

            state.todo = box;
            place(box, event.parent);
        }

        function addAsked(event) {
            endLive();

            if (state.asks[event.id]) {
                return;
            }

            var mark = h('span', { class: 'ag-asked-state', text: 'Waiting for you' });
            var more = h('div');
            var head;

            if (event.kind === 'question') {
                head = [icon('question'), h('strong', { text: 'Question' }), h('span', { text: oneLine((event.questions || []).map(function (question) { return question.header || question.question; }).join(' · ')) })];
            } else if (event.tool_kind === 'plan') {
                head = [icon('plan'), h('strong', { text: 'Plan' }), h('span', { text: 'ready to be carried out' })];
            } else {
                head = [icon('lock'), h('strong', { text: event.label || event.tool || 'Permission' }), h('code', { text: oneLine(event.summary || '') })];
            }

            var row = h('div', { class: 'ag-asked is-wait' }, [h('div', { class: 'ag-asked-head' }, head.concat([mark])), more]);

            state.asks[event.id] = { row: row, mark: mark, more: more, ask: event };
            el.items.appendChild(row);
        }

        function addAnswered(event) {
            var asked = state.asks[event.id];

            if (!asked) {
                return;
            }

            var plan = asked.ask.tool_kind === 'plan';
            var tone = 'is-deny';
            var label = 'Denied';

            if (event.behavior === 'allow') {
                tone = 'is-allow';
                label = event.kind === 'question' ? 'Answered' : (plan ? 'Approved' : (event.rule ? 'Always allowed' : 'Allowed'));
            } else if (event.behavior === 'skip') {
                tone = '';
                label = 'Skipped';
            } else if (event.behavior === 'cancelled') {
                tone = '';
                label = 'Not answered';
            } else if (plan) {
                label = 'Keep planning';
            }

            if (event.kind === 'question' && event.behavior === 'allow' && !event.answers) {
                tone = '';
                label = 'Skipped';
            }

            asked.row.className = 'ag-asked ' + tone;
            asked.mark.textContent = label;
            asked.more.textContent = '';

            if (event.answers) {
                var list = h('dl');

                Object.keys(event.answers).forEach(function (question) {
                    list.appendChild(h('dt', { text: question }));
                    list.appendChild(h('dd', { text: event.answers[question] }));
                });

                asked.more.appendChild(list);
            }

            if (event.message) {
                asked.more.appendChild(h('p', { class: 'ag-asked-note', text: '“' + event.message + '”' }));
            }

            delete state.sent[event.id];
        }

        function addNotice(event) {
            endLive();

            var level = event.level === 'error' || event.level === 'warn' ? event.level : 'info';

            el.items.appendChild(h('div', { class: 'ag-notice is-' + level, role: level === 'error' ? 'alert' : null }, [
                icon(level === 'info' ? 'info' : 'alert'),
                h('span', null, prose(event.text || ''))
            ]));
        }

        function addResult(event) {
            endLive();
            settle();

            if (!event.ok && event.text) {
                addNotice({ level: 'error', text: event.text });
            }

            var bits = [event.ok ? 'Done' : ({ interrupted: 'Stopped', timeout: 'Stopped', missing: 'Not started' }[event.subtype] || 'Did not finish')];
            var ms = event.ms || (state.turnAt && event.at > state.turnAt ? event.at - state.turnAt : 0);

            if (ms > 0) {
                bits.push(duration(ms));
            }

            if (event.turns > 1) {
                bits.push(event.turns + ' steps');
            }

            if (typeof event.cost === 'number' && event.cost > 0) {
                bits.push('$' + (event.cost < 0.01 ? event.cost.toFixed(4) : event.cost.toFixed(2)));
            }

            if (event.tokens_in || event.tokens_out) {
                bits.push(compact(event.tokens_in || 0) + ' in · ' + compact(event.tokens_out || 0) + ' out');
            }

            if (event.denials && event.denials.length) {
                bits.push(event.denials.length + ' not allowed');
            }

            el.items.appendChild(h('div', { class: 'ag-result ' + (event.ok ? 'is-ok' : 'is-fail') }, [icon(event.ok ? 'check' : 'stop'), bits.join(' · ')]));
            state.todo = null;
        }

        // The turn is over: nothing is still running, whatever was not told.
        function settle() {
            Object.keys(state.tools).forEach(function (id) {
                var tool = state.tools[id];

                if (!tool.done) {
                    tool.done = true;
                    tool.row.classList.remove('is-run');
                    tool.mark.textContent = '';
                }
            });

            unasked(true);
        }

        // What was asked and is asked no more. A question asked in a reply outlives its turn: the next message answers it.
        function unasked(turnOnly) {
            Object.keys(state.asks).forEach(function (id) {
                var asked = state.asks[id];

                if (asked.row.classList.contains('is-wait') && !(turnOnly && asked.ask.inline)) {
                    asked.row.classList.remove('is-wait');
                    asked.mark.textContent = 'Not answered';
                }
            });
        }

        el.thread.addEventListener('scroll', function () {
            state.stick = el.thread.scrollHeight - el.thread.scrollTop - el.thread.clientHeight < 80;

            if (state.stick) {
                el.jump.hidden = true;
            }
        });

        // The chat follows what is written, until the reader scrolls up to read.
        function scroll(force) {
            if (force || state.stick) {
                el.thread.scrollTop = el.thread.scrollHeight;
                state.stick = true;
                el.jump.hidden = true;
            } else {
                el.jump.hidden = false;
            }
        }

        el.jump.addEventListener('click', function () { scroll(true); });

        // ---- the head ----

        function renderHead() {
            var chat = state.current;
            var agent = agentOf(setting().agent);
            var waiting = !!chat && chat.pending.length > 0;

            el.title.textContent = chat && chat.title ? chat.title : 'New chat';
            el.meta.textContent = chat ? agent.label + (state.model ? ' · ' + state.model : '') : '';
            el.status.hidden = !busy() && !waiting;
            el.status.className = 'ag-status' + (waiting ? ' is-waiting' : '');
            el.status.textContent = waiting ? 'Waiting for you' : 'Working';
            document.title = (waiting ? '● ' : '') + pageTitle;

            var rules = chat ? chat.rules : [];

            el.rules.hidden = !rules.length;
            el.rulesCount.textContent = rules.length + (rules.length === 1 ? ' rule' : ' rules');

            if (!rules.length) {
                el.rules.open = false;

                return;
            }

            el.rulesList.textContent = '';

            rules.forEach(function (rule) {
                el.rulesList.appendChild(h('div', { class: 'ag-rule' }, [
                    h('code', { text: rule.rule, title: rule.label }),
                    h('button', {
                        type: 'button',
                        class: 'icon-btn ghost',
                        title: 'Ask again before this',
                        'aria-label': 'Remove the rule ' + rule.rule,
                        onclick: function () {
                            configure({ rules: rules.filter(function (other) { return other.rule !== rule.rule; }).map(function (other) { return other.rule; }) });
                        }
                    }, icon('close'))
                ]));
            });
        }

        function renderWorking() {
            if (!busy()) {
                el.tail.textContent = '';
                clearInterval(state.clock);
                state.clock = null;
                state.since = 0;

                return;
            }

            if (!state.since) {
                state.since = state.turnAt && state.turnAt <= Date.now() && Date.now() - state.turnAt < 86400000 ? state.turnAt : Date.now();
            }

            var waiting = state.current.pending.length > 0;
            var agent = agentOf(state.current.agent);
            var row = el.tail.firstElementChild;

            if (!row) {
                row = h('div', { class: 'ag-working' }, [h('span', { class: 'ag-dots' }, [h('i'), h('i'), h('i')]), h('span', { 'data-working': true }), h('time')]);
                el.tail.appendChild(row);
            }

            row.querySelector('.ag-dots').hidden = waiting;
            row.querySelector('[data-working]').textContent = waiting ? 'Waiting for your answer' : agent.label + (state.live ? ' is writing' : ' is working');

            var tick = function () {
                var time = el.tail.querySelector('time');

                if (time) {
                    time.textContent = duration(Math.max(0, Date.now() - state.since));
                }
            };

            tick();

            if (!state.clock) {
                state.clock = setInterval(tick, 1000);
            }
        }

        // ---- what the agent runs as ----

        function fill(select, list, value) {
            select.textContent = '';

            list.forEach(function (item) {
                select.appendChild(h('option', { value: item.id, text: item.label }));
            });

            select.value = value;

            if (select.value !== value) {
                select.selectedIndex = 0;
            }
        }

        function renderPicks() {
            var now = setting();
            var agent = agentOf(now.agent);
            var drawn = JSON.stringify([now.agent, now.model, now.mode, now.effort, agent.models.length, state.agents.length]);
            var mode = agent.modes.filter(function (candidate) { return candidate.id === now.mode; })[0] || agent.modes[0];

            el.picks.mode.classList.toggle('is-danger', !!mode.danger);
            el.picks.mode.title = mode.hint;
            el.footMode.textContent = mode.label + ' — ' + mode.hint;

            if (drawn === state.drawn.picks) {
                return;
            }

            state.drawn.picks = drawn;

            var models = agent.models.map(function (model) {
                return { id: model.id, label: model.id === '' ? 'Model: ' + model.label.toLowerCase() : model.label };
            });

            if (now.model && !models.some(function (model) { return model.id === now.model; })) {
                models.push({ id: now.model, label: now.model });
            }

            models.push({ id: '__other', label: 'Other model…' });

            fill(el.picks.agent, state.agents.map(function (other) { return { id: other.key, label: other.label }; }), now.agent);
            fill(el.picks.model, models, now.model);
            fill(el.picks.mode, agent.modes.map(function (candidate) { return { id: candidate.id, label: candidate.label }; }), now.mode);
            fill(el.picks.effort, [{ id: '', label: 'Effort: default' }].concat(agent.efforts.map(function (effort) { return { id: effort, label: 'Effort: ' + effort }; })), now.effort);
            el.picks.effort.hidden = agent.efforts.length === 0;
        }

        function configure(changes) {
            if (!state.current) {
                return;
            }

            request('POST', '/conversations/' + state.current.id + '/configure', changes).then(function (data) {
                setConversation(data.conversation);
            }).catch(function (problem) {
                state.drawn.picks = '';
                renderPicks();
                warn(problem.message);
            });
        }

        Object.keys(el.picks).forEach(function (field) {
            el.picks[field].addEventListener('change', function () {
                var value = el.picks[field].value;
                var changes = {};

                if (field === 'model' && value === '__other') {
                    var typed = window.prompt('The model to ask for, as the command line takes it — an alias or an id:', setting().model || '');

                    state.drawn.picks = '';

                    if (typed === null || !/^[A-Za-z0-9][A-Za-z0-9._:\/\[\]-]{0,119}$/.test(typed.trim())) {
                        renderPicks();

                        return;
                    }

                    value = typed.trim();
                }

                changes[field] = value;

                if (state.current) {
                    configure(changes);

                    return;
                }

                state.draft = field === 'agent' ? newDraft(value) : Object.assign({}, state.draft, changes);
                renderPicks();
                renderBanner();
                renderHead();
            });
        });

        // What stands between the person and a turn: the agent is not there, or not signed in.
        function renderBanner() {
            var agent = agentOf(setting().agent);
            var cli = agent.cli;
            var text = null;
            var error = false;
            var action = null;

            if (state.notice) {
                text = state.notice;
                error = true;
                action = h('button', { type: 'button', class: 'btn outline small', text: 'Dismiss', onclick: function () { state.notice = null; renderBanner(); } });
            } else if (state.failures > 2) {
                text = 'The dashboard does not answer. Trying again…';
                error = true;
            } else if (cli && !cli.installed) {
                text = agent.label + ' is not installed on this machine, or the web server does not find it.';
                action = h('button', { type: 'button', class: 'btn outline small', text: 'Set it up', onclick: openAccounts });
            } else if (cli && cli.signed_in === false && agent.settings.auth === 'subscription') {
                text = agent.label + ' is not signed in. Sign in to your plan here — it is `' + agent.login + '`, on this page — or use an API key.';
                action = h('button', { type: 'button', class: 'btn outline small', text: 'Sign in', onclick: function () { startLogin(agent); } });
            }

            el.accountsDot.hidden = !(cli && (!cli.installed || (cli.signed_in === false && agent.settings.auth === 'subscription')));
            el.banner.hidden = text === null;
            el.banner.className = 'ag-banner' + (error ? ' is-error' : '');
            el.banner.textContent = '';

            if (text !== null) {
                el.banner.appendChild(h('span', null, prose(text)));

                if (action) {
                    el.banner.appendChild(action);
                }
            }
        }

        function warn(message) {
            state.notice = message;
            renderBanner();
        }

        // ---- what the agent asks ----

        function renderAsk() {
            var pending = state.current ? state.current.pending.filter(function (ask) { return !state.sent[ask.id]; }) : [];
            var ask = pending[0];

            if (!ask) {
                el.ask.hidden = true;
                el.ask.textContent = '';
                state.card = null;
                state.form = null;

                return;
            }

            // The one being answered stays as it is: what was picked is not lost to the next read.
            if (state.card === ask.id) {
                return;
            }

            state.card = ask.id;
            el.ask.hidden = false;

            if (ask.kind === 'question') {
                state.form = { ask: ask, step: 0, picks: ask.questions.map(function () { return { labels: [], own: '' }; }) };
                drawQuestion();
            } else {
                state.form = null;
                drawPermission(ask, pending.length);
            }

            scroll(false);
        }

        // A question takes the keys — 1 to 9, Enter — unless something is being written.
        function focusCard() {
            var active = document.activeElement;

            if (el.dialog.open || (active === el.input && el.input.value !== '')) {
                return;
            }

            if (!active || active === document.body || active === el.input || active === el.thread) {
                el.ask.focus({ preventScroll: true });
            }
        }

        function answerOf(question, pick) {
            var own = pick.own.trim();

            if (question.multiSelect) {
                return pick.labels.concat(own ? [own] : []);
            }

            return own || pick.labels[0] || '';
        }

        function answered(question, pick) {
            var answer = answerOf(question, pick);

            return Array.isArray(answer) ? answer.length > 0 : answer !== '';
        }

        function drawQuestion() {
            var form = state.form;
            var ask = form.ask;
            var question = ask.questions[form.step];
            var pick = form.picks[form.step];
            var last = form.step === ask.questions.length - 1;
            var next = h('button', { type: 'button', class: 'btn small', text: last ? (ask.questions.length > 1 ? 'Send answers' : 'Send answer') : 'Next', disabled: !answered(question, pick) });
            var options = h('div', { class: 'ag-opts', role: 'group', 'aria-label': question.question });

            function refresh() {
                Array.prototype.forEach.call(options.children, function (button, index) {
                    var on = pick.labels.indexOf(question.options[index].label) !== -1;

                    button.classList.toggle('is-on', on);
                    button.setAttribute('aria-pressed', on ? 'true' : 'false');
                });

                next.disabled = !answered(question, pick);
            }

            function forward() {
                if (!answered(question, pick)) {
                    return;
                }

                if (!last) {
                    form.step++;
                    drawQuestion();

                    return;
                }

                answer(ask, {
                    behavior: 'allow',
                    answers: ask.questions.map(function (asked, index) { return answerOf(asked, form.picks[index]); })
                });
            }

            var own = h('input', {
                type: 'text',
                class: 'control',
                placeholder: question.options.length ? 'Something else…' : 'Your answer…',
                value: pick.own,
                'aria-label': 'Your own answer',
                oninput: function () {
                    pick.own = own.value;

                    if (!question.multiSelect && own.value.trim() !== '') {
                        pick.labels = [];
                    }

                    refresh();
                },
                onkeydown: function (event) {
                    if (event.key === 'Enter' && !event.isComposing) {
                        event.preventDefault();
                        forward();
                    }
                }
            });

            question.options.forEach(function (option, index) {
                options.appendChild(h('button', {
                    type: 'button',
                    class: 'ag-opt',
                    onclick: function () {
                        var at = pick.labels.indexOf(option.label);

                        if (question.multiSelect) {
                            if (at === -1) {
                                pick.labels.push(option.label);
                            } else {
                                pick.labels.splice(at, 1);
                            }
                        } else {
                            pick.labels = at === -1 ? [option.label] : [];
                            pick.own = '';
                            own.value = '';
                        }

                        refresh();
                    }
                }, [
                    h('span', { class: 'ag-opt-key', text: String(index + 1) }),
                    h('span', { class: 'ag-opt-text' }, [h('strong', { text: option.label }), option.description ? h('span', { text: option.description }) : null]),
                    h('span', { class: 'ag-opt-mark' }, icon('check'))
                ]));
            });

            next.addEventListener('click', forward);
            form.forward = forward;
            form.toggle = function (index) {
                if (options.children[index]) {
                    options.children[index].click();
                }
            };

            el.ask.className = 'ag-card is-question';
            el.ask.textContent = '';
            el.ask.appendChild(h('div', { class: 'ag-card-head' }, [
                icon('question'),
                h('strong', { text: agentOf(state.current.agent).label + ' asks' }),
                question.header ? h('span', { class: 'ag-card-chip', text: question.header }) : null,
                ask.questions.length > 1 ? h('span', { class: 'ag-card-step', text: (form.step + 1) + ' of ' + ask.questions.length }) : null
            ]));
            el.ask.appendChild(h('p', { class: 'ag-card-q', text: question.question }));

            if (question.multiSelect) {
                el.ask.appendChild(h('p', { class: 'ag-card-hint', text: 'Choose as many as apply.' }));
            }

            if (question.options.length) {
                el.ask.appendChild(options);
            }

            el.ask.appendChild(own);
            el.ask.appendChild(h('div', { class: 'ag-card-actions' }, [
                h('button', {
                    type: 'button',
                    class: 'btn plain small',
                    text: 'Skip',
                    title: 'Let the agent go on with what it thinks is best',
                    onclick: function () { answer(ask, { behavior: 'allow', answers: [] }); }
                }),
                h('span', { class: 'ag-space' }),
                form.step > 0 ? h('button', { type: 'button', class: 'btn outline small', text: 'Back', onclick: function () { form.step--; drawQuestion(); } }) : null,
                next
            ]));

            refresh();
            focusCard();
        }

        function drawPermission(ask, count) {
            var agent = agentOf(state.current.agent);
            var plan = ask.tool_kind === 'plan';
            var wants = {
                shell: 'wants to run a command',
                edit: 'wants to edit a file',
                write: 'wants to write a file',
                read: 'wants to read a file',
                search: 'wants to search',
                web: 'wants to reach the web',
                task: 'wants to start a subagent',
                skill: 'wants to run a skill',
                mcp: 'wants to use a tool of an MCP server'
            }[ask.tool_kind] || 'wants to use a tool';
            var note = h('input', {
                type: 'text',
                class: 'control',
                placeholder: plan ? 'To keep planning: what should change? (optional)' : 'To deny: what should it do instead? (optional)',
                'aria-label': 'A note for the agent'
            });
            var changes = !plan && (ask.tool_kind === 'edit' || ask.tool_kind === 'write') ? diff(ask.input || {}, ask.summary) : null;

            el.ask.className = 'ag-card is-permission';
            el.ask.textContent = '';
            el.ask.appendChild(h('div', { class: 'ag-card-head' }, [
                icon(plan ? 'plan' : 'lock'),
                h('strong', { text: plan ? agent.label + ' has a plan' : agent.label + ' ' + wants }),
                plan ? null : h('span', { class: 'ag-card-chip', text: ask.label || ask.tool }),
                count > 1 ? h('span', { class: 'ag-card-step', text: count + ' waiting' }) : null
            ]));

            if (plan && ask.plan) {
                el.ask.appendChild(h('div', { class: 'ag-card-plan markdown', html: ask.plan }));
            } else if (changes) {
                el.ask.appendChild(changes);
            } else if (ask.summary) {
                el.ask.appendChild(h('pre', { class: 'ag-code', text: (ask.tool_kind === 'shell' ? '$ ' : '') + ask.summary }));
            } else if (ask.input && Object.keys(ask.input).length) {
                el.ask.appendChild(pairs(ask.input));
            }

            if (ask.description) {
                el.ask.appendChild(h('p', { class: 'ag-card-hint', text: ask.description }));
            }

            el.ask.appendChild(note);
            el.ask.appendChild(h('div', { class: 'ag-card-actions' }, [
                h('button', {
                    type: 'button',
                    class: 'btn outline small',
                    text: plan ? 'Keep planning' : 'Deny',
                    onclick: function () { answer(ask, { behavior: 'deny', message: note.value.trim() }); }
                }),
                h('span', { class: 'ag-space' }),
                ask.rule && !plan ? h('button', {
                    type: 'button',
                    class: 'btn outline small',
                    title: 'Allow it now, and stop asking for ' + ask.rule + ' in this chat',
                    onclick: function () { answer(ask, { behavior: 'allow', always: true }); }
                }, h('span', { text: 'Always allow ' + (ask.rule_label || ask.rule) })) : null,
                h('button', {
                    type: 'button',
                    class: 'btn small',
                    text: plan ? 'Approve the plan' : 'Allow',
                    onclick: function () { answer(ask, { behavior: 'allow' }); }
                })
            ]));
        }

        function answer(ask, given) {
            var id = state.current.id;

            state.sent[ask.id] = true;
            state.card = null;
            given.ask = ask.id;
            renderAsk();

            request('POST', '/conversations/' + id + '/answer', given).then(function () {
                poll(true);
            }).catch(function (problem) {
                if (problem.status !== 409) {
                    delete state.sent[ask.id];
                }

                warn(problem.message);
                renderAsk();
                poll(true);
            });
        }

        // ---- saying something ----

        function autosize() {
            el.input.style.height = 'auto';
            el.input.style.height = Math.min(el.input.scrollHeight, 224) + 'px';
        }

        function renderSend() {
            var empty = el.input.value.trim() === '';
            var stop = busy() && empty;

            el.send.classList.toggle('is-stop', stop);
            el.send.disabled = !busy() && empty;
            find('[data-send-icon="send"]').hidden = stop;
            find('[data-send-icon="stop"]').hidden = !stop;
            el.send.title = stop ? 'Stop the turn' : (busy() ? 'Send when the turn ends — Ctrl/⌘ Enter stops it and sends now' : 'Send (Enter)');
            el.send.setAttribute('aria-label', stop ? 'Stop' : 'Send');
        }

        function renderQueue() {
            el.queue.textContent = '';
            el.queue.hidden = !state.queue.length;

            state.queue.forEach(function (text, index) {
                el.queue.appendChild(h('div', { class: 'ag-queued' }, [
                    h('b', { text: 'Next' }),
                    h('span', { text: oneLine(text), title: text }),
                    h('button', {
                        type: 'button',
                        class: 'icon-btn ghost',
                        title: 'Do not send this',
                        'aria-label': 'Remove the queued message',
                        onclick: function () {
                            state.queue.splice(index, 1);
                            renderQueue();
                        }
                    }, icon('close'))
                ]));
            });
        }

        function send(text, interrupt) {
            var bubble = userBubble(text, true);
            var mine = { row: bubble, text: text };
            var started;

            if (state.current) {
                started = Promise.resolve(state.current);
            } else {
                // The chat exists from its first message on — one chat, however fast a second message follows.
                state.creating = state.creating || request('POST', '/conversations', state.draft).then(function (data) {
                    state.ticket++;
                    state.current = data.conversation;
                    state.offset = 0;
                    state.creating = null;
                    history.replaceState(null, '', base + '?c=' + data.conversation.id);

                    return data.conversation;
                }, function (problem) {
                    state.creating = null;

                    throw problem;
                });
                started = state.creating;
            }

            state.notice = null;
            state.optimistic.push(mine);
            el.items.appendChild(bubble);
            renderHero();
            scroll(true);

            started.then(function (conversation) {
                return request('POST', '/conversations/' + conversation.id + '/send', { text: text, interrupt: !!interrupt });
            }).then(function (data) {
                setConversation(data.conversation);
                poll(true);
            }).catch(function (problem) {
                var at = state.optimistic.indexOf(mine);

                if (at !== -1) {
                    state.optimistic.splice(at, 1);
                }

                if (bubble.parentNode) {
                    bubble.parentNode.removeChild(bubble);
                }

                // Nothing typed is lost to an error.
                if (el.input.value.trim() === '') {
                    el.input.value = text;
                    autosize();
                }

                renderAll();
                warn(problem.message);
            });
        }

        function interrupt() {
            if (!busy()) {
                return;
            }

            // What was waiting for the turn goes back to the composer: a stop sends nothing.
            if (state.queue.length) {
                el.input.value = state.queue.concat(el.input.value.trim() === '' ? [] : [el.input.value]).join('\n\n');
                state.queue = [];
                renderQueue();
                autosize();
            }

            request('POST', '/conversations/' + state.current.id + '/interrupt').then(function () {
                poll(true);
            }).catch(function (problem) { warn(problem.message); });
        }

        function submit(now) {
            var text = el.input.value.trim();

            if (text === '') {
                interrupt();

                return;
            }

            if (text.length > boot.limit) {
                warn('This message is too long. Point the agent at a file instead.');

                return;
            }

            el.input.value = '';
            autosize();
            closeSlash();

            if (busy() && !now) {
                state.queue.push(text);
                renderQueue();
                renderSend();

                return;
            }

            send(text, busy() && now);
            renderSend();
        }

        // ---- a slash starts a skill ----

        function closeSlash() {
            state.slash = null;
            el.slash.hidden = true;
            el.slash.textContent = '';
        }

        function updateSlash() {
            var typed = /^\/([A-Za-z0-9._-]*)$/.exec(el.input.value);

            if (!typed) {
                closeSlash();

                return;
            }

            var needle = typed[1].toLowerCase();
            var rank = function (skill) {
                var name = skill.name.toLowerCase();

                return name.indexOf(needle) === 0 || name.replace(/^larapilot-/, '').indexOf(needle) === 0 ? 0 : 1;
            };
            var found = state.skills.filter(function (skill) { return skill.name.toLowerCase().indexOf(needle) !== -1; });

            if (!found.length) {
                closeSlash();

                return;
            }

            found.sort(function (a, b) { return rank(a) - rank(b) || a.name.localeCompare(b.name); });
            state.slash = { list: found, index: 0 };
            renderSlash();
        }

        function renderSlash() {
            el.slash.textContent = '';
            el.slash.hidden = false;

            state.slash.list.forEach(function (skill, index) {
                var item = h('button', {
                    type: 'button',
                    class: 'ag-slash-item' + (index === state.slash.index ? ' is-on' : ''),
                    role: 'option',
                    'aria-selected': index === state.slash.index ? 'true' : 'false',
                    // The composer keeps the focus: the menu is picked from, not moved to.
                    onmousedown: function (event) { event.preventDefault(); },
                    onclick: function () { chooseSlash(index); }
                }, [
                    h('code', { text: '/' + skill.name }),
                    h('span', { text: skill.description || '' }),
                    skill.source === 'project' ? h('em', { text: 'project' }) : null
                ]);

                el.slash.appendChild(item);

                if (index === state.slash.index) {
                    item.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function chooseSlash(index) {
            el.input.value = '/' + state.slash.list[index].name + ' ';
            closeSlash();
            autosize();
            renderSend();
            el.input.focus();
        }

        el.input.addEventListener('input', function () {
            autosize();
            updateSlash();
            renderSend();
        });

        el.input.addEventListener('keydown', function (event) {
            if (state.slash) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    state.slash.index = (state.slash.index + (event.key === 'ArrowDown' ? 1 : state.slash.list.length - 1)) % state.slash.list.length;
                    renderSlash();

                    return;
                }

                if ((event.key === 'Enter' && !event.isComposing) || event.key === 'Tab') {
                    event.preventDefault();
                    chooseSlash(state.slash.index);

                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeSlash();

                    return;
                }
            }

            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();

                // An empty Enter stops nothing: a stop is the button.
                if (el.input.value.trim() !== '') {
                    submit(event.metaKey || event.ctrlKey);
                }
            }
        });

        el.input.addEventListener('blur', function () { setTimeout(closeSlash, 120); });

        el.composer.addEventListener('submit', function (event) {
            event.preventDefault();
            submit(false);
        });

        Array.prototype.forEach.call(root.querySelectorAll('[data-starter]'), function (button) {
            button.addEventListener('click', function () {
                el.input.value = button.getAttribute('data-starter');
                autosize();
                renderSend();
                el.input.focus();
                el.input.setSelectionRange(el.input.value.length, el.input.value.length);
            });
        });

        // The options of a question answer to their number, when nothing is being typed.
        document.addEventListener('keydown', function (event) {
            var typing = /^(INPUT|TEXTAREA|SELECT)$/.test((event.target && event.target.tagName) || '') || (event.target && event.target.isContentEditable);

            if (event.key === 'Escape') {
                root.classList.remove('is-rail-open');
                el.rules.open = false;
            }

            if (typing || !state.form || el.dialog.open || event.metaKey || event.ctrlKey || event.altKey) {
                return;
            }

            if (/^[1-9]$/.test(event.key)) {
                event.preventDefault();
                state.form.toggle(Number(event.key) - 1);
            } else if (event.key === 'Enter' && !/^(BUTTON|A|SUMMARY)$/.test((event.target && event.target.tagName) || '')) {
                // On a button, Enter is that button's.
                event.preventDefault();
                state.form.forward();
            }
        });

        document.addEventListener('click', function (event) {
            if (el.rules.open && !el.rules.contains(event.target)) {
                el.rules.open = false;
            }
        });

        // ---- agents & accounts ----

        function copyButton(text) {
            var button = h('button', { type: 'button', title: 'Copy', 'aria-label': 'Copy the command' }, icon('copy'));

            // A page served over plain http on a name of its own has no clipboard API: the old way still copies.
            function legacy() {
                var area = h('textarea', { style: 'position:fixed;top:0;left:0;opacity:0' });

                area.value = text;
                button.parentNode.appendChild(area);
                area.select();

                var copied = false;

                try {
                    copied = document.execCommand('copy');
                } catch (problem) {}

                area.parentNode.removeChild(area);

                return copied ? Promise.resolve() : Promise.reject();
            }

            button.addEventListener('click', function () {
                (navigator.clipboard ? navigator.clipboard.writeText(text).catch(legacy) : legacy()).then(function () {
                    button.textContent = '';
                    button.appendChild(icon('check'));
                    setTimeout(function () {
                        button.textContent = '';
                        button.appendChild(icon('copy'));
                    }, 1400);
                }).catch(function () {});
            });

            return button;
        }

        function command(label, text) {
            return h('div', { class: 'ag-cmd' }, [h('span', { text: label }), h('code', { text: text }), copyButton(text)]);
        }

        // ---- the sign-in of a command line ----
        //
        // The sign-in is the command line's own (`claude auth login`, …), run on this machine: the page is
        // its terminal, and nothing more. What it draws is read a moment at a time; what is typed here — a
        // key, a pasted code — is written to it, as a terminal would.

        var logins = {};   // agent key → the sign-in shown for it
        var loginKeys = { Enter: '\r', Backspace: '\x7f', ArrowUp: '\x1b[A', ArrowDown: '\x1b[B', ArrowRight: '\x1b[C', ArrowLeft: '\x1b[D' };
        var loginStates = {
            starting: ['Starting…', 'is-run'],
            running: ['Waiting for you', 'is-run'],
            done: ['Signed in', 'is-ok'],
            failed: ['Not signed in', 'is-fail'],
            stopped: ['Stopped', ''],
            idle: ['Ended', '']
        };

        // A key is often one space, or Enter alone, and a request is trimmed on its way in: it travels in base64.
        function encodeKeys(text) {
            var bytes = new TextEncoder().encode(text);
            var binary = '';

            for (var index = 0; index < bytes.length; index++) {
                binary += String.fromCharCode(bytes[index]);
            }

            return btoa(binary);
        }

        function loginOf(agent) {
            if (logins[agent.key]) {
                return logins[agent.key];
            }

            var login = { key: agent.key, shown: false, active: false, html: null, timer: null, ticket: 0, queue: [], sending: false, fastUntil: 0 };

            login.state = h('span', { class: 'term-state' });
            login.button = h('button', { type: 'button', class: 'term-btn' });
            login.screen = h('div', { class: 'term-body', role: 'log', 'aria-label': 'What ' + agent.login + ' shows' });
            login.keys = h('textarea', { class: 'ag-login-keys', rows: '1', autocapitalize: 'off', autocomplete: 'off', autocorrect: 'off', spellcheck: 'false', 'aria-label': 'Type into ' + agent.login });
            login.link = h('a', { class: 'btn small', target: '_blank', rel: 'noopener noreferrer', hidden: true, text: 'Open the sign-in page' });
            login.hint = h('p', { class: 'hint', role: 'status' });
            login.term = h('div', { class: 'term ag-login-term' }, [
                h('div', { class: 'term-bar' }, [
                    h('span', { class: 'term-dots', 'aria-hidden': 'true' }, [h('i'), h('i'), h('i')]),
                    h('span', { class: 'term-title', text: agent.login }),
                    login.state,
                    login.button
                ]),
                login.screen,
                login.keys
            ]);
            login.node = h('div', { class: 'ag-login' }, [login.term, h('div', { class: 'ag-login-foot' }, [login.link, login.hint])]);

            // A click in the terminal is a click to type in it — unless it ended a selection, or was on its button.
            login.term.addEventListener('click', function (event) {
                if (!login.button.contains(event.target) && String(window.getSelection()) === '') {
                    login.keys.focus({ preventScroll: true });
                }
            });

            login.keys.addEventListener('keydown', function (event) {
                if (event.isComposing || event.metaKey || event.ctrlKey || event.altKey || !loginKeys[event.key]) {
                    return;
                }

                event.preventDefault();
                typeLogin(login, loginKeys[event.key], false);
            });

            login.keys.addEventListener('paste', function (event) {
                var text = ((event.clipboardData || window.clipboardData).getData('text') || '').slice(0, 1000);

                event.preventDefault();

                if (text !== '') {
                    typeLogin(login, text, true);
                }
            });

            // Whatever the keyboard made of what was pressed — a dead key, an input method — is what is typed.
            function typed(event) {
                if (event.isComposing) {
                    return;
                }

                var text = login.keys.value;

                login.keys.value = '';

                if (text !== '') {
                    typeLogin(login, text, false);
                }
            }

            login.keys.addEventListener('input', typed);
            login.keys.addEventListener('compositionend', typed);

            login.button.addEventListener('click', function () {
                if (!login.active) {
                    login.shown = false;
                    renderAccounts();

                    return;
                }

                login.button.disabled = true;
                request('POST', '/accounts/' + login.key + '/login/stop').then(function (data) {
                    applyLogin(login, data.login);
                }).catch(function () {}).then(function () {
                    login.button.disabled = false;
                    pollLogin(login, true);
                });
            });

            logins[agent.key] = login;

            return login;
        }

        function applyLogin(login, data) {
            var agent = agentOf(login.key);
            var was = login.active;
            var label = loginStates[data.status] || loginStates.idle;
            var hint = data.message || label[0] + '.';
            var link = data.active && typeof data.link === 'string' && /^https:\/\//.test(data.link) ? data.link : null;

            agent.sign_in = data;
            login.active = !!data.active;
            login.state.className = 'term-state ' + label[1];
            login.state.textContent = label[0];
            login.button.textContent = login.active ? 'Stop' : 'Close';

            if (data.html !== login.html) {
                login.html = data.html;
                // What the server drew of the screen: its text escaped, its colours as spans.
                login.screen.innerHTML = data.html || '';
                login.screen.scrollTop = login.screen.scrollHeight;
            }

            login.link.hidden = link === null;

            if (link !== null) {
                login.link.href = link;
            } else {
                login.link.removeAttribute('href');
            }

            if (data.status === 'starting') {
                hint = 'Starting `' + agent.login + '` on this machine…';
            } else if (data.status === 'running' && data.terminal === false) {
                hint = 'This machine gave `' + agent.login + '` no terminal to ask in. If nothing moves, stop it and run the command in a terminal.';
            } else if (data.status === 'running' && link !== null) {
                hint = agent.key === 'codex'
                    ? 'Open the page in a browser on this machine, and approve: Codex takes the sign-in back on localhost.'
                    : 'Open the page and approve. If it gives you a code, click the terminal, paste it there, and press Enter.';
            } else if (data.status === 'running') {
                hint = 'This is `' + agent.login + '`, as in a terminal: click it to type.';
            }

            login.hint.className = 'hint' + (data.status === 'done' ? ' is-ok' : (data.status === 'failed' ? ' is-error' : ''));
            login.hint.textContent = '';
            login.hint.appendChild(prose(hint));

            if (was && !login.active) {
                clearTimeout(login.timer);
                login.ticket++;
                login.queue = [];
                // What the command line now says of its account.
                recheck(false);
            }
        }

        // Read the screen again, in a moment: sooner while something is typed, later while nobody looks.
        function pollLogin(login, soon) {
            var ticket = ++login.ticket;

            clearTimeout(login.timer);

            if (!login.active) {
                return;
            }

            login.timer = setTimeout(function () {
                request('GET', '/accounts/' + login.key + '/login').then(function (data) {
                    if (ticket === login.ticket) {
                        applyLogin(login, data.login);
                    }
                }).catch(function () {}).then(function () {
                    if (ticket === login.ticket) {
                        pollLogin(login);
                    }
                });
            }, soon ? 80 : (Date.now() < login.fastUntil ? 160 : (el.dialog.open && !document.hidden ? 500 : 2000)));
        }

        function typeLogin(login, text, paste) {
            if (!login.active) {
                return;
            }

            login.queue.push({ data: text, paste: paste });
            sendKeys(login);
        }

        function sendKeys(login) {
            if (login.sending || !login.queue.length) {
                return;
            }

            var next = login.queue.shift();

            // What was typed since the last send goes as one; a paste goes alone.
            while (!next.paste && login.queue.length && !login.queue[0].paste && next.data.length < 500) {
                next.data += login.queue.shift().data;
            }

            login.sending = true;
            request('POST', '/accounts/' + login.key + '/login/input', { data: encodeKeys(next.data), paste: next.paste }).catch(function () {
                // The sign-in is over, or the page is stale: nothing more of this goes.
                login.queue = [];
            }).then(function () {
                login.sending = false;
                login.fastUntil = Date.now() + 4000;
                pollLogin(login, true);
                sendKeys(login);
            });
        }

        function startLogin(agent) {
            var login = loginOf(agent);

            function show() {
                if (el.dialog.open) {
                    renderAccounts();
                } else {
                    openAccounts();
                }

                login.node.scrollIntoView({ block: 'nearest' });
                login.keys.focus({ preventScroll: true });
            }

            if (login.shown && login.active) {
                show();

                return;
            }

            login.shown = true;
            login.html = null;
            applyLogin(login, { status: 'starting', active: true, html: '', link: null, terminal: true });
            show();

            request('POST', '/accounts/' + agent.key + '/login').then(function (data) {
                applyLogin(login, data.login);
                pollLogin(login, true);
            }).catch(function (problem) {
                applyLogin(login, { status: 'failed', active: false, html: '', link: null, terminal: true, message: problem.message });
            });
        }

        function renderAccounts(saved) {
            var typing = null;

            Object.keys(logins).forEach(function (key) {
                if (document.activeElement === logins[key].keys) {
                    typing = logins[key];
                }
            });

            el.accounts.textContent = '';

            state.agents.forEach(function (agent) {
                var cli = agent.cli;
                var settings = agent.settings;
                var login = logins[agent.key];

                // A sign-in that goes on — started before the page was opened, or in another tab — is shown here too.
                if (agent.sign_in && agent.sign_in.active && !(login && login.shown)) {
                    login = loginOf(agent);
                    login.shown = true;
                    login.html = null;
                    applyLogin(login, agent.sign_in);
                    pollLogin(login, true);
                }

                var signing = !!(login && login.shown);
                var installed = !!(cli && cli.installed);

                function signIn(text, look) {
                    return h('button', { type: 'button', class: 'btn small ' + look, text: text, onclick: function () { startLogin(agent); } });
                }

                var pills = h('div', { class: 'ag-acct-pills' });
                var message = h('p', { class: 'hint' + (saved === agent.key ? ' is-ok' : ''), role: 'status', text: saved === agent.key ? 'Saved. It applies from the next turn.' : '' });
                var key = h('input', {
                    type: 'password',
                    class: 'control',
                    autocomplete: 'off',
                    spellcheck: 'false',
                    placeholder: settings.has_key ? 'Saved key ' + settings.key_hint + ' — type another to replace it' : agent.key_hint,
                    'aria-label': 'API key for ' + agent.label
                });
                var plan = h('input', { type: 'radio', name: 'auth-' + agent.key, value: 'subscription', checked: settings.auth === 'subscription' });
                var api = h('input', { type: 'radio', name: 'auth-' + agent.key, value: 'api_key', checked: settings.auth === 'api_key' });
                var save = h('button', { type: 'submit', class: 'btn small', text: 'Save' });

                if (!state.checked || !cli) {
                    pills.appendChild(h('span', { class: 'ag-pill', text: 'Checking…' }));
                } else if (!cli.installed) {
                    pills.appendChild(h('span', { class: 'ag-pill is-off', text: 'Not installed' }));
                } else {
                    pills.appendChild(h('span', { class: 'ag-pill is-ok', text: 'Installed' + (cli.version ? ' · ' + cli.version : '') }));
                    pills.appendChild(cli.signed_in === true
                        ? h('span', { class: 'ag-pill is-ok', text: 'Signed in' + (cli.account ? ' · ' + cli.account : '') })
                        : (cli.signed_in === false
                            ? h('span', { class: 'ag-pill is-off', text: 'Not signed in' })
                            : h('span', { class: 'ag-pill is-warn', text: 'Sign-in not known' })));
                }

                key.addEventListener('input', function () {
                    if (key.value.trim() !== '') {
                        api.checked = true;
                    }
                });

                function store(body) {
                    save.disabled = true;
                    message.className = 'hint';
                    message.textContent = 'Saving…';

                    request('POST', '/accounts/' + agent.key, body).then(function (data) {
                        state.agents = data.agents;
                        state.drawn.picks = '';
                        renderAccounts(agent.key);
                        renderPicks();
                        renderBanner();
                    }).catch(function (problem) {
                        save.disabled = false;
                        message.className = 'hint is-error';
                        message.textContent = problem.message;
                    });
                }

                var form = h('form', { class: 'ag-acct' }, [
                    h('div', { class: 'ag-acct-head' }, [h('strong', { text: agent.label }), h('small', { text: agent.vendor + (agent.short !== agent.label ? ' · ' + agent.short : '') }), pills]),
                    h('fieldset', { class: 'ag-acct-run' }, [
                        h('legend', { text: 'Runs on' }),
                        h('label', { class: 'ag-choice' }, [
                            plan,
                            h('strong', { text: 'The plan this command line is signed in to' }),
                            h('span', null, prose(agent.plan.charAt(0).toUpperCase() + agent.plan.slice(1) + '. Sign in once: here, or with `' + agent.login + '` in a terminal on this machine.'))
                        ]),
                        h('label', { class: 'ag-choice' }, [
                            api,
                            h('strong', { text: 'An API key' }),
                            h('span', null, ['Billed to the key, per use. Create one at ', h('a', { href: agent.key_url, target: '_blank', rel: 'noopener noreferrer', text: agent.key_url.replace(/^https:\/\//, '') }), '.']),
                            h('div', { class: 'ag-keyrow' }, [
                                key,
                                settings.has_key ? h('button', {
                                    type: 'button',
                                    class: 'btn outline small',
                                    text: 'Forget the key',
                                    onclick: function () { store({ auth: 'subscription', forget_key: true }); }
                                }) : null
                            ])
                        ])
                    ]),
                    cli && !cli.installed ? command('Install', agent.install) : null,
                    // Signed out: the sign-in of the command line, here on the page or by hand in a terminal.
                    signing ? login.node : (!cli || cli.signed_in !== true
                        ? (installed
                            ? h('div', { class: 'ag-signin' }, [command('Sign in', agent.login), signIn('Sign in here', 'outline')])
                            : command('Sign in', agent.login))
                        : null),
                    h('div', { class: 'ag-acct-foot' }, [
                        message,
                        installed && cli.signed_in === true && !signing ? signIn('Sign in again', 'plain') : null,
                        h('a', { class: 'btn plain small', href: agent.docs, target: '_blank', rel: 'noopener noreferrer', text: 'Setup guide' }),
                        save
                    ])
                ]);

                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    store({ auth: api.checked ? 'api_key' : 'subscription', api_key: key.value.trim() });
                });

                el.accounts.appendChild(form);

                if (signing) {
                    // A node put back where it was starts from its top: a terminal is read from its end.
                    login.screen.scrollTop = login.screen.scrollHeight;
                }
            });

            if (typing && typing.shown) {
                typing.keys.focus({ preventScroll: true });
            }
        }

        function recheck(fresh) {
            el.recheck.disabled = true;

            return request('GET', '/status' + (fresh ? '?fresh=1' : '')).then(function (data) {
                state.agents = data.agents;
                state.checked = true;
                state.drawn.picks = '';
                renderPicks();
                renderBanner();

                if (el.dialog.open) {
                    renderAccounts();
                }
            }).catch(function () {}).then(function () {
                el.recheck.disabled = false;
            });
        }

        function openAccounts() {
            renderAccounts();

            if (!el.dialog.open) {
                el.dialog.showModal();
            }
        }

        find('[data-accounts]').addEventListener('click', openAccounts);
        find('[data-dialog-close]').addEventListener('click', function () { el.dialog.close(); });
        el.recheck.addEventListener('click', function () { recheck(true); });
        el.dialog.addEventListener('click', function (event) {
            if (event.target === el.dialog) {
                el.dialog.close();
            }
        });

        find('[data-new]').addEventListener('click', function () {
            startChat();
            root.classList.remove('is-rail-open');
        });

        find('[data-rail-toggle]').addEventListener('click', function () { root.classList.toggle('is-rail-open'); });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                poll(true);
                refreshRail();

                // Back from the page of the sign-in: what the command line made of it is read at once.
                Object.keys(logins).forEach(function (key) {
                    pollLogin(logins[key], true);
                });
            }
        });

        setInterval(function () {
            if (!document.hidden) {
                refreshRail();
            }
        }, 10000);

        // ---- start ----

        state.draft = newDraft(null);

        if (boot.open) {
            openChat(boot.open);
        } else {
            renderAll();
        }

        if (boot.prompt) {
            el.input.value = boot.prompt;
            renderSend();
        }

        autosize();
        el.input.focus();
        // Which agents are here, and signed in: asked after the page is drawn, never before.
        recheck(false);
    })();
</script>
