<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>IDRECT Offline Form - {{ $glName }}</title>
    <style>
        :root {
            --brand: #990000;
            --brand-dark: #6b0000;
            --bg: #f8f9fa;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text: #1f2937;
            --muted: #6b7280;
            --danger: #be123c;
            --success: #047857;
            --warn-bg: #fffbeb;
            --warn-border: #fde68a;
            --warn-text: #92400e;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 12px;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        .container { max-width: 520px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .header-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 999px;
            background: #fee2e2;
            color: var(--brand);
        }
        .badge-ok { background: #d1fae5; color: var(--success); }
        .badge-warn { background: #fef3c7; color: var(--warn-text); }
        h1 { margin: 4px 0 2px; font-size: 18px; font-weight: 800; color: var(--brand); }
        .meta-info { font-size: 11px; color: var(--muted); }
        .alert-warn {
            background: var(--warn-bg);
            border: 1px solid var(--warn-border);
            color: var(--warn-text);
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .alert-ok {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 12px;
            border-radius: 12px;
            font-size: 12px;
        }
        .help-box {
            background: #f9fafb;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 12px;
        }
        .tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }
        .tab-btn {
            min-height: 44px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #f3f4f6;
            color: var(--text);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
        .tab-btn.active { background: var(--brand); color: #fff; border-color: var(--brand); }
        .field { margin-bottom: 12px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px; color: #374151; }
        .req { color: var(--danger); }
        input, select, textarea {
            width: 100%;
            min-height: 44px;
            padding: 8px 10px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            background: #fff;
            color: var(--text);
        }
        textarea { min-height: 68px; resize: vertical; }
        .err { color: var(--danger); font-size: 11px; font-weight: 600; margin-top: 3px; }
        .btn {
            min-height: 44px;
            padding: 10px 14px;
            border-radius: 12px;
            border: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-primary { background: var(--brand); color: #fff; width: 100%; }
        .btn-primary:active { background: var(--brand-dark); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-outline { background: #fff; color: var(--text); border: 1px solid var(--border); }
        .btn-danger { background: #fff; color: var(--danger); border: 1px solid #fecdd3; }
        .btn-sm { min-height: 36px; padding: 6px 10px; font-size: 12px; border-radius: 8px; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .entry-item {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 8px;
            background: #fafafa;
        }
        .entry-head { display: flex; justify-content: space-between; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; }
        .entry-sub { font-size: 11px; color: var(--muted); margin: 4px 0 8px; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body>
<div class="container" x-data="offlineDefectApp()" x-init="initApp()" x-cloak>
    <div class="card">
        <div class="header-top">
            <div>
                <span class="badge">OFFLINE MODE</span>
                <h1>Form Input Defect GL</h1>
                <div class="meta-info">
                    GL: <strong x-text="meta.gl_user_name"></strong> |
                    Master: <span x-text="meta.master_data_version.slice(0, 8)"></span> |
                    Dibuat: {{ $genDate }}
                </div>
            </div>
        </div>
    </div>

    <div class="alert-warn" x-show="storageError">
        Data tidak tersimpan otomatis di perangkat ini, segera tekan Simpan Hasil Isian setelah selesai input.
    </div>

    <div class="help-box">
        <button type="button" class="btn btn-outline btn-sm" style="width:100%;justify-content:space-between;" @click="showHelp = !showHelp">
            <span>Cara pakai</span>
            <span x-text="showHelp ? 'Tutup' : 'Buka'"></span>
        </button>
        <ol x-show="showHelp" style="margin:8px 0 0;padding-left:18px;line-height:1.5;">
            <li>Isi entri defect lalu tekan Tambah ke Daftar Offline.</li>
            <li>Setelah selesai, tekan tombol Simpan Hasil Isian.</li>
            <li>Berkas tersimpan di folder Download pada HP/HT.</li>
            <li>Buka aplikasi IDRECT lalu menu Upload Form Offline dan pilih berkas itu.</li>
        </ol>
    </div>

    <div class="alert-ok" x-show="exportNotice">
        <div style="font-weight:800;margin-bottom:4px;">Hasil Isian Berhasil Disimpan</div>
        <div>Berkas: <strong x-text="exportNotice ? exportNotice.fileName : ''"></strong></div>
        <div>Jumlah entri: <strong x-text="exportNotice ? exportNotice.count : 0"></strong></div>
        <div style="margin-top:4px;">Tersimpan di folder Download pada HP/HT.</div>
        <div>Buka aplikasi IDRECT lalu menu Upload Form Offline, kemudian pilih berkas ini dari folder Download.</div>
        <div style="margin-top:8px;">
            <button type="button" class="btn btn-success btn-sm" @click="exportNotice = null">Mengerti</button>
        </div>
    </div>

    <div class="card">
        <div class="tabs">
            <button type="button" class="tab-btn" :class="form.type === 'Final Assy' ? 'active' : ''" @click="switchType('Final Assy')">Final Assy</button>
            <button type="button" class="tab-btn" :class="form.type === 'Pre Assy' ? 'active' : ''" @click="switchType('Pre Assy')">Pre Assy</button>
        </div>

        <form @submit.prevent="saveEntry()">
            <div class="row-2">
                <div class="field">
                    <label>Tanggal <span class="req">*</span></label>
                    <input type="date" x-model="form.tanggal">
                    <div class="err" x-show="errors.tanggal" x-text="errors.tanggal"></div>
                </div>
                <div class="field">
                    <label>Jam <span class="req">*</span></label>
                    <input type="time" x-model="form.jam">
                    <div class="err" x-show="errors.jam" x-text="errors.jam"></div>
                </div>
            </div>

            <div class="field">
                <label>Shift <span class="req">*</span></label>
                <select x-model="form.shift">
                    <template x-for="s in (meta.valid_shifts || ['1A','1B','2A','2B'])" :key="s">
                        <option :value="s" x-text="s"></option>
                    </template>
                </select>
            </div>

            <!-- Final Assy Fields -->
            <template x-if="form.type === 'Final Assy'">
                <div>
                    <div class="row-2">
                        <div class="field">
                            <label>Jenis Mobil <span class="req">*</span></label>
                            <select x-model="form.jenis_mobil" @change="form.conveyor = ''; form.final_inspect_type_id = ''">
                                <option value="">-- Pilih --</option>
                                <template x-for="ct in Object.keys(snapshot.conveyorMap)" :key="ct">
                                    <option :value="ct" x-text="ct"></option>
                                </template>
                            </select>
                            <div class="err" x-show="errors.jenis_mobil" x-text="errors.jenis_mobil"></div>
                        </div>
                        <div class="field">
                            <label>Conveyor <span class="req">*</span></label>
                            <select x-model="form.conveyor">
                                <option value="">-- Pilih --</option>
                                <template x-for="cv in (snapshot.conveyorMap[form.jenis_mobil] || [])" :key="cv">
                                    <option :value="cv" x-text="cv"></option>
                                </template>
                            </select>
                            <div class="err" x-show="errors.conveyor" x-text="errors.conveyor"></div>
                        </div>
                    </div>

                    <div class="field" x-show="isFinalInspectApplicable()">
                        <label>Tipe Inspect Final Assy <span class="req">*</span></label>
                        <select x-model="form.final_inspect_type_id">
                            <option value="">-- Pilih --</option>
                            <template x-for="opt in snapshot.finalAssyInspectTypesList" :key="opt.id">
                                <option :value="String(opt.id)" x-text="opt.name"></option>
                            </template>
                        </select>
                        <div class="err" x-show="errors.final_inspect_type_id" x-text="errors.final_inspect_type_id"></div>
                    </div>
                </div>
            </template>

            <!-- Pre Assy Fields -->
            <template x-if="form.type === 'Pre Assy'">
                <div>
                    <div class="field">
                        <label>Carline <span class="req">*</span></label>
                        <select x-model="form.carline_id" @change="form.no_mesin = ''">
                            <option value="">-- Pilih --</option>
                            <template x-for="c in snapshot.preAssyCarlines" :key="c.id">
                                <option :value="String(c.id)" x-text="c.name"></option>
                            </template>
                        </select>
                        <div class="err" x-show="errors.carline_id" x-text="errors.carline_id"></div>
                    </div>
                </div>
            </template>

            <div class="row-2">
                <div class="field">
                    <label>Jenis Defect <span class="req">*</span></label>
                    <select x-model="form.jenis_defect" @change="onDefectChange()">
                        <option value="">-- Pilih --</option>
                        <template x-for="jd in Object.keys(currentDefectMap())" :key="jd">
                            <option :value="jd" x-text="jd"></option>
                        </template>
                    </select>
                    <div class="err" x-show="errors.jenis_defect" x-text="errors.jenis_defect"></div>
                </div>
                <div class="field" x-show="!isZeroDefect()">
                    <label>Sub Defect</label>
                    <select x-model="form.sub_defect">
                        <option value="">-- Pilih --</option>
                        <template x-for="sd in (currentDefectMap()[form.jenis_defect] || [])" :key="sd">
                            <option :value="sd" x-text="sd"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="row-2">
                <div class="field" x-show="!(form.type === 'Final Assy' && isZeroDefect())">
                    <label>Area Ditemukan <span class="req">*</span></label>
                    <select x-model="form.area_ditemukan">
                        <option value="">-- Pilih --</option>
                        <template x-for="ar in currentAreas()" :key="ar">
                            <option :value="ar" x-text="ar"></option>
                        </template>
                    </select>
                    <div class="err" x-show="errors.area_ditemukan" x-text="errors.area_ditemukan"></div>
                </div>
                <div class="field">
                    <label>Jumlah <span class="req">*</span></label>
                    <input type="number" min="0" x-model.number="form.jumlah" :readonly="isZeroDefect()">
                    <div class="err" x-show="errors.jumlah" x-text="errors.jumlah"></div>
                </div>
            </div>

            <template x-if="form.type === 'Pre Assy' && !isZeroDefect()">
                <div class="row-2">
                    <div class="field" x-show="activeMachines().length > 0">
                        <label>No Mesin <span class="req">*</span></label>
                        <select x-model="form.no_mesin">
                            <option value="">-- Pilih --</option>
                            <template x-for="m in activeMachines()" :key="m.id">
                                <option :value="m.name" x-text="m.name"></option>
                            </template>
                        </select>
                        <div class="err" x-show="errors.no_mesin" x-text="errors.no_mesin"></div>
                    </div>
                    <div class="field">
                        <label>Ditemukan Oleh <span class="req">*</span></label>
                        <select x-model="form.ditemukan_oleh">
                            <option value="">-- Pilih --</option>
                            <option value="Inspektor">Inspektor</option>
                            <option value="Operator">Operator</option>
                        </select>
                        <div class="err" x-show="errors.ditemukan_oleh" x-text="errors.ditemukan_oleh"></div>
                    </div>
                </div>
            </template>

            <div class="row-2" x-show="form.type === 'Final Assy' && !isZeroDefect()">
                <div class="field">
                    <label>End Number (#) <span class="req">*</span></label>
                    <input type="text" x-model="form.end_number" @keydown.enter.prevent="focusNext($event)">
                    <div class="err" x-show="errors.end_number" x-text="errors.end_number"></div>
                </div>
                <div class="field">
                    <label>Nameplate Lama</label>
                    <input type="text" x-model="form.nameplate_lama" @keydown.enter.prevent="focusNext($event)">
                </div>
            </div>

            <div class="row-2" x-show="!(form.type === 'Pre Assy' && isZeroDefect())">
                <div class="field">
                    <label>No Defective Tag</label>
                    <input type="text" x-model="form.no_defective_tag" @keydown.enter.prevent="focusNext($event)">
                </div>
                <div class="field">
                    <label>No Sequence</label>
                    <input type="text" x-model="form.no_sequence" @keydown.enter.prevent="focusNext($event)">
                </div>
            </div>

            <div class="field">
                <label>Keterangan</label>
                <textarea x-model="form.keterangan" placeholder="Opsional..."></textarea>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary" x-text="editingUuid ? 'Simpan Perubahan' : 'Tambah ke Daftar Offline'"></button>
                <button type="button" class="btn btn-outline" style="width:100%" x-show="editingUuid" @click="resetForm()">Batal Edit</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="header-top" style="margin-bottom:10px;">
            <div>
                <strong style="font-size:14px;">Daftar Tersimpan (<span x-text="entries.length"></span>)</strong>
            </div>
            <div class="actions">
                <button type="button" class="btn btn-success btn-sm" :disabled="entries.length === 0" @click="exportJson()">Simpan Hasil Isian</button>
                <button type="button" class="btn btn-danger btn-sm" :disabled="entries.length === 0" @click="clearAll()">Kosongkan</button>
            </div>
        </div>

        <div x-show="entries.length === 0" class="meta-info">Belum ada entri tersimpan.</div>

        <template x-for="item in entries" :key="item.client_uuid">
            <div class="entry-item">
                <div class="entry-head">
                    <span x-text="item.tanggal + ' ' + item.jam + ' • Shift ' + item.shift + ' • ' + item.type"></span>
                    <span class="badge" :class="item._exported ? 'badge-ok' : 'badge-warn'" x-text="item._exported ? 'Sudah Export' : 'Belum Export'"></span>
                </div>
                <div class="entry-sub" x-text="(item.area_ditemukan || item.jenis_mobil || '-') + ' | ' + (item.jenis_defect || '-') + ' (Qty: ' + item.jumlah + ')'"></div>
                <div class="actions">
                    <button type="button" class="btn btn-outline btn-sm" @click="editEntry(item)">Edit</button>
                    <button type="button" class="btn btn-danger btn-sm" @click="deleteEntry(item.client_uuid)">Hapus</button>
                </div>
            </div>
        </template>
    </div>
</div>

<script id="offline-master-data" type="application/json">{!! $embedJson !!}</script>
<script>
    function generateUuidV4() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0,8)}-${hex.slice(8,12)}-${hex.slice(12,16)}-${hex.slice(16,20)}-${hex.slice(20)}`;
    }

    function computeDefaultShift(jamStr, fallbackShift) {
        if (!jamStr || !/^\d{2}:\d{2}$/.test(jamStr)) return fallbackShift || '1A';
        const hour = parseInt(jamStr.split(':')[0], 10);
        if (hour >= 7 && hour < 15) return '1A';
        if (hour >= 15 && hour < 23) return '2A';
        return '3A';
    }

    function buildExportPayload(meta, entries) {
        const cleanEntries = entries.map(e => {
            const copy = Object.assign({}, e);
            delete copy._exported;
            return copy;
        });
        return {
            meta: {
                schema_version: meta.schema_version,
                generated_at: new Date().toISOString(),
                master_data_version: meta.master_data_version,
                gl_user_name: meta.gl_user_name,
                shift: meta.default_shift || '1A'
            },
            entries: cleanEntries
        };
    }

    function offlineDefectApp() {
        const raw = document.getElementById('offline-master-data').textContent;
        const embed = JSON.parse(raw);
        const storageKey = 'idrect_offline_' + (embed.gl_user_name || 'gl').replace(/[^a-zA-Z0-9_-]/g, '_') + '_v' + embed.schema_version;

        return {
            meta: embed,
            snapshot: embed.snapshot,
            entries: [],
            editingUuid: null,
            storageError: false,
            showHelp: false,
            exportNotice: null,
            errors: {},
            form: {},

            initApp() {
                this.resetForm();
                try {
                    const saved = localStorage.getItem(storageKey);
                    if (saved) this.entries = JSON.parse(saved);
                } catch (e) {
                    this.storageError = true;
                }
            },

            persist() {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(this.entries));
                } catch (e) {
                    this.storageError = true;
                }
            },

            nowDateStr() {
                const d = new Date();
                const p = n => String(n).padStart(2, '0');
                return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}`;
            },

            nowTimeStr() {
                const d = new Date();
                const p = n => String(n).padStart(2, '0');
                return `${p(d.getHours())}:${p(d.getMinutes())}`;
            },

            resetForm(keepType) {
                const jam = this.nowTimeStr();
                const type = keepType || (this.form && this.form.type) || 'Final Assy';
                this.editingUuid = null;
                this.errors = {};
                this.form = {
                    type: type,
                    tanggal: this.nowDateStr(),
                    jam: jam,
                    shift: this.meta.default_shift || '1A',
                    jenis_mobil: '',
                    conveyor: '',
                    final_inspect_type_id: '',
                    carline_id: '',
                    jenis_defect: '',
                    sub_defect: '',
                    area_ditemukan: '',
                    jumlah: 1,
                    end_number: '',
                    no_mesin: '',
                    ditemukan_oleh: '',
                    nameplate_lama: '',
                    no_defective_tag: '',
                    no_sequence: '',
                    keterangan: ''
                };
            },

            switchType(t) {
                if (this.editingUuid) return;
                this.resetForm(t);
            },

            onJamChange() {
                this.form.shift = computeDefaultShift(this.form.jam, this.meta.default_shift);
            },

            isZeroDefect() {
                return this.form.jenis_defect === 'Zero Defect';
            },

            onDefectChange() {
                this.form.sub_defect = '';
                if (this.isZeroDefect()) this.form.jumlah = 0;
                else if (this.form.jumlah === 0) this.form.jumlah = 1;
            },

            currentDefectMap() {
                return this.form.type === 'Pre Assy' ? this.snapshot.preAssyDefects : this.snapshot.finalAssyDefects;
            },

            currentAreas() {
                return this.form.type === 'Pre Assy' ? this.snapshot.areaDitemukanPre : this.snapshot.areaDitemukanFinal;
            },

            activeMachines() {
                const c = this.snapshot.preAssyCarlines.find(x => String(x.id) === String(this.form.carline_id));
                return c ? (c.machines || []) : [];
            },

            isFinalInspectApplicable() {
                return this.form.type === 'Final Assy'
                    && this.form.jenis_mobil === 'MAZDA'
                    && !!this.form.conveyor
                    && (this.snapshot.finalAssyInspectTypesList || []).length > 0;
            },

            focusNext(e) {
                const inputs = Array.from(e.target.form.querySelectorAll('input, select, textarea, button[type="submit"]'))
                    .filter(el => !el.disabled && el.offsetParent !== null);
                const idx = inputs.indexOf(e.target);
                if (idx >= 0 && idx + 1 < inputs.length) inputs[idx + 1].focus();
            },

            validate() {
                const err = {};
                if (!this.form.tanggal) err.tanggal = 'Tanggal wajib diisi.';
                if (!/^\d{2}:\d{2}$/.test(this.form.jam || '')) err.jam = 'Format jam salah, contoh: 14:30.';
                if (!this.form.jenis_defect) err.jenis_defect = 'Jenis defect wajib dipilih.';
                if (this.form.jumlah === '' || this.form.jumlah === null || Number(this.form.jumlah) < 0) {
                    err.jumlah = 'Jumlah minimal 0.';
                }

                if (this.form.type === 'Final Assy') {
                    if (!this.form.jenis_mobil) err.jenis_mobil = 'Jenis mobil wajib dipilih.';
                    if (!this.form.conveyor) err.conveyor = 'Conveyor wajib dipilih.';
                    if (this.isFinalInspectApplicable() && !this.form.final_inspect_type_id) {
                        err.final_inspect_type_id = 'Tipe inspect Final Assy wajib dipilih.';
                    }
                    if (!this.isZeroDefect()) {
                        if (!this.form.area_ditemukan) err.area_ditemukan = 'Area ditemukan wajib dipilih.';
                        if (!this.form.end_number || !this.form.end_number.trim()) err.end_number = 'Nomor End (#) wajib diisi.';
                    }
                } else {
                    if (!this.form.carline_id) err.carline_id = 'Carline wajib dipilih.';
                    if (!this.form.area_ditemukan) err.area_ditemukan = 'Area ditemukan Pre Assy wajib dipilih.';
                    if (!this.isZeroDefect()) {
                        if (this.activeMachines().length > 0 && !this.form.no_mesin) err.no_mesin = 'Nomor mesin wajib dipilih.';
                        if (!this.form.ditemukan_oleh) err.ditemukan_oleh = 'Ditemukan oleh wajib dipilih.';
                    }
                }

                this.errors = err;
                return Object.keys(err).length === 0;
            },

            saveEntry() {
                if (!this.validate()) return;
                const entry = {
                    client_uuid: this.editingUuid || generateUuidV4(),
                    type: this.form.type,
                    tanggal: this.form.tanggal,
                    jam: this.form.jam,
                    shift: this.form.shift,
                    jenis_mobil: this.form.type === 'Final Assy' ? this.form.jenis_mobil : null,
                    conveyor: this.form.type === 'Final Assy' ? this.form.conveyor : null,
                    final_inspect_type_id: this.isFinalInspectApplicable() ? Number(this.form.final_inspect_type_id) : null,
                    carline_id: this.form.type === 'Pre Assy' ? Number(this.form.carline_id) : null,
                    jenis_defect: this.form.jenis_defect,
                    sub_defect: this.isZeroDefect() ? '-' : (this.form.sub_defect || '-'),
                    area_ditemukan: this.form.area_ditemukan || null,
                    jumlah: this.isZeroDefect() ? 0 : Number(this.form.jumlah),
                    end_number: this.form.end_number || null,
                    no_mesin: this.form.no_mesin || null,
                    ditemukan_oleh: this.form.ditemukan_oleh || null,
                    nameplate_lama: this.form.nameplate_lama || null,
                    no_defective_tag: this.form.no_defective_tag || null,
                    no_sequence: this.form.no_sequence || null,
                    keterangan: this.form.keterangan || null,
                    _exported: false
                };

                if (this.editingUuid) {
                    const idx = this.entries.findIndex(x => x.client_uuid === this.editingUuid);
                    if (idx >= 0) this.entries.splice(idx, 1, entry);
                } else {
                    this.entries.unshift(entry);
                }

                this.persist();
                this.resetForm(entry.type);
            },

            editEntry(item) {
                this.editingUuid = item.client_uuid;
                this.errors = {};
                this.form = {
                    type: item.type,
                    tanggal: item.tanggal,
                    jam: item.jam,
                    shift: item.shift || '1A',
                    jenis_mobil: item.jenis_mobil || '',
                    conveyor: item.conveyor || '',
                    final_inspect_type_id: item.final_inspect_type_id ? String(item.final_inspect_type_id) : '',
                    carline_id: item.carline_id ? String(item.carline_id) : '',
                    jenis_defect: item.jenis_defect || '',
                    sub_defect: item.sub_defect === '-' ? '' : (item.sub_defect || ''),
                    area_ditemukan: item.area_ditemukan || '',
                    jumlah: item.jumlah,
                    end_number: item.end_number || '',
                    no_mesin: item.no_mesin || '',
                    ditemukan_oleh: item.ditemukan_oleh || '',
                    nameplate_lama: item.nameplate_lama || '',
                    no_defective_tag: item.no_defective_tag || '',
                    no_sequence: item.no_sequence || '',
                    keterangan: item.keterangan || ''
                };
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            deleteEntry(uuid) {
                if (!confirm('Hapus entri ini?')) return;
                this.entries = this.entries.filter(x => x.client_uuid !== uuid);
                if (this.editingUuid === uuid) this.resetForm();
                this.persist();
            },

            clearAll() {
                if (!confirm('Kosongkan semua entri tersimpan? Pastikan Anda sudah menekan Simpan Hasil Isian terlebih dahulu.')) return;
                this.entries = [];
                this.resetForm();
                this.persist();
            },

            exportJson() {
                if (this.entries.length === 0) return;
                const payload = buildExportPayload(this.meta, this.entries);
                const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
                const url = URL.createObjectURL(blob);
                const d = new Date();
                const p = n => String(n).padStart(2, '0');
                const stamp = `${d.getFullYear()}${p(d.getMonth()+1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}`;
                const safeGl = (this.meta.gl_user_name || 'gl').replace(/[^a-zA-Z0-9_-]/g, '_');
                const fileName = `idrect_${safeGl}_${stamp}.json`;
                const a = document.createElement('a');
                a.href = url;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                const exportedCount = this.entries.length;
                this.entries = this.entries.map(e => Object.assign({}, e, { _exported: true }));
                this.persist();
                this.exportNotice = { fileName: fileName, count: exportedCount };
            }
        };
    }
</script>
<script>{!! $alpineJs !!}</script>
</body>
</html>
