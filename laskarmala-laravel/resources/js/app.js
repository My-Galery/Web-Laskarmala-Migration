

import Alpine from 'alpinejs';
import { morseToText, textToMorse } from './morse.js';
import './checklist.js';
import './explore-activity.js';
import './semaphore-study.js';
import './explore-admin.js';
import './public-effects.js';
import './pending-forms.js';

Alpine.data('morseWidget', () => ({
    open: false,
    closing: false,
    notification: false,
    notificationLeaving: false,
    mode: 'text',
    text: '',
    morse: '',
    copied: false,
    playbackError: false,
    playing: false,
    lamp: false,
    cursor: 0,
    speed: 10,
    audioContext: null,
    frame: 0,
    notificationTimer: null,
    notificationCloseTimer: null,
    get expanded() { return this.open && !this.closing; },
    init() {
        let seen = false;
        const force = /[?&]notif(=|&|$)/.test(window.location.search);
        try {
            seen = Boolean(window.sessionStorage.getItem('morse-notif'));
            if (!seen || force) window.sessionStorage.setItem('morse-notif', '1');
        } catch {}
        if (seen && !force) return;
        this.notificationTimer = window.setTimeout(() => {
            if (this.open) return;
            this.notification = true;
            this.notificationCloseTimer = window.setTimeout(() => this.dismissNotification(), 9000);
        }, 1300);
    },
    destroy() {
        window.clearTimeout(this.notificationTimer);
        window.clearTimeout(this.notificationCloseTimer);
        this.stop();
    },
    get conversion() {
        return this.mode === 'text' ? textToMorse(this.text) : morseToText(this.morse);
    },
    get result() { return this.conversion.output; },
    get notices() { return this.mode === 'text' ? this.conversion.unsupported : this.conversion.invalid; },
    get input() { return this.mode === 'text' ? this.text : this.morse; },
    set input(value) {
        this.stop();
        if (this.mode === 'text') this.text = value;
        else this.morse = value;
        this.copied = false;
        this.playbackError = false;
    },
    changeMode(mode) {
        this.stop();
        this.mode = mode;
        this.copied = false;
        this.playbackError = false;
    },
    setExample(value) {
        this.stop();
        this.mode = 'text';
        this.text = value;
        this.open = true;
        this.closing = false;
        this.copied = false;
        this.playbackError = false;
        this.$nextTick(() => document.getElementById('mw-teks')?.focus());
    },
    appendMorse(value) { this.morse += value; },
    clear() {
        this.input = '';
    },
    openPanel() {
        this.dismissNotification(true);
        this.closing = false;
        this.open = true;
        this.$nextTick(() => document.getElementById(this.mode === 'text' ? 'mw-teks' : 'mw-morse')?.focus({ preventScroll: true }));
    },
    closePanel() {
        this.stop();
        this.closing = true;
        this.dismissNotification(true);
        window.setTimeout(() => { this.open = false; this.closing = false; }, 550);
    },
    dismissNotification(immediate = false) {
        window.clearTimeout(this.notificationTimer);
        window.clearTimeout(this.notificationCloseTimer);
        if (immediate) {
            this.notification = false;
            this.notificationLeaving = false;
            return;
        }
        if (!this.notification) return;
        this.notificationLeaving = true;
        window.setTimeout(() => { this.notification = false; this.notificationLeaving = false; }, 450);
    },
    async play() {
        this.stop();
        if (this.mode !== 'text' || !this.result) return;
        this.playbackError = false;
        const unit = 1.2 / this.speed;
        const segments = [];
        let elapsed = 0;
        let position = 0;
        const words = this.result.split(' / ');
        words.forEach((word, wordIndex) => {
            if (wordIndex > 0) { elapsed += 7 * unit; position += 3; }
            word.split(' ').forEach((letter, letterIndex) => {
                if (letterIndex > 0) { elapsed += 3 * unit; position += 1; }
                [...letter].forEach((symbol, symbolIndex) => {
                    if (symbolIndex > 0) { elapsed += unit; position += 1; }
                    const duration = (symbol === '.' ? 1 : 3) * unit;
                    position += 1;
                    segments.push({ start: elapsed, end: elapsed + duration, position });
                    elapsed += duration;
                });
            });
        });
        if (!segments.length) return;

        try {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) throw new Error('AudioContext tidak tersedia.');
            const context = new Audio();
            this.audioContext = context;
            await context.resume();
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.value = 620;
            gain.gain.value = 0;
            oscillator.connect(gain).connect(context.destination);
            const start = context.currentTime + 0.08;
            segments.forEach((segment) => {
                gain.gain.setTargetAtTime(0.3, start + segment.start, 0.004);
                gain.gain.setTargetAtTime(0, start + segment.end, 0.004);
            });
            oscillator.start(start);
            oscillator.stop(start + elapsed + 0.3);
            this.playing = true;
            const tick = () => {
                if (!this.audioContext) return;
                const time = context.currentTime - start;
                this.lamp = segments.some((segment) => time >= segment.start && time < segment.end);
                this.cursor = segments.reduce((position, segment) => time >= segment.start ? segment.position : position, 0);
                if (time > elapsed + 0.15) { this.stop(); return; }
                this.frame = window.requestAnimationFrame(tick);
            };
            this.frame = window.requestAnimationFrame(tick);
        } catch {
            this.stop();
            this.playbackError = true;
        }
    },
    stop() {
        window.cancelAnimationFrame(this.frame);
        this.audioContext?.close().catch(() => {});
        this.audioContext = null;
        this.playing = false;
        this.lamp = false;
        this.cursor = 0;
    },
    async copy() {
        if (!this.result) return;
        try {
            await navigator.clipboard.writeText(this.result);
            this.copied = true;
            this.playbackError = false;
            window.setTimeout(() => { this.copied = false; }, 1600);
        } catch {
            window.prompt('Salin hasil:', this.result);
        }
    },
}));

