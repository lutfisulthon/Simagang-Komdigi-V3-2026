/*
 * PREVIEW LOKAL (frontend saja): menggabungkan notifikasi contoh approval mitra ke lonceng.
 * Dimuat hanya bila routes/approval-preview.php aktif (window.SimagangApprovalNotifs terisi).
 * Setelah backend mengirim notifikasi database asli (jenis mitra_*), file ini tidak diperlukan lagi.
 */
(function () {
    const items = window.SimagangApprovalNotifs || [];
    if (!window.WS || !WS.api || !WS.api.notifications) return;

    const KEY = 'apv-notif-read';
    const readSet = () => {
        try { return new Set(JSON.parse(localStorage.getItem(KEY)) || []); } catch (_) { return new Set(); }
    };
    const markIds = (ids) => {
        const set = readSet();
        ids.forEach((id) => set.add(id));
        try { localStorage.setItem(KEY, JSON.stringify([...set])); } catch (_) { /* storage tidak tersedia */ }
    };
    const mock = () => {
        const set = readSet();
        return items.map((n) => Object.assign({}, n, { read_at: set.has(n.id) ? n.created_at : null }));
    };
    const time = (n) => Date.parse(n.created_at) || 0;

    function merge(res, query) {
        const all = mock();
        const unreadOnly = query && (query.filter === 'unread' || query.unread);
        const extra = (query && query.category) ? [] : all.filter((n) => !unreadOnly || !n.read_at);
        const data = extra.concat(res.data || []).sort((a, b) => time(b) - time(a));
        const unread = (res.unread_count || 0) + all.filter((n) => !n.read_at).length;
        const out = Object.assign({}, res, { data: query && query.limit ? data.slice(0, query.limit) : data, unread_count: unread });
        if (res.meta) out.meta = Object.assign({}, res.meta, { unread_count: unread, total: (res.meta.total || 0) + extra.length });
        return out;
    }

    const api = WS.api.notifications;
    const wrap = (fn) => async (query) => {
        if (query && query.page > 1) return fn(query);
        let res;
        try {
            res = await fn(query);
        } catch (err) {
            if (!items.length) throw err;
            res = { unread_count: 0, data: [], meta: { current_page: 1, last_page: 1, total: 0, has_more: false } };
        }
        return merge(res, query);
    };
    const realRead = api.read;
    const realReadAll = api.readAll;

    api.summary = wrap(api.summary);
    api.list = wrap(api.list);
    api.read = (id) => (String(id).startsWith('ap-') ? (markIds([id]), Promise.resolve({})) : realRead(id));
    api.readAll = () => {
        markIds(items.map((n) => n.id));
        return realReadAll().catch(() => ({}));
    };
})();
