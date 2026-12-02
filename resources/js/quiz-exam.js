/**
 * Logika halaman pengerjaan tryout section (Alpine component `quizExam`). Lihat ATURAN-KUIS.md.
 *
 * Pengawasan (§5):
 * - Tryout hanya bisa dikerjakan dalam layar penuh; soal tertutup sampai mahasiswa masuk layar penuh.
 * - Keluar layar penuh, pindah tab/aplikasi, tombol kembali, dan memuat ulang halaman = 1 peringatan.
 *   Jumlah peringatan disimpan server; melebihi batas → percobaan dikirim & dinilai otomatis.
 * - Berada di luar halaman lebih dari batas detik → percobaan dikirim & dinilai otomatis.
 * - Heartbeat berkala wajib: server menolak jawaban bila tidak menerima heartbeat (ATURAN-KUIS.md §5.2).
 * - Percobaan terikat ke halaman ini lewat token perangkat; tab/perangkat lain ditolak server (§5.1).
 * - Soal baru diterima dari server setelah waktu dimulai, dan dirujuk dengan posisi, bukan ID asli (§3, §5.4).
 *
 * Tahan jaringan buruk (§9):
 * - Jawaban, tanda ragu-ragu, dan sinyal kehadiran masuk satu antrean berurutan yang disimpan di localStorage;
 *   gagal = dicoba ulang otomatis. Setiap item membawa nomor urut agar permintaan lama diabaikan server.
 * - Timer memakai jam server dan mengirim otomatis saat waktu habis.
 */
