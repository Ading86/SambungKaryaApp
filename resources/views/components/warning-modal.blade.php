@props([
    'user',
    'projectTitle' => null,
    'projects' => [],
    'defaultPreset' => 'no_progress',
    'label' => 'Peringatan',
    'buttonClass' => 'btn btn-sm !min-h-[36px] border border-accent-500/60 bg-cream-100 !px-3.5 !text-xs text-forest-900 hover:bg-accent-500/25',
    'iconClass' => 'size-3.5 text-accent-700',
])
@php
    $fullName = $user->name ?: $user->displayName();
    $presets = [
        'no_progress' => [
            'chip' => 'Belum ada progres',
            'reason' => 'Belum ada progres pengerjaan proyek sama sekali',
            'message' => "Kami dari tim SambungKarya ingin menghimbau terkait pengerjaan proyek Anda. Hingga saat ini kami mencatat belum ada progres maupun pembaruan pengerjaan yang dikirimkan kepada pihak UMKM.\n\nMohon segera mulai pengerjaan, kabari pihak UMKM, dan kirimkan progres Anda dalam 1x24 jam agar kolaborasi tetap berjalan lancar.",
        ],
        'deadline' => [
            'chip' => 'Lewat deadline',
            'reason' => 'Pengerjaan proyek telah melewati batas deadline',
            'message' => "Kami dari tim SambungKarya ingin menghimbau bahwa pengerjaan proyek Anda telah melewati batas waktu (deadline) yang telah disepakati bersama UMKM.\n\nMohon segera menyelesaikan dan mengirimkan hasil pekerjaan Anda serta berkoordinasi dengan UMKM atau admin dalam 1x24 jam, sebelum tim kami memproses pembatalan kolaborasi dan pengembalian dana (refund) kepada UMKM.",
        ],
        'low_quality' => [
            'chip' => 'Tidak sesuai brief / setengah-setengah',
            'reason' => 'Hasil pengerjaan atau revisi belum sesuai dengan brief proyek',
            'message' => "Kami dari tim SambungKarya ingin menghimbau mengenai hasil pekerjaan atau revisi yang Anda kirimkan masih belum sesuai dengan brief dan kesepakatan awal bersama UMKM.\n\nMohon segera lakukan perbaikan secara maksimal sesuai catatan revisi agar proses kolaborasi dapat diselesaikan dengan baik.",
        ],
        'unresponsive' => [
            'chip' => 'Tidak responsif',
            'reason' => 'Tidak merespons pesan koordinasi dari UMKM atau admin',
            'message' => "Kami dari tim SambungKarya ingin menghimbau karena adanya kendala komunikasi dimana Anda belum merespons koordinasi dari pihak UMKM maupun tim admin.\n\nMohon segera aktif membalas pesan melalui WhatsApp atau platform dalam 1x24 jam untuk memastikan kelanjutan pengerjaan proyek.",
        ],
        'custom' => [
            'chip' => 'Tulis sendiri',
            'reason' => '',
            'message' => 'Kami dari tim SambungKarya ingin menghimbau ',
        ],
    ];
    $initialKey = array_key_exists($defaultPreset, $presets) ? $defaultPreset : 'no_progress';
    $initialPreset = $presets[$initialKey];
    $projectOptions = collect($projects)->filter()->unique()->values()->all();
    $uid = 'warn-'.$user->id.'-'.substr(md5(uniqid('', true)), 0, 5);
