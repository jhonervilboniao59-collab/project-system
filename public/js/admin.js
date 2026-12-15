(function () {
    var root = document.getElementById('admin');
    if (!root) return;

    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var rowsEl = document.getElementById('rows');
    var emptyEl = document.getElementById('empty');
    var toastEl = document.getElementById('toast');

    var labels = {
        waiting: 'Waiting',
        called: 'Being served',
        done: 'Done',
        no_show: 'No-show',
        cancelled: 'Cancelled'
    };

    function api(url, method, body) {
        var opts = {
            method: method || 'GET',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        if (body) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        return fetch(url, opts).then(function (r) {
            if (r.status === 401 || r.status === 419) {
                window.location.reload();
                throw new Error('session expired');
            }
            if (!r.ok) {
                return r.json().catch(function () { return {}; }).then(function (e) {
                    throw new Error((e && e.message) || 'Request failed');
                });
            }
            return r.json();
        });
    }

    function toast(msg) {
        toastEl.textContent = msg;
    }

    function cell(text) {
        var td = document.createElement('td');
        td.textContent = text;
        return td;
    }

    function actionButton(label, entryId, action) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-small';
        b.textContent = label;
        b.addEventListener('click', function () {
            api(root.dataset.entryBase + '/' + entryId + '/' + action, 'POST')
                .then(load)
                .catch(function (e) { toast(e.message); });
        });
        return b;
    }

    function render(data) {
        document.getElementById('s-waiting').textContent = data.stats.waiting;
        document.getElementById('s-serving').textContent = data.stats.serving;
        document.getElementById('s-done').textContent = data.stats.done;

        rowsEl.textContent = '';
        emptyEl.hidden = data.entries.length > 0;

        data.entries.forEach(function (e) {
            var tr = document.createElement('tr');
            if (e.status === 'called') tr.className = 'row-called';
            if (['done', 'no_show', 'cancelled'].indexOf(e.status) !== -1) tr.className = 'row-closed';

            tr.appendChild(cell('#' + e.number));
            tr.appendChild(cell(e.name));
            tr.appendChild(cell(e.phone || '—'));
            tr.appendChild(cell(e.joined_at));

            var statusTd = document.createElement('td');
            var pill = document.createElement('span');
            pill.className = 'pill pill-' + e.status;
            pill.textContent = labels[e.status] || e.status;
            statusTd.appendChild(pill);
            tr.appendChild(statusTd);

            var actions = document.createElement('td');
            actions.className = 'actions';
            if (e.status === 'called') {
                actions.appendChild(actionButton('Done', e.id, 'done'));
                actions.appendChild(actionButton('No-show', e.id, 'no-show'));
            } else if (e.status === 'waiting') {
                actions.appendChild(actionButton('Remove', e.id, 'cancel'));
            }
            tr.appendChild(actions);

            rowsEl.appendChild(tr);
        });
    }

    function load() {
        return api(root.dataset.entries).then(render).catch(function (e) { toast(e.message); });
    }

    document.getElementById('call-next').addEventListener('click', function (ev) {
        var btn = ev.currentTarget;
        btn.disabled = true;
        api(root.dataset.callNext, 'POST')
            .then(function (r) { toast(r.message); return load(); })
            .catch(function (e) { toast(e.message); })
            .then(function () { btn.disabled = false; });
    });

    document.getElementById('walk-in').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var form = ev.currentTarget;
        var body = {
            name: form.name.value,
            phone: form.phone.value || null,
            email: form.email.value || null
        };
        api(root.dataset.walkIn, 'POST', body)
            .then(function (r) { toast('Added as #' + r.number); form.reset(); return load(); })
            .catch(function (e) { toast(e.message); });
    });

    load();
    setInterval(load, 5000);
})();
