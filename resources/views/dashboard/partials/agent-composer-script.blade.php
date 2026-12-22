{{-- What the person writes with, in the agent chat: the message, the files that go with it, the `/` and `@`
     menus, what waits for the turn to end, and the drafts. Part of agent-script, in its closure. --}}
        // ---- what is kept in this browser: a message not sent yet, and whether to notify ----

        var kept = {
            read: function (key) {
                try {
                    return window.localStorage.getItem('larapilot.agent.' + key);
                } catch (problem) {
                    return null;
                }
            },
            write: function (key, value) {
                try {
                    if (value === null || value === '') {
                        window.localStorage.removeItem('larapilot.agent.' + key);
                    } else {
                        window.localStorage.setItem('larapilot.agent.' + key, value);
                    }
                } catch (problem) {}
            }
        };

        function draftKey() {
            return 'draft.' + (state.current ? state.current.id : 'new');
        }

        function keepDraft() {
            kept.write(draftKey(), el.input.value.trim() === '' ? null : el.input.value.slice(0, 20000));
        }

        function takeDraft() {
            el.input.value = kept.read(draftKey()) || '';
            state.recall = null;
            dropFiles();
            autosize();
            renderSend();
        }

        function forgetDraft(id) {
            kept.write('draft.' + id, null);
        }

        // Put something in the composer, ready to go on writing.
        function write(text) {
            el.input.value = text;
            autosize();
            renderSend();
            keepDraft();
            el.input.focus();
            el.input.setSelectionRange(text.length, text.length);
        }

        // ---- saying something ----

        function renderSend() {
            var empty = el.input.value.trim() === '' && !state.files.length;
            var stop = busy() && empty;
            var loading = state.files.some(function (file) { return file.loading; });

            el.send.classList.toggle('is-stop', stop);
            el.send.disabled = loading || (!busy() && empty);
            find('[data-send-icon="send"]').hidden = stop;
            find('[data-send-icon="stop"]').hidden = !stop;
            el.send.title = stop
                ? 'Stop the turn (Esc)'
                : (busy()
                    ? 'Send when the turn ends — with Ctrl/⌘ Enter, ' + (agentOf(state.current.agent).steers ? 'now: it is read at the next step' : 'stop it and send now')
                    : 'Send (Enter)');
            el.send.setAttribute('aria-label', stop ? 'Stop' : 'Send');
        }

        function renderQueue() {
            el.queue.textContent = '';
            el.queue.hidden = !state.queue.length;

            state.queue.forEach(function (message, index) {
                var take = function () {
                    state.queue.splice(index, 1);
                    renderQueue();
                };
                var steers = state.current && agentOf(state.current.agent).steers;

                el.queue.appendChild(h('div', { class: 'ag-queued' }, [
                    h('b', { text: 'Next' }),
                    h('span', { text: oneLine(message.text) + (message.files.length ? ' (+' + message.files.length + ')' : ''), title: message.text }),
                    h('button', {
                        type: 'button',
                        class: 'ag-queued-now',
                        text: 'Send now',
                        title: steers ? 'The agent reads it at its next step, without stopping' : 'Stop the turn, and send this',
                        onclick: function () {
                            take();
                            send(message.text, message.files, steers ? 'steer' : 'interrupt');
                        }
                    }),
                    h('button', {
                        type: 'button',
                        class: 'icon-btn ghost',
                        title: 'Change it',
                        'aria-label': 'Change the queued message',
                        onclick: function () {
                            take();
                            state.files = state.files.concat(message.files);
                            renderFiles();
                            write(message.text + (el.input.value.trim() === '' ? '' : '\n\n' + el.input.value));
                        }
                    }, icon('pencil')),
                    h('button', { type: 'button', class: 'icon-btn ghost', title: 'Do not send this', 'aria-label': 'Remove the queued message', onclick: take }, icon('close'))
                ]));
            });
        }

        // `how`: '' for the next turn, 'steer' for the one that runs, 'interrupt' to stop it first.
        function send(text, files, how) {
            var bubble = userBubble({ text: text, files: files }, true);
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
                    kept.write('draft.new', null);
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
                return request('POST', '/conversations/' + conversation.id + '/send', {
                    text: text,
                    files: files.map(function (file) { return file.name; }),
                    interrupt: how === 'interrupt',
                    steer: how === 'steer'
                });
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
                    state.files = files;
                    renderFiles();
                    write(text);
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
                var waiting = state.queue;

                state.queue = [];
                renderQueue();
                waiting.forEach(function (message) { state.files = state.files.concat(message.files); });
                renderFiles();
                write(waiting.map(function (message) { return message.text; }).concat(el.input.value.trim() === '' ? [] : [el.input.value]).join('\n\n'));
            }

            state.stopping = true;
            renderWorking();
            request('POST', '/conversations/' + state.current.id + '/interrupt').then(function () {
                poll(true);
            }).catch(function (problem) {
                state.stopping = false;
                warn(problem.message);
            });
        }

        function submit(now) {
            var text = el.input.value.trim();
            var files = state.files;

            if (files.some(function (file) { return file.loading; })) {
                return;
            }

            if (text === '' && !files.length) {
                interrupt();

                return;
            }

            if (text.length > boot.limit) {
                warn('This message is too long. Attach it as a file instead.');

                return;
            }

            // A picture says it by itself, but a message is never empty.
            text = text || (files.length > 1 ? 'Look at these files.' : 'Look at this file.');
            el.input.value = '';
            state.files = [];
            state.recall = null;
            keepDraft();
            renderFiles();
            autosize();
            closeMenu();

            if (busy() && !now) {
                state.queue.push({ text: text, files: files });
                renderQueue();
            } else {
                send(text, files, busy() ? (agentOf(state.current.agent).steers ? 'steer' : 'interrupt') : '');
            }

            renderSend();
        }

        // ---- what goes with a message ----

        function dropFiles() {
            state.files.forEach(function (file) {
                if (file.preview) {
                    URL.revokeObjectURL(file.preview);
                }
            });
            state.files = [];
            renderFiles();
        }

        function attach(list) {
            Array.prototype.forEach.call(list, function (file) {
                if (state.files.length >= boot.files_per_message) {
                    warn('A message carries up to ' + boot.files_per_message + ' files.');

                    return;
                }

                if (file.size > boot.file_limit) {
                    warn('“' + file.name + '” is larger than ' + Math.round(boot.file_limit / 1048576) + ' MB. Point the agent at it with @ instead.');

                    return;
                }

                var entry = { name: null, label: file.name || 'image.png', image: /^image\/(png|jpeg|gif|webp)$/.test(file.type), size: file.size, loading: true };
                var form = new FormData();

                entry.preview = entry.image ? URL.createObjectURL(file) : null;
                state.files.push(entry);
                renderFiles();
                form.append('file', file, entry.label);

                fetch(base + '/uploads', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                    body: form
                }).then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (data) {
                        if (!response.ok) {
                            throw new Error(data.message || (response.status === 413 ? '“' + entry.label + '” is larger than this server takes.' : 'The file could not be attached.'));
                        }

                        entry.loading = false;
                        entry.name = data.file.name;
                        entry.label = data.file.label;
                        entry.image = data.file.image;
                        renderFiles();
                    });
                }).catch(function (problem) {
                    state.files = state.files.filter(function (other) { return other !== entry; });
                    renderFiles();
                    warn(problem.message);
                });
            });
        }

        function renderFiles() {
            el.files.textContent = '';
            el.files.hidden = !state.files.length;

            state.files.forEach(function (file) {
                el.files.appendChild(h('span', { class: 'ag-file' + (file.loading ? ' is-loading' : ''), title: file.label }, [
                    file.preview ? h('img', { src: file.preview, alt: '' }) : icon(file.image ? 'image' : 'file'),
                    h('span', { text: file.label }),
                    file.loading ? h('span', { class: 'ag-spin' }) : h('button', {
                        type: 'button',
                        'aria-label': 'Remove ' + file.label,
                        title: 'Remove',
                        onclick: function () {
                            state.files = state.files.filter(function (other) { return other !== file; });
                            renderFiles();
                            el.input.focus();
                        }
                    }, icon('close'))
                ]));
            });

            renderSend();
        }

        find('[data-attach]').addEventListener('click', function () { el.picker.click(); });
        el.picker.addEventListener('change', function () {
            attach(el.picker.files);
            el.picker.value = '';
            el.input.focus();
        });
        el.input.addEventListener('paste', function (event) {
            if (event.clipboardData && event.clipboardData.files.length) {
                event.preventDefault();
                attach(event.clipboardData.files);
            }
        });

        (function () {
            var pane = find('.ag-pane');
            var depth = 0;

            function carries(event) {
                return event.dataTransfer && Array.prototype.indexOf.call(event.dataTransfer.types || [], 'Files') !== -1;
            }

            function over(on) {
                depth = on ? depth : 0;
                pane.classList.toggle('is-drop', on);
            }

            pane.addEventListener('dragenter', function (event) {
                if (carries(event)) {
                    event.preventDefault();
                    depth++;
                    over(true);
                }
            });
            pane.addEventListener('dragover', function (event) {
                if (carries(event)) {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'copy';
                }
            });
            pane.addEventListener('dragleave', function (event) {
                if (carries(event) && --depth <= 0) {
                    over(false);
                }
            });
            pane.addEventListener('drop', function (event) {
                if (carries(event)) {
                    event.preventDefault();
                    over(false);
                    attach(event.dataTransfer.files);
                    el.input.focus();
                }
            });
        })();

        // ---- a slash starts a skill, an @ names a file ----

        function closeMenu() {
            state.menu = null;
            el.slash.hidden = true;
            el.slash.textContent = '';
            el.input.removeAttribute('aria-activedescendant');
        }

        function updateMenu() {
            var typed = /^\/([A-Za-z0-9._:-]*)$/.exec(el.input.value);
            var named = /(^|\s)@([^\s@]*)$/.exec(el.input.value.slice(0, el.input.selectionStart));

            clearTimeout(state.asking);

            if (typed) {
                openSlash(typed[1].toLowerCase());
            } else if (named) {
                // A moment after the last key: one search a word, not one a letter.
                state.asking = setTimeout(function () { openFiles(named[2]); }, state.menu ? 90 : 0);
            } else {
                closeMenu();
            }
        }

        function openSlash(needle) {
            var known = {};
            var rank = function (item) {
                var name = item.name.toLowerCase();

                return name.indexOf(needle) === 0 || name.replace(/^larapilot-/, '').indexOf(needle) === 0 ? 0 : 1;
            };
            var found = state.skills.concat(state.commands.map(function (name) {
                return { name: name, description: { compact: 'Sum the conversation up, to make room', context: 'What fills the conversation', usage: 'What is left of your plan', review: 'Review the changes' }[name] || '', source: 'agent' };
            })).filter(function (item) {
                var name = item.name.toLowerCase();
                var fresh = !known[name] && name.indexOf(needle) !== -1;

                known[name] = true;

                return fresh;
            });

            found.sort(function (a, b) { return rank(a) - rank(b) || (a.source === 'agent') - (b.source === 'agent') || a.name.localeCompare(b.name); });
            openMenu(found.map(function (item) {
                return { code: '/' + item.name, text: item.description || '', tag: { project: 'project', agent: agentOf(setting().agent).short }[item.source], value: '/' + item.name + ' ', from: 0 };
            }), 'Skills');
        }

        function openFiles(needle) {
            var before = el.input.value.slice(0, el.input.selectionStart);
            var from = before.length - needle.length - 1;

            request('GET', '/files?q=' + encodeURIComponent(needle)).then(function (data) {
                // What was typed meanwhile asked again.
                if (el.input.value.slice(0, el.input.selectionStart) !== before) {
                    return;
                }

                openMenu(data.files.map(function (path) {
                    return { code: path.replace(/^.*\//, ''), text: path, value: '@' + path + ' ', from: from };
                }), 'Files');
            }).catch(closeMenu);
        }

        function openMenu(list, label) {
            if (!list.length) {
                closeMenu();

                return;
            }

            state.menu = { list: list, index: 0 };
            el.slash.setAttribute('aria-label', label);
            renderMenu();
        }

        function renderMenu() {
            el.slash.textContent = '';
            el.slash.hidden = false;

            state.menu.list.forEach(function (option, index) {
                var on = index === state.menu.index;
                var item = h('button', {
                    type: 'button',
                    id: 'agent-option-' + index,
                    class: 'ag-slash-item' + (on ? ' is-on' : ''),
                    role: 'option',
                    'aria-selected': on ? 'true' : 'false',
                    // The composer keeps the focus: the menu is picked from, not moved to.
                    onmousedown: function (event) { event.preventDefault(); },
                    onclick: function () { choose(index); }
                }, [h('code', { text: option.code }), h('span', { text: option.text }), option.tag ? h('em', { text: option.tag }) : null]);

                el.slash.appendChild(item);

                if (on) {
                    el.input.setAttribute('aria-activedescendant', item.id);
                    item.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function choose(index) {
            var option = state.menu.list[index];
            var caret = el.input.selectionStart;
            var after = el.input.value.slice(caret).replace(/^ /, '');

            el.input.value = el.input.value.slice(0, option.from) + option.value + after;
            caret = option.from + option.value.length;
            closeMenu();
            autosize();
            renderSend();
            keepDraft();
            el.input.focus();
            el.input.setSelectionRange(caret, caret);
        }

        // ---- the keys of the composer ----

        // The next mode, but never by a key the one that asks about nothing.
        function nextMode() {
            var now = setting();
            var modes = agentOf(now.agent).modes.filter(function (mode) { return !mode.danger; });
            var at = modes.map(function (mode) { return mode.id; }).indexOf(now.mode);
            var next = modes.length ? modes[(at + 1) % modes.length].id : now.mode;

            if (next === now.mode) {
                return;
            }

            if (state.current) {
                state.current.mode = next;
                configure({ mode: next });
            } else {
                state.draft = Object.assign({}, state.draft, { mode: next });
            }

            renderPicks();
        }

        // What was said before, as a terminal gives it back.
        function recall(back) {
            var at = state.recall === null || state.recall === undefined ? state.said.length : state.recall;
            var next = at + (back ? -1 : 1);

            if (next < 0) {
                return;
            }

            state.recall = next >= state.said.length ? null : next;
            el.input.value = state.recall === null ? '' : state.said[next];
            autosize();
            renderSend();
        }

        el.input.addEventListener('input', function () {
            state.recall = null;
            autosize();
            updateMenu();
            renderSend();
            clearTimeout(state.keeping);
            state.keeping = setTimeout(keepDraft, 400);
        });

        el.input.addEventListener('keydown', function (event) {
            var recalling = state.recall !== null && state.recall !== undefined;

            if (state.menu) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    state.menu.index = (state.menu.index + (event.key === 'ArrowDown' ? 1 : state.menu.list.length - 1)) % state.menu.list.length;
                    renderMenu();

                    return;
                }

                if ((event.key === 'Enter' && !event.isComposing) || (event.key === 'Tab' && !event.shiftKey)) {
                    event.preventDefault();
                    choose(state.menu.index);

                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    closeMenu();

                    return;
                }
            }

            if (event.key === 'Tab' && event.shiftKey) {
                event.preventDefault();
                nextMode();
            } else if (event.key === 'Escape' && busy() && !state.stopping) {
                event.preventDefault();
                interrupt();
            } else if ((event.key === 'ArrowUp' && (el.input.value === '' || recalling) && state.said.length) || (event.key === 'ArrowDown' && recalling)) {
                event.preventDefault();
                recall(event.key === 'ArrowUp');
            } else if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();

                // An empty Enter stops nothing: a stop is the button, or Esc.
                if (el.input.value.trim() !== '' || state.files.length) {
                    submit(event.metaKey || event.ctrlKey);
                }
            }
        });

        el.input.addEventListener('blur', function () { setTimeout(closeMenu, 120); });
        window.addEventListener('pagehide', keepDraft);

        el.composer.addEventListener('submit', function (event) {
            event.preventDefault();
            submit(false);
        });

        Array.prototype.forEach.call(root.querySelectorAll('[data-starter]'), function (button) {
            button.addEventListener('click', function () { write(button.getAttribute('data-starter')); });
        });

        // ---- the menu of a chat ----

        function rename() {
            var input = h('input', { type: 'text', class: 'control ag-rename', maxlength: '120', value: state.current.title || '', 'aria-label': 'The name of the chat' });
            var over = false;

            function done(save) {
                if (over) {
                    return;
                }

                over = true;
                el.title.hidden = false;
                input.parentNode.removeChild(input);

                if (save && input.value.trim() !== '' && input.value.trim() !== state.current.title) {
                    el.title.textContent = input.value.trim();
                    configure({ title: input.value.trim() });
                }
            }

            input.addEventListener('blur', function () { done(true); });
            input.addEventListener('keydown', function (event) {
                if ((event.key === 'Enter' && !event.isComposing) || event.key === 'Escape') {
                    event.preventDefault();
                    done(event.key === 'Enter');
                    el.input.focus();
                }
            });
            el.more.open = false;
            el.title.hidden = true;
            el.title.parentNode.insertBefore(input, el.title);
            input.focus();
            input.select();
        }

        el.rename.addEventListener('click', rename);
        el.title.addEventListener('dblclick', function () {
            if (state.current) {
                rename();
            }
        });
        el.exports.addEventListener('click', function () { el.more.open = false; });
        el.remove.addEventListener('click', function () {
            el.more.open = false;
            removeChat(state.current);
        });

        // How full the conversation is: past a point the agent sums it up by itself, and forgets the detail.
        function renderContext(chat) {
            var share = chat && chat.context && chat.window ? Math.min(100, Math.round(chat.context / chat.window * 100)) : null;

            el.context.hidden = share === null;

            if (share === null) {
                return;
            }

            el.context.className = 'ag-context' + (share >= 80 ? ' is-full' : '');
            el.context.style.setProperty('--full', share + '%');
            el.context.lastElementChild.textContent = share + '%';
            el.context.title = compact(chat.context) + ' of ' + compact(chat.window) + ' tokens fill this conversation.' + (state.commands.indexOf('compact') === -1 ? '' : ' Click to sum it up and make room.');
        }

        el.context.addEventListener('click', function () {
            if (state.commands.indexOf('compact') !== -1 && el.input.value.trim() === '') {
                write('/compact ');
            }
        });

        // ---- a word when the page is not looked at ----

        // A browser notifies from a secure page only: localhost, or https.
        var notifies = 'Notification' in window && window.isSecureContext;

        function wantsNotice() {
            return notifies && Notification.permission === 'granted' && kept.read('notify') === '1';
        }

        function renderNotify() {
            el.notify.hidden = !notifies || Notification.permission === 'denied';
            el.notify.setAttribute('aria-checked', wantsNotice() ? 'true' : 'false');
        }

        function notify(chat, text) {
            if (!wantsNotice() || (!document.hidden && document.hasFocus())) {
                return;
            }

            try {
                var notice = new Notification(chat.title || agentOf(chat.agent).label, { body: text, tag: 'larapilot-' + chat.id });

                notice.onclick = function () {
                    window.focus();
                    notice.close();
                };
            } catch (problem) {}
        }

        el.notify.addEventListener('click', function () {
            if (wantsNotice()) {
                kept.write('notify', null);
                renderNotify();

                return;
            }

            Notification.requestPermission().then(function (answer) {
                kept.write('notify', answer === 'granted' ? '1' : null);
                renderNotify();
            });
        });
        renderNotify();

        // ---- the files as they were ----

        function askRewind(message) {
            var go = find('[data-rewind-go]', el.rewind);
            var body = find('[data-rewind-body]', el.rewind);

            if (busy()) {
                warn('The agent is working: stop it first.');

                return;
            }

            state.rewind = message;
            state.expect = Date.now() + 60000;
            go.disabled = true;
            body.textContent = '';
            body.appendChild(h('p', { class: 'ag-working' }, [h('span', { class: 'ag-spin' }), 'Looking at what changed since…']));
            el.rewind.showModal();

            request('POST', '/conversations/' + state.current.id + '/rewind', { uuid: message.uuid, dry_run: true }).then(function () {
                poll(true);
            }).catch(function (problem) {
                addRewound({ dry: true, uuid: message.uuid, ok: false, text: problem.message });
            });
        }

        function addRewound(event) {
            var files = event.files || [];

            if (!event.dry) {
                state.expect = 0;
                addNotice(event.ok
                    ? { level: 'info', text: files.length ? 'Put back as they were: ' + files.map(function (file) { return '`' + file + '`'; }).join(', ') + '.' : 'The files were already as they were before that message.' }
                    : { level: 'warn', text: 'The files could not be put back. ' + event.text });

                return;
            }

            // Asked by this page, just now: one read again later has nobody waiting for it.
            if (!state.rewind || state.rewind.uuid !== event.uuid || !el.rewind.open) {
                return;
            }

            var body = find('[data-rewind-body]', el.rewind);

            state.expect = 0;
            body.textContent = '';

            if (!event.ok) {
                body.appendChild(h('p', { class: 'ag-rewind-none', text: event.text }));
            } else if (!files.length) {
                body.appendChild(h('p', { class: 'ag-rewind-none', text: 'The agent edited nothing since this message.' }));
            } else {
                body.appendChild(h('ul', null, files.map(function (file) { return h('li', null, h('code', { text: file })); })));
                body.appendChild(h('p', { class: 'hint', text: '+' + event.added + ' −' + event.removed + ' lines. What commands changed — migrations, installed packages — stays, and so does what you edited elsewhere in the project.' }));
            }

            find('[data-rewind-go]', el.rewind).disabled = !event.ok || !files.length;
        }

        find('[data-rewind-go]', el.rewind).addEventListener('click', function () {
            var message = state.rewind;

            el.rewind.close();
            state.expect = Date.now() + 60000;
            request('POST', '/conversations/' + state.current.id + '/rewind', { uuid: message.uuid, dry_run: false }).then(function () {
                poll(true);
            }).catch(function (problem) { warn(problem.message); });
        });
        Array.prototype.forEach.call(el.rewind.querySelectorAll('[data-rewind-close]'), function (button) {
            button.addEventListener('click', function () { el.rewind.close(); });
        });