@endphp
<span
    x-data="{
        open: false,
        presets: @js($presets),
        selected: @js($initialKey),
        reason: @js($initialPreset['reason']),
        message: @js($initialPreset['message']),
        projectTitle: @js($projectTitle ?? ''),
        pick(key) {
            this.selected = key;
            const p = this.presets[key];
            if (p) {
                this.reason = p.reason;
                this.message = p.message;
            }
        }
    }"
    class="inline-block">
    <button type="button" @click="open = true" class="{{ $buttonClass }}" title="Kirim peringatan resmi ke email kreator">
        <x-icon name="triangle-alert" class="{{ $iconClass }}"/>{{ $label }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="{{ $uid }}">
            <div class="absolute inset-0 bg-forest-900/50" @click="open = false"></div>
            <div x-show="open" x-transition x-trap.noscroll="open" @keydown.escape.window="open = false"
                 class="card relative max-h-[90vh] w-full max-w-xl overflow-y-auto p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-cream-100 px-2.5 py-0.5 text-[11px] font-extrabold text-accent-700">
                            <x-icon name="mail" class="size-3.5"/>Kirim ke Email Kreator
                        </span>
                        <h2 id="{{ $uid }}" class="mt-2 text-xl font-extrabold text-forest-900">Beri Peringatan ke {{ $fullName }}</h2>
                        <p class="mt-0.5 text-xs font-medium text-ink-600">Tujuan email: <strong class="text-forest-900">{{ $user->email }}</strong></p>
                    </div>
                    <button type="button" @click="open = false" class="inline-flex size-9 items-center justify-center rounded-lg text-ink-600 hover:bg-cream-100 hover:text-forest-900" aria-label="Tutup modal">
                        <x-icon name="x" class="size-4"/>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.users.warn', $user) }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Pilih alasan peringatan</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($presets as $pk => $pv)
                                <button type="button" @click="pick('{{ $pk }}')"
                                        :class="selected === '{{ $pk }}'
                                            ? 'border-forest-700 bg-forest-700 text-white'
                                            : 'border-line bg-cream-50 text-forest-900 hover:border-forest-700/40 hover:bg-mint-50'"
                                        class="rounded-lg border px-3 py-1.5 text-left text-xs font-bold transition">
                                    {{ $pv['chip'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if($projectOptions)
                        <div>
                            <label for="{{ $uid }}-proj" class="field-label !text-xs">Proyek terkait <span class="font-normal text-ink-600">(opsional)</span></label>
                            <select id="{{ $uid }}-proj" name="project_title" x-model="projectTitle" class="field !py-2 !text-sm">
                                <option value="">Umum (semua kolaborasi aktif)</option>
                                @foreach($projectOptions as $pt)
                                    <option value="{{ $pt }}">{{ $pt }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="{{ $uid }}-proj" class="field-label !text-xs">Proyek terkait <span class="font-normal text-ink-600">(opsional)</span></label>
                            <input id="{{ $uid }}-proj" name="project_title" x-model="projectTitle" maxlength="180" class="field !py-2 !text-sm" placeholder="Contoh: Edit Video Proses Pembuatan Batik">
                        </div>
                    @endif

                    <div>
                        <label for="{{ $uid }}-reason" class="field-label !text-xs">Judul / alasan peringatan <span class="text-accent-700" aria-hidden="true">*</span></label>
                        <input id="{{ $uid }}-reason" name="reason" x-model="reason" required minlength="5" maxlength="200" class="field !py-2 !text-sm" placeholder="Tulis alasan singkat peringatan...">
                    </div>

                    <div>
                        <label for="{{ $uid }}-msg" class="field-label !text-xs">Isi pesan himbauan email <span class="text-accent-700" aria-hidden="true">*</span></label>
                        <div class="rounded-xl border border-line bg-cream-50 p-3">
                            <p class="mb-2 text-xs font-bold text-forest-900">Halo {{ $fullName }},</p>
                            <textarea id="{{ $uid }}-msg" name="message" x-model="message" rows="5" required minlength="10" maxlength="2000"
                                      class="field !bg-white text-sm" placeholder="Kami dari tim SambungKarya ingin menghimbau..."></textarea>
                            <p class="mt-1.5 text-[11px] font-medium text-ink-600">Teks pembuka "Halo {{ $fullName }}," dan tombol tautan pekerjaan akan ditambahkan otomatis di email.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <button type="button" @click="open = false" class="btn btn-outline btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <x-icon name="send" class="size-4"/>Kirim Peringatan ke Email
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</span>