export default (config) => ({
    deadline: config.deadline,
    hasBegun: config.hasBegun,
    clockOffset: config.serverNow - Date.now(),
    durationSeconds: config.durationSeconds,
    remaining: config.durationSeconds,
    total: config.total,
    current: 0,
    token: config.token,
    questionsHtml: '',
    answers: config.answers,
    flagged: config.flagged,
    showSubmitConfirm: false,
    showNav: false,
    leaving: false,

    // Pengawasan
    fullscreenSupported: !!(document.documentElement.requestFullscreen && document.fullscreenEnabled !== false),
    isFullscreen: !!document.fullscreenElement,
    examStarted: false,
    entering: false,
    violationCount: config.violationCount,
    maxWarnings: config.maxWarnings,
    maxAwaySeconds: config.maxAwaySeconds,
    violationReason: config.reopened ? 'Halaman tryout dimuat ulang atau dibuka kembali.' : '',
    inViolation: false,
    settleUntil: 0,
    blurTimer: null,
    hiddenTimer: null,
    awaySince: null,
    unloading: false,
    forcedSubmit: false,

    // Antrean sinkronisasi
    queue: [],
    flushing: false,
    retryTimer: null,
    retryDelay: 1000,
    lastSeq: 0,
    online: navigator.onLine,
    lastSyncFailed: false,
    sessionExpired: false,
    deviceConflict: false,
    heartbeatTimer: null,

    submitting: false,
    submitError: '',

    get storageKey() {
        return 'quiz-queue-v2-' + config.attemptKey;
    },
    get pendingCount() {
        return this.queue.filter((item) => item.kind === 'answer').length;
    },
    get syncStatus() {
        if (this.sessionExpired || this.deviceConflict) return 'expired';
        if (!this.online) return 'offline';
        if (this.pendingCount > 0) return this.lastSyncFailed ? 'retrying' : 'saving';
        return 'saved';
    },
    get answeredCount() {
        return Object.values(this.answers).filter((value) => value !== null).length;
    },
    get flaggedCount() {
        return Object.values(this.flagged).filter(Boolean).length;
    },
    get progressPercent() {
        return this.total ? Math.round((this.answeredCount / this.total) * 100) : 0;
    },
    get timerTone() {
        if (this.remaining <= 60) return 'danger';
        if (this.remaining <= 300) return 'warning';
        return 'normal';
    },
    get timeElapsedPercent() {
        return Math.min(100, Math.max(0, 100 - (this.remaining / this.durationSeconds) * 100));
    },
    get remainingWarnings() {
        return Math.max(0, this.maxWarnings - this.violationCount);
    },
    /** Soal ditutup sampai mahasiswa berada di layar penuh dan tidak sedang dalam peringatan. */
    get locked() {
        if (this.forcedSubmit) return true;
        if (!this.examStarted || this.inViolation) return true;
        return this.fullscreenSupported && !this.isFullscreen;
    },

    now() {
        return Date.now() + this.clockOffset;
    },

    tick() {
        // Waktu belum berjalan sampai mahasiswa masuk layar penuh untuk pertama kali.
        if (!this.hasBegun || this.deadline === null) {
            this.remaining = this.durationSeconds;
            return;
        }

        this.remaining = Math.max(0, Math.floor((this.deadline - this.now()) / 1000));

        if (this.remaining <= 0 && !this.submitting) {
            this.submitExam(true);
        }
    },

    formatTime() {
        const h = Math.floor(this.remaining / 3600);
        const m = Math.floor((this.remaining % 3600) / 60).toString().padStart(2, '0');
        const s = (this.remaining % 60).toString().padStart(2, '0');
        return (h > 0 ? h + ':' : '') + m + ':' + s;
    },

    headers() {
        const headers = {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            Accept: 'application/json',
            'Content-Type': 'application/json',
        };
        if (this.token) headers['X-Quiz-Token'] = this.token;
        return headers;
    },

    // ---------- Antrean ----------

    nextSeq() {
        // Memakai jam server (dikoreksi) karena server menolak nomor urut yang jauh melampaui jamnya.
        this.lastSeq = Math.max(this.lastSeq + 1, Math.floor(this.now()));
        this.store(this.storageKey + '-seq', String(this.lastSeq));
        return this.lastSeq;
    },

    store(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (error) {
            // localStorage penuh/diblokir: antrean tetap berjalan di memori.
        }
    },

    persistQueue() {
        this.store(this.storageKey, JSON.stringify(this.queue));
    },

    restoreQueue() {
        try {
            this.lastSeq = Number(localStorage.getItem(this.storageKey + '-seq')) || 0;
            const saved = JSON.parse(localStorage.getItem(this.storageKey) || '[]');
            this.queue = Array.isArray(saved) ? saved.filter((item) => item && item.kind) : [];
        } catch (error) {
            this.queue = [];
        }

        // Sinyal kehadiran dari halaman sebelumnya sudah tidak relevan setelah halaman dimuat ulang.
        this.queue = this.queue.filter((item) => item.kind === 'answer');

        // Tampilkan perubahan yang belum sempat terkirim sebelum halaman dimuat ulang.
        for (const { payload } of this.queue) {
            if ('option' in payload) this.answers[payload.question] = payload.option;
            if ('is_flagged' in payload) this.flagged[payload.question] = payload.is_flagged;
        }
    },

    enqueue(kind, payload) {
        if (kind === 'answer') {
            const key = 'option' in payload ? 'option' : 'is_flagged';

            // Perubahan lama untuk soal & jenis yang sama yang belum sedang dikirim cukup diganti yang terbaru.
            this.queue = this.queue.filter((item, index) => !(
                (index > 0 || !this.flushing)
                && item.kind === 'answer'
                && item.payload.question === payload.question
                && key in item.payload
            ));
        }

        this.queue.push({ kind, payload: { ...payload, seq: this.nextSeq() } });
        this.persistQueue();
        this.flush();
    },

    scheduleRetry() {
        clearTimeout(this.retryTimer);
        this.retryTimer = setTimeout(() => this.flush(), this.retryDelay);
        this.retryDelay = Math.min(this.retryDelay * 2, 15000);
    },

    async flush() {
        if (this.flushing || this.sessionExpired || this.deviceConflict || this.forcedSubmit) return;
        this.flushing = true;

        try {
            while (this.queue.length > 0) {
                const item = this.queue[0];
                const url = item.kind === 'presence' ? config.routes.presence : config.routes.answer;
                let response;

                try {
                    response = await fetch(url, {
                        method: 'POST',
                        headers: this.headers(),
                        body: JSON.stringify(item.payload),
                    });
                } catch (error) {
                    this.lastSyncFailed = true;
                    this.scheduleRetry();
                    return;
                }

                if (response.status === 419 || response.status === 401) {
                    this.sessionExpired = true;
                    return;
                }

                if (response.status >= 500 || response.status === 429) {
                    this.lastSyncFailed = true;
                    this.scheduleRetry();
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 409 && data.device_conflict) {
                    this.deviceConflict = true;
                    return;
                }

                // Server belum menerima heartbeat (mis. baru kembali online): kirim dulu, lalu ulangi item ini.
                if (response.status === 409 && data.heartbeat_required) {
                    if (!(await this.sendHeartbeat())) {
                        this.lastSyncFailed = true;
                        this.scheduleRetry();
                        return;
                    }
                    continue;
                }

                // Berhasil, atau ditolak permanen: keluarkan dari antrean.
                this.queue.shift();
                this.persistQueue();
                this.lastSyncFailed = false;
                this.retryDelay = 1000;

                if (data.finished) {
                    this.finishFromServer(data.redirect);
                    return;
                }
            }
        } finally {
            this.flushing = false;
        }
    },

    waitForQueue(timeoutMs) {
        const startedAt = Date.now();

        return new Promise((resolve) => {
            const check = () => {
                if (this.queue.length === 0) return resolve(true);
                if (Date.now() - startedAt >= timeoutMs) return resolve(false);
                this.flush();
                setTimeout(check, 300);
            };
            check();
        });
    },

    clearStorage() {
        try {
            localStorage.removeItem(this.storageKey);
            localStorage.removeItem(this.storageKey + '-seq');
        } catch (error) {
            // Abaikan: tidak ada yang perlu dibersihkan.
        }
    },

    // ---------- Jawaban & navigasi ----------

    saveAnswer(index, optionIndex) {
        if (this.locked) return;
        this.answers[index] = optionIndex;
        this.enqueue('answer', { question: index, option: optionIndex });
    },

    toggleFlag(index) {
        if (this.locked) return;
        this.flagged[index] = !this.flagged[index];
        this.enqueue('answer', { question: index, is_flagged: this.flagged[index] });
    },

    goTo(index) {
        if (index >= 0 && index < this.total) {
            this.current = index;
            this.showNav = false;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    },

    handleKey(event) {
        const isReloadShortcut = event.key === 'F5'
            || ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'r');
        if (isReloadShortcut) {
            event.preventDefault();
            return;
        }

        if (this.locked || this.showSubmitConfirm || this.submitting) return;
        if (event.metaKey || event.ctrlKey || event.altKey) return;

        const key = event.key.toLowerCase();
        const options = this.$refs['options' + this.current]?.querySelectorAll('input[type=radio]') ?? [];

        if (key === 'arrowright') { this.goTo(this.current + 1); return; }
        if (key === 'arrowleft') { this.goTo(this.current - 1); return; }
        if (key === 'f') { this.toggleFlag(this.current); return; }

        const index = 'abcde'.indexOf(key);
        if (index !== -1 && options[index]) {
            options[index].click();
        }
    },

    // ---------- Layar penuh & pelanggaran ----------

    /** Masuk layar penuh. Harus dipanggil langsung dari klik (aturan browser). */
    async enterFullscreen() {
        if (this.entering) return;
        this.entering = true;

        try {
            // Layar penuh harus diminta langsung dari klik, sebelum menunggu respons server.
            if (this.fullscreenSupported && !document.fullscreenElement) {
                await document.documentElement.requestFullscreen({ navigationUI: 'hide' });
            }

            if (!this.hasBegun) {
                await this.beginTimer();
            }

            this.examStarted = true;
            this.inViolation = false;
            this.violationReason = '';
            // Animasi masuk layar penuh (terutama di macOS) dapat memicu blur/fokus sesaat; abaikan sebentar.
            this.settleUntil = Date.now() + 2000;
        } catch (error) {
            this.violationReason = error?.message === 'begin'
                ? 'Gagal memulai tryout. Periksa koneksi internet lalu coba lagi.'
                : 'Browser menolak mode layar penuh. Coba lagi, atau gunakan browser lain (Chrome, Edge, Firefox).';
            if (!this.hasBegun && document.fullscreenElement) document.exitFullscreen().catch(() => {});
        } finally {
            this.entering = false;
        }
    },

    /**
     * Minta server mulai menghitung waktu. Server mengirim soal, token perangkat, dan jam server; soal tidak
     * pernah ada di halaman sebelum langkah ini.
     */
    async beginTimer() {
        const requestedAt = Date.now();
        let response;

        try {
            response = await fetch(config.routes.begin, { method: 'POST', headers: this.headers() });
        } catch (error) {
            throw new Error('begin');
        }

        const data = await response.json().catch(() => ({}));

        if (data.finished) {
            this.finishFromServer(data.redirect);
            throw new Error('begin');
        }

        // Percobaan dibatalkan (tidak pernah dimulai terlalu lama) atau waktu sudah berjalan di tab lain.
        if (response.status === 410 || data.reload) {
            this.leaving = true;
            if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
            window.location.href = data.redirect || window.location.href;
            throw new Error('begin');
        }

        if (!response.ok || !data.deadline || !data.token) throw new Error('begin');

        this.clockOffset = data.server_now - (requestedAt + (Date.now() - requestedAt) / 2);
        this.deadline = data.deadline;
        this.token = data.token;
        this.answers = data.answers;
        this.flagged = data.flagged;
        this.questionsHtml = data.html;
        this.hasBegun = true;
        this.tick();
        this.sendHeartbeat();
    },

    /**
     * Heartbeat langsung (tidak lewat antrean): memberi tahu server bahwa halaman ini masih terbuka dan terikat.
     * Sekaligus menjaga sesi login tetap aktif.
     *
     * @returns {Promise<boolean>} true bila server menerimanya
     */
    async sendHeartbeat() {
        if (this.leaving || this.deviceConflict) return false;

        try {
            const response = await fetch(config.routes.presence, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ state: 'ping' }),
            });

            if (response.status === 419 || response.status === 401) {
                this.sessionExpired = true;
                return false;
            }

            const data = await response.json().catch(() => ({}));

            if (response.status === 409 && data.device_conflict) {
                this.deviceConflict = true;
                return false;
            }

            if (data.finished) this.finishFromServer(data.redirect);

            return response.ok;
        } catch (error) {
            return false;
        }
    },

    /**
     * Satu kejadian = satu peringatan. Kejadian lain selama peringatan masih tampil (mis. pindah tab yang sekaligus
     * mengeluarkan dari layar penuh) tidak dihitung lagi.
     */
    async registerViolation(reason, { certain = false } = {}) {
        // Berlaku sejak waktu berjalan, termasuk di layar peringatan setelah halaman dimuat ulang.
        if (!this.hasBegun || this.inViolation || this.submitting || this.forcedSubmit || this.leaving) return;
        if (!certain && this.isSettling()) return;

        this.inViolation = true;
        this.violationReason = reason;

        // Pelanggaran yang akan memicu pengiriman: kirim dulu jawaban yang masih di antrean.
        if (this.violationCount >= this.maxWarnings) {
            await this.waitForQueue(5000);
        }

        this.violationCount++;

        try {
            const response = await fetch(config.routes.violation, { method: 'POST', headers: this.headers() });
            const data = await response.json();

            if (response.status === 409 && data.device_conflict) {
                this.deviceConflict = true;
                return;
            }

            this.violationCount = data.violations;

            if (data.finished) this.finishFromServer(data.redirect);
        } catch (error) {
            // Tetap pakai hitungan lokal bila koneksi gagal; server tetap menegakkan batas 60 detik.
        }
    },

    /** Sedang/baru saja masuk layar penuh: kejadian fokus sesaat bukan pelanggaran. */
    isSettling() {
        return this.entering || Date.now() < this.settleUntil;
    },

    markAway({ certain = false } = {}) {
        // Sejak waktu berjalan, termasuk saat layar gerbang tampil setelah halaman dimuat ulang (waktu tetap berjalan).
        if (!this.hasBegun || this.unloading || this.awaySince !== null || this.forcedSubmit) return;
        if (!certain && this.isSettling()) return;
        this.awaySince = Date.now();
        this.enqueue('presence', { state: 'away' });
    },

    markBack() {
        if (this.awaySince === null || this.forcedSubmit) return;
        this.awaySince = null;
        this.enqueue('presence', { state: 'back' });
    },

    /** Server sudah menutup percobaan (pelanggaran atau waktu habis): pindah ke halaman hasil. */
    finishFromServer(redirect) {
        if (this.leaving) return;
        this.forcedSubmit = true;
        this.leaving = true;
        clearInterval(this.heartbeatTimer);
        this.clearStorage();
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
        setTimeout(() => { window.location.href = redirect || config.routes.result; }, 2500);
    },

    // ---------- Kirim ----------

    async submitExam(auto = false) {
        if (this.submitting || this.forcedSubmit || this.deviceConflict) return;
        this.submitting = true;
        this.submitError = '';
        this.showSubmitConfirm = false;

        // Waktu habis: server masih menerima jawaban selama masa toleransi, jadi tunggu antrean sampai batas itu.
        const timeout = auto
            ? Math.max(0, this.deadline + config.graceSeconds * 1000 - this.now() - 2000)
            : 15000;
        const flushed = await this.waitForQueue(timeout);

        if (!flushed && !auto) {
            this.submitting = false;
            this.submitError = 'Masih ada ' + this.pendingCount + ' jawaban yang belum terkirim karena koneksi bermasalah. '
                + 'Periksa koneksi internet, lalu tekan Kirim lagi.';
            this.showSubmitConfirm = true;
            return;
        }

        this.leaving = true;
        this.clearStorage();
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
        this.$refs.submitForm.submit();
    },

    init() {
        this.restoreQueue();
        this.tick();
        setInterval(() => this.tick(), 1000);

        if (config.reopened) this.inViolation = true;

        window.addEventListener('online', async () => {
            this.online = true;
            this.retryDelay = 1000;
            if (this.hasBegun) await this.sendHeartbeat();
            this.flush();
        });
        window.addEventListener('offline', () => { this.online = false; });

        // Halaman yang dibuka ulang sudah terikat ke server; laporkan kehadiran dulu, baru kirim antrean.
        if (this.hasBegun) {
            this.sendHeartbeat().then(() => { if (this.queue.length > 0) this.flush(); });
        }

        // Heartbeat berkala: wajib selama waktu berjalan, dan menjaga sesi login sebelum waktu dimulai.
        this.heartbeatTimer = setInterval(() => this.sendHeartbeat(), config.heartbeatSeconds * 1000);

        document.addEventListener('fullscreenchange', () => {
            this.isFullscreen = !!document.fullscreenElement;
            if (!this.isFullscreen) this.registerViolation('Anda keluar dari mode layar penuh.');
        });

        // Halaman tersembunyi atau kehilangan fokus hanya dihitung bila masih berlangsung setelah animasi masuk
        // layar penuh selesai. Kedipan sesaat saat masuk layar penuh (umum di macOS) tidak dianggap pelanggaran,
        // sehingga mahasiswa tidak terlempar bolak-balik ke layar peringatan.
        const afterSettling = (minimumMs) => Math.max(minimumMs, this.settleUntil - Date.now() + 200);

        document.addEventListener('visibilitychange', () => {
            if (this.unloading) return;

            if (!document.hidden) {
                clearTimeout(this.hiddenTimer);
                this.markBack();
                return;
            }

            clearTimeout(this.hiddenTimer);
            this.hiddenTimer = setTimeout(() => {
                if (!document.hidden || this.unloading) return;
                this.markAway({ certain: true });
                this.registerViolation('Anda berpindah tab atau aplikasi.', { certain: true });
            }, afterSettling(0));
        });

        window.addEventListener('blur', () => {
            if (this.unloading) return;
            clearTimeout(this.blurTimer);
            this.blurTimer = setTimeout(() => {
                if (document.hasFocus() || document.hidden || this.unloading) return;
                this.markAway({ certain: true });
                this.registerViolation('Jendela tryout kehilangan fokus (berpindah aplikasi atau jendela).', { certain: true });
            }, afterSettling(1000));
        });
        window.addEventListener('focus', () => {
            clearTimeout(this.blurTimer);
            this.markBack();
        });

        window.addEventListener('pagehide', () => { this.unloading = true; });

        window.addEventListener('beforeunload', (event) => {
            if (this.leaving) return;
            event.preventDefault();
            event.returnValue = '';
        });

        // Tombol kembali browser dihitung sebagai pelanggaran dan tidak meninggalkan halaman.
        history.pushState(null, '', location.href);
        window.addEventListener('popstate', () => {
            if (this.leaving) return;
            history.pushState(null, '', location.href);
            this.registerViolation('Anda menekan tombol kembali di browser.');
        });
    },
});
