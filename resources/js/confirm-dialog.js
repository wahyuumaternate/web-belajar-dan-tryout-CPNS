/**
 * Dialog konfirmasi pengganti `confirm()` bawaan browser (Alpine component `confirmDialog`).
 *
 * Cara pakai pada form:
 *   <form ... data-confirm="Hapus materi ini?" data-confirm-title="Hapus materi"
 *         data-confirm-button="Ya, hapus" data-confirm-tone="danger">
 *
 * Pengiriman form ditahan, modal ditampilkan, lalu form dikirim hanya bila pengguna menekan tombol konfirmasi.
 * Teks diambil dari atribut data (bukan disisipkan ke string JavaScript) sehingga aman untuk nama berisi tanda kutip.
 */
export default () => ({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Ya, lanjutkan',
    tone: 'danger',
    pendingForm: null,
    lastFocus: null,

    init() {
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

            event.preventDefault();
            this.ask(form, event.submitter);
        }, true);
    },

    ask(form, submitter) {
        this.pendingForm = form;
        this.pendingSubmitter = submitter ?? null;
        this.title = form.dataset.confirmTitle || 'Konfirmasi';
        this.message = form.dataset.confirm;
        this.confirmLabel = form.dataset.confirmButton || 'Ya, lanjutkan';
        this.tone = form.dataset.confirmTone || 'danger';
        this.lastFocus = document.activeElement;
        this.open = true;
        this.$nextTick(() => this.$refs.cancelButton?.focus());
    },

    cancel() {
        this.open = false;
        this.pendingForm = null;
        this.lastFocus?.focus?.();
    },

    confirm() {
        const form = this.pendingForm;
        this.open = false;
        this.pendingForm = null;
        if (!form) return;

        // submit() tidak memicu event submit lagi, jadi dialog tidak muncul dua kali.
        if (this.pendingSubmitter?.name) {
            const field = document.createElement('input');
            field.type = 'hidden';
            field.name = this.pendingSubmitter.name;
            field.value = this.pendingSubmitter.value;
            form.appendChild(field);
        }
        form.submit();
    },
});