Alpine.data('beritaList', (items) => ({
    category: 'Semua',
    items,
    get list() {
        return this.category === 'Semua' ? this.items : this.items.filter((item) => item.category === this.category);
    },
    get lead() { return this.list[0] ?? null; },
    get side() { return this.list.slice(1, 4); },
    get more() { return this.list.slice(4); },
    formatDate(value) {
        if (!value) return '';
        return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' })
            .format(new Date(`${value}T12:00:00+07:00`));
    },
    monthShort(value) {
        if (!value) return '';
        return ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][Number(value.slice(5, 7)) - 1] ?? '';
    },
}));

Alpine.data('hacksList', (items) => ({
    items,
    query: '',
    category: 'semua',
    copied: null,
    get results() {
        const query = this.query.trim().toLocaleLowerCase('id');
        return this.items.filter((item) => {
            if (this.category !== 'semua' && item.category !== this.category) return false;
            if (!query) return true;
            return [item.title, item.summary, ...(item.keywords ?? []), ...(item.steps ?? [])]
                .join(' ').toLocaleLowerCase('id').includes(query);
        });
    },
    matches(slug) { return this.results.some((item) => item.slug === slug); },
    async copy(item) {
        try {
            await navigator.clipboard.writeText(item.quick);
            this.copied = item.slug;
            window.setTimeout(() => { this.copied = null; }, 1800);
        } catch {
            window.prompt('Salin teks ini:', item.quick);
        }
    },
}));

