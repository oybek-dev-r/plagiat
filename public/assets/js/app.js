/* global Swal, $ */
const App = (function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // jQuery AJAX: attach CSRF header globally
    if (window.jQuery) {
        $.ajaxSetup({ headers: { 'X-CSRF-Token': csrf } });
    }

    function toast(icon, title) {
        Swal.fire({
            icon, title, toast: true, position: 'top-end',
            timer: 3200, showConfirmButton: false, timerProgressBar: true
        });
    }

    /** Generic fetch wrapper returning JSON. */
    async function request(url, { method = 'GET', body = null, isForm = false } = {}) {
        const opts = { method, headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' } };
        if (body) {
            if (isForm) { opts.body = body; }
            else { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
        }
        const res = await fetch(url, opts);
        let data = {};
        try { data = await res.json(); } catch (e) { /* non-json */ }
        return { ok: res.ok, status: res.status, data };
    }

    /** Submit a form via AJAX (multipart aware). On success: toast, close modal, reload table. */
    function ajaxForm(formEl, { onSuccess = null } = {}) {
        formEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = formEl.querySelector('[type=submit]');
            const original = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saqlanmoqda...'; }

            const url = formEl.getAttribute('action');
            // Always transport as POST so PHP parses multipart bodies; the
            // _method field in the FormData spoofs PUT/PATCH/DELETE server-side.
            const fd = new FormData(formEl);
            const { ok, data } = await request(url, { method: 'POST', body: fd, isForm: true });

            if (btn) { btn.disabled = false; btn.innerHTML = original; }

            if (ok && data.success) {
                toast('success', data.message || 'Saqlandi');
                if (onSuccess) onSuccess(data);
            } else {
                toast('error', data.message || 'Xatolik yuz berdi');
            }
        });
    }

    /** Confirm + delete via SweetAlert. */
    function confirmDelete(url, { onSuccess = null, text = "Bu amalni qaytarib bo'lmaydi!" } = {}) {
        Swal.fire({
            title: 'Ishonchingiz komilmi?', text, icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#dc3545',
            confirmButtonText: "Ha, o'chirish", cancelButtonText: 'Bekor qilish'
        }).then(async (r) => {
            if (!r.isConfirmed) return;
            const { ok, data } = await request(url, { method: 'DELETE' });
            if (ok && data.success) { toast('success', data.message || "O'chirildi"); if (onSuccess) onSuccess(data); }
            else { toast('error', data.message || "O'chirib bo'lmadi"); }
        });
    }

    /** Initialise a Bootstrap-styled DataTable. */
    function dataTable(selector, options = {}) {
        return $(selector).DataTable(Object.assign({
            language: {
                search: 'Qidirish:', lengthMenu: '_MENU_ ta',
                info: '_TOTAL_ tadan _START_–_END_', infoEmpty: "Ma'lumot yo'q",
                infoFiltered: '(_MAX_ tadan filtrlangan)', zeroRecords: 'Hech narsa topilmadi',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' }
            },
            pageLength: 10, order: [], responsive: true
        }, options));
    }

    // ---- Notifications polling ----
    function initNotifications() {
        const listEl = document.querySelector('.notif-list');
        const countEl = document.querySelector('.notif-count');
        if (!listEl) return;

        async function load() {
            const { data } = await request('/notifications/list');
            if (!data.success) return;
            if (data.unread > 0) { countEl.textContent = data.unread; countEl.classList.remove('d-none'); }
            else { countEl.classList.add('d-none'); }

            if (!data.items.length) {
                listEl.innerHTML = '<div class="text-center text-muted py-4 small">Bildirishnoma yo\'q</div>';
                return;
            }
            listEl.innerHTML = data.items.map(n => `
                <a href="${n.link || '#'}" class="notif-item ${n.is_read == 0 ? 'unread' : ''}">
                    <div class="notif-title">${escapeHtml(n.title)}</div>
                    <div class="notif-msg">${escapeHtml(n.message || '')}</div>
                    <div class="notif-time">${n.created_at}</div>
                </a>`).join('');
        }
        load();
        setInterval(load, 30000);

        document.querySelector('.notif-readall')?.addEventListener('click', async (e) => {
            e.preventDefault();
            await request('/notifications/read-all', { method: 'POST' });
            load();
        });
    }

    function escapeHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    // ---- Sidebar toggle (mobile) ----
    function initSidebar() {
        const sb = document.getElementById('appSidebar');
        const bd = document.getElementById('sidebarBackdrop');
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            sb.classList.toggle('show'); bd.classList.toggle('show');
        });
        bd?.addEventListener('click', () => { sb.classList.remove('show'); bd.classList.remove('show'); });
    }

    document.addEventListener('DOMContentLoaded', () => { initNotifications(); initSidebar(); });

    /**
     * Generic CRUD page wiring (DataTable + modal form + add/edit/delete).
     * config: {
     *   resource: '/admin/teachers',  // base URL
     *   table: '#dt', form: '#crudForm', modal: '#crudModal',
     *   columns: [...DataTables columns],
     *   onEditFill: (data, form) => {}  // optional custom fill
     * }
     */
    function crud(config) {
        const base = config.resource;
        const formEl = document.querySelector(config.form);
        const modalEl = document.querySelector(config.modal);
        const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
        let dt;

        function reload() { dt.ajax.reload(null, false); }

        // Build DataTable (server provides {data: [...]})
        dt = $(config.table).DataTable(Object.assign({
            ajax: { url: base + '/list', dataSrc: 'data' },
            language: {
                search: 'Qidirish:', lengthMenu: '_MENU_ ta',
                info: '_TOTAL_ tadan _START_–_END_', infoEmpty: "Ma'lumot yo'q",
                zeroRecords: 'Topilmadi', paginate: { next: '›', previous: '‹' }
            },
            columns: config.columns, order: [], responsive: true, pageLength: 10
        }, config.dtOptions || {}));

        // Add
        document.querySelector('#btnAdd')?.addEventListener('click', () => {
            formEl.reset();
            formEl.setAttribute('action', base);
            formEl.querySelector('[name=_method]') && (formEl.querySelector('[name=_method]').value = 'POST');
            modalEl.querySelector('.modal-title').textContent = config.addTitle || "Qo'shish";
            const pw = formEl.querySelector('[name=password]');
            if (pw) { pw.required = true; }
            modal.show();
        });

        // Edit / Delete (delegated)
        $(config.table + ' tbody').on('click', '.btn-edit', async function () {
            const id = this.dataset.id;
            const { data } = await App.request(base + '/' + id + '/edit');
            if (!data.success) { toast('error', data.message || 'Xatolik'); return; }
            formEl.reset();
            formEl.setAttribute('action', base + '/' + id);
            formEl.querySelector('[name=_method]') && (formEl.querySelector('[name=_method]').value = 'PUT');
            const pw = formEl.querySelector('[name=password]');
            if (pw) { pw.required = false; }
            if (config.onEditFill) { config.onEditFill(data.data, formEl); }
            else { fillForm(formEl, data.data); }
            modalEl.querySelector('.modal-title').textContent = config.editTitle || 'Tahrirlash';
            modal.show();
        });

        $(config.table + ' tbody').on('click', '.btn-delete', function () {
            confirmDelete(base + '/' + this.dataset.id, { onSuccess: reload });
        });

        // Form submit
        ajaxForm(formEl, { onSuccess: () => { modal.hide(); reload(); } });

        return { reload, dt };
    }

    function fillForm(form, data) {
        Object.keys(data).forEach(key => {
            const el = form.querySelector(`[name="${key}"]`);
            if (el) el.value = data[key] ?? '';
        });
    }

    return { toast, request, ajaxForm, confirmDelete, dataTable, escapeHtml, crud, fillForm };
})();
