/* Notification polling + accept/decline popups.
 * Reads config from window.SOKAN (set in the layout). */
(function () {
    "use strict";

    var cfg = window.SOKAN;
    if (!cfg) return;

    /* -------- Mobile nav: hamburger toggles the collapsed menu -------- */
    (function mobileNav() {
        var toggle = document.getElementById("nav-toggle");
        var bar    = document.getElementById("topbar");
        if (!toggle || !bar) return;

        function setOpen(open) {
            bar.classList.toggle("open", open);
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        }
        toggle.addEventListener("click", function () {
            setOpen(!bar.classList.contains("open"));
        });
        // Tapping a nav link or resizing back to desktop closes the menu.
        bar.querySelectorAll(".nav a").forEach(function (a) {
            a.addEventListener("click", function () { setOpen(false); });
        });
        window.addEventListener("resize", function () {
            if (window.innerWidth > 760) setOpen(false);
        });
    })();

    var stack = document.getElementById("notif-stack");
    var POLL_MS = 5000;
    var shown = {}; // ids already on screen, so we never double-render

    function esc(s) {
        var d = document.createElement("div");
        d.textContent = s == null ? "" : s;
        return d.innerHTML;
    }

    var ICONS = { tea: "🍵", lunch: "🍽️", game: "🎮", custom: "✨" };

    function render(n) {
        if (shown[n.id]) return;
        shown[n.id] = true;

        var card = document.createElement("div");
        card.className = "notif";
        card.innerHTML =
            '<h4>' + (ICONS[n.kind] || "📣") + " " + esc(n.title) + "</h4>" +
            (n.message ? "<p>" + esc(n.message) + "</p>" : "") +
            '<p class="meta">from ' + esc(n.creator) + "</p>" +
            '<div class="notif-actions">' +
            '<button class="btn btn-sm btn-success" data-a="accepted">Accept</button>' +
            '<button class="btn btn-sm btn-ghost" data-a="declined">Decline</button>' +
            "</div>";

        card.querySelectorAll("button").forEach(function (btn) {
            btn.addEventListener("click", function () {
                respond(n.id, btn.getAttribute("data-a"), card);
            });
        });
        stack.appendChild(card);
    }

    function respond(id, answer, card) {
        var body = new URLSearchParams();
        body.set("id", id);
        body.set("response", answer);
        body.set("_csrf", cfg.csrf);

        fetch(cfg.respondUrl, {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: body.toString(),
            credentials: "same-origin"
        }).then(function () {
            card.style.opacity = "0.5";
            setTimeout(function () { card.remove(); }, 200);
        }).catch(function () {
            /* leave the card up so the user can retry */
        });
    }

    function poll() {
        fetch(cfg.pollUrl, { credentials: "same-origin" })
            .then(function (r) { return r.ok ? r.json() : { notifications: [] }; })
            .then(function (data) {
                (data.notifications || []).forEach(render);
            })
            .catch(function () { /* transient; try again next tick */ });
    }

    poll();
    setInterval(poll, POLL_MS);

    /* Show the "hours taught" input only when the Teaching tier is selected. */
    document.querySelectorAll(".fulfill-form").forEach(function (form) {
        var select = form.querySelector(".tier-select");
        var hours = form.querySelector(".hours-field");
        if (!select || !hours) return;
        function sync() {
            var opt = select.options[select.selectedIndex];
            hours.hidden = opt.getAttribute("data-perhour") !== "1";
        }
        select.addEventListener("change", sync);
        sync();
    })

    /* ---------------------------------------------------------------- */
    /* Global chatroom: render backlog server-side, poll for the rest.   */
    /* Only runs on the chat page (guarded by #chat-log).                */
    /* ---------------------------------------------------------------- */
    (function chat() {
        var log = document.getElementById("chat-log");
        if (!log || !cfg.chatPollUrl) return;

        var form   = document.getElementById("chat-form");
        var input  = document.getElementById("chat-input");
        var empty  = document.getElementById("chat-empty");
        var me     = parseInt(log.getAttribute("data-me"), 10) || 0;
        var lastId = parseInt(log.getAttribute("data-last-id"), 10) || 0;
        var CHAT_POLL_MS = 3000;

        function atBottom() {
            return log.scrollHeight - log.scrollTop - log.clientHeight < 48;
        }
        function scrollDown() { log.scrollTop = log.scrollHeight; }

        function append(m) {
            if (empty) { empty.remove(); empty = null; }
            var wrap = document.createElement("div");
            wrap.className = "chat-msg" + (m.user_id === me ? " mine" : "");
            wrap.innerHTML =
                '<div class="chat-msg-head"><span class="chat-author">' + esc(m.author) +
                '</span> <span class="meta">' + esc(m.created_at) + "</span></div>" +
                '<div class="chat-bubble"></div>';
            // Assign body as text (never HTML) — CSS pre-wrap keeps line breaks.
            wrap.querySelector(".chat-bubble").textContent = m.body == null ? "" : m.body;
            log.appendChild(wrap);
        }

        function poll() {
            fetch(cfg.chatPollUrl + "?after=" + lastId, { credentials: "same-origin" })
                .then(function (r) { return r.ok ? r.json() : { messages: [] }; })
                .then(function (data) {
                    if (typeof data.me === "number") me = data.me;
                    var msgs = data.messages || [];
                    if (!msgs.length) return;
                    var stick = atBottom();
                    msgs.forEach(function (m) {
                        append(m);
                        if (m.id > lastId) lastId = m.id;
                    });
                    if (stick) scrollDown();
                })
                .catch(function () { /* transient; retry next tick */ });
        }

        if (form && input) {
            form.addEventListener("submit", function (ev) {
                ev.preventDefault();
                var body = input.value.trim();
                if (!body) return;
                var params = new URLSearchParams();
                params.set("body", body);
                params.set("_csrf", cfg.csrf);
                fetch(cfg.chatPostUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                        "X-Requested-With": "fetch"
                    },
                    body: params.toString(),
                    credentials: "same-origin"
                }).then(function () {
                    input.value = "";
                    input.focus();
                    poll();
                }).catch(function () { /* leave text so the user can retry */ });
            });
        }

        scrollDown();
        poll();
        setInterval(poll, CHAT_POLL_MS);
    })();

    /* ---------------------------------------------------------------- */
    /* Like/dislike: submit reactions via fetch and patch counts inline. */
    /* Falls back to a normal form POST if JS is unavailable.            */
    /* ---------------------------------------------------------------- */
    document.querySelectorAll(".react-bar").forEach(function (bar) {
        bar.querySelectorAll(".react-form").forEach(function (form) {
            form.addEventListener("submit", function (ev) {
                ev.preventDefault();
                var data = new URLSearchParams(new FormData(form));
                fetch(form.action, {
                    method: "POST",
                    headers: { "X-Requested-With": "fetch" },
                    body: data,
                    credentials: "same-origin"
                }).then(function (r) { return r.ok ? r.json() : null; })
                  .then(function (res) {
                      if (!res || !res.ok) return;
                      var likeC = bar.querySelector('.react-count[data-kind="likes"]');
                      var disC  = bar.querySelector('.react-count[data-kind="dislikes"]');
                      if (likeC) likeC.textContent = res.likes;
                      if (disC)  disC.textContent = res.dislikes;
                      var likeBtn = bar.querySelector(".react-btn.like");
                      var disBtn  = bar.querySelector(".react-btn.dislike");
                      if (likeBtn) likeBtn.classList.toggle("active", res.mine === 1);
                      if (disBtn)  disBtn.classList.toggle("active", res.mine === -1);
                  }).catch(function () { /* fall back silently */ });
            });
        });
    });
})();
