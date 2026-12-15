(function () {
    var root = document.getElementById('queue');
    if (!root) return;

    var url = root.dataset.url;
    var baseTitle = document.title;
    var lastStatus = null;

    var labels = {
        waiting: 'Waiting',
        called: "It's your turn!",
        done: 'Completed',
        no_show: 'Marked as no-show',
        cancelled: 'You left the queue'
    };

    function el(id) { return document.getElementById(id); }

    function render(d) {
        el('now-serving').textContent = d.now_serving ? '#' + d.now_serving : '—';
        el('ahead').textContent = d.ahead;
        el('est').textContent = d.ahead === 0 ? "You're next" : '~' + d.est_minutes + ' min';

        var pill = el('status');
        pill.textContent = labels[d.status] || d.status;
        pill.className = 'pill pill-' + d.status;

        // The wait numbers only make sense while still waiting
        el('wait-info').hidden = d.status !== 'waiting';
        el('cancel-form').hidden = d.status !== 'waiting' && d.status !== 'called';

        var called = d.status === 'called';
        document.body.classList.toggle('is-called', called);
        document.title = called ? "Your turn! – " + baseTitle : baseTitle;

        if (called && lastStatus !== 'called' && navigator.vibrate) {
            navigator.vibrate([300, 120, 300, 120, 300]);
        }
        lastStatus = d.status;
    }

    function poll() {
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (!r.ok) throw new Error('bad response');
                return r.json();
            })
            .then(function (d) {
                el('conn').hidden = true;
                render(d);
            })
            .catch(function () {
                el('conn').hidden = false;
            });
    }

    render(JSON.parse(root.dataset.initial));
    setInterval(poll, 5000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) poll();
    });
})();