Alpine.data('dewanChart', (nodes, lines, levelLabels) => ({
    nodes,
    lines,
    levelLabels,
    selected: null,
    fitObserver: null,
    init() {
        this.$nextTick(() => {
            const fitLabels = () => {
                this.$refs.scroller?.querySelectorAll('.dw-kanvas .dw-muka').forEach((face) => {
                    face.style.setProperty('--ajar', '1');
                    const styles = getComputedStyle(face);
                    const available = face.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
                    const longest = Math.max(...Array.from(face.children).map((line) => line.offsetWidth));
                    if (longest > available && available > 0) {
                        face.style.setProperty('--ajar', String(Math.max(0.55, available / longest * 0.98)));
                    }
                });
            };
            fitLabels();
            document.fonts?.ready.then(fitLabels);
            this.fitObserver = new ResizeObserver(fitLabels);
            if (this.$refs.scroller) this.fitObserver.observe(this.$refs.scroller);

            const scroller = this.$refs.scroller;
            if (scroller && scroller.scrollWidth > scroller.clientWidth) {
                scroller.scrollLeft = (scroller.scrollWidth - scroller.clientWidth) / 2;
            }
        });
    },
    destroy() { this.fitObserver?.disconnect(); },
    get node() { return this.nodes.find((node) => node.id === this.selected) ?? null; },
    get activeLineIds() {
        if (!this.selected) return [];
        return this.lines.filter((line) => line.from.includes(this.selected) || line.to.includes(this.selected)).map((line) => line.id);
    },
    get relationGroups() {
        const groups = {
            menerima: new Set(), memberi: new Set(), membawahi: new Set(), dibawahi: new Set(),
            koordinasi: new Set(), bagian: new Set(), hubung: new Set(),
        };
        if (!this.selected) return [];
        this.lines.forEach((line) => {
            const from = line.from.includes(this.selected);
            const to = line.to.includes(this.selected);
            if (!from && !to) return;
            if (line.type === 'perintah') {
                if (from) line.to.forEach((id) => groups.memberi.add(id));
                if (to) line.from.forEach((id) => groups.menerima.add(id));
            } else if (line.type === 'batas') {
                if (from) line.to.forEach((id) => groups.membawahi.add(id));
                if (to) line.from.forEach((id) => groups.dibawahi.add(id));
            } else {
                const key = line.type === 'koordinasi' ? 'koordinasi' : line.type === 'bagian' ? 'bagian' : 'hubung';
                if (from) line.to.forEach((id) => groups[key].add(id));
                if (to) line.from.forEach((id) => groups[key].add(id));
            }
        });
        const labels = [
            ['Menerima perintah dari', 'menerima'], ['Memberi perintah kepada', 'memberi'],
            ['Membawahi', 'membawahi'], ['Berada di bawah', 'dibawahi'],
            ['Berkoordinasi dengan', 'koordinasi'], ['Anggota bagian dengan', 'bagian'],
            ['Terhubung langsung dengan', 'hubung'],
        ];
        return labels.map(([label, key]) => ({ label, items: [...groups[key]].filter((id) => id !== this.selected) }));
    },
    isActive(id) { return this.activeLineIds.includes(id); },
    isRelated(id) {
        return !this.selected || id === this.selected || this.lines.some((line) => this.isActive(line.id) && (line.from.includes(id) || line.to.includes(id)));
    },
    selectNode(id) {
        if (!window.matchMedia('(hover: none)').matches) return;
        this.selected = this.selected === id ? null : id;
        if (this.selected) this.$nextTick(() => {
            this.$refs.scroller?.querySelector(`.dw-kartu[data-id="${this.selected}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        });
    },
    compact(ids) {
        const result = [];
        const seen = new Set();
        ids.forEach((id) => {
            const node = this.nodes.find((item) => item.id === id);
            if (!node || seen.has(id)) return;
            if (node.group) {
                const members = ids.map((itemId) => this.nodes.find((item) => item.id === itemId))
                    .filter((item) => item?.group === node.group).sort((a, b) => a.number - b.number);
                members.forEach((item) => seen.add(item.id));
                const numbers = members.map((item) => item.number).sort((a, b) => a - b);
                result.push({ label: numbers.length > 1 ? `${node.group} ${numbers[0]}–${numbers[numbers.length - 1]}` : node.rows.join(' '), id: members[0].id });
                return;
            }
            seen.add(id);
            result.push({ label: node.rows.join(' '), id });
        });
        return result;
    },
}));

window.Alpine = Alpine;

Alpine.start();
