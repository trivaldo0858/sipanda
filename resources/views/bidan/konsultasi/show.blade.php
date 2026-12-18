@extends('layouts.bidan')

@section('title', 'Konsultasi - ' . ($anak->nama_anak ?? 'Anak'))

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('bidan.konsultasi.index') }}" class="text-sm font-semibold text-[#155DFC] hover:underline">&larr; Kembali</a>
            <h1 class="mt-1 text-xl font-bold text-slate-800">Konsultasi Live Chat</h1>
            <p class="mt-1 text-sm text-slate-500">Status: <span class="font-semibold text-blue-700">Sedang Dilayani</span></p>
        </div>
        <form method="POST" action="{{ route('bidan.konsultasi.end', $konsultasi->id) }}">
            @csrf
            <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">Akhiri Konsultasi</button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[360px_minmax(0,1fr)] xl:items-start">
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Informasi Anak</h2>
                <p class="mt-2 text-lg font-bold text-slate-800">{{ $anak->nama_anak }}</p>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Pemeriksaan Terakhir</h2>
                @if($pemeriksaanTerakhir)
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Tanggal</dt><dd class="font-semibold text-slate-800">{{ optional($pemeriksaanTerakhir->tgl_periksa)->format('d/m/Y') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Berat badan</dt><dd class="font-semibold text-slate-800">{{ $pemeriksaanTerakhir->berat_badan ?? '-' }} kg</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Tinggi badan</dt><dd class="font-semibold text-slate-800">{{ $pemeriksaanTerakhir->tinggi_badan ?? '-' }} cm</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Lingkar kepala</dt><dd class="font-semibold text-slate-800">{{ $pemeriksaanTerakhir->lingkar_kepala ?? '-' }} cm</dd></div>
                    </dl>
                @else
                    <p class="mt-2 text-sm text-slate-500">Belum ada data pemeriksaan.</p>
                @endif
                <details class="mt-4">
                    <summary class="cursor-pointer text-sm font-semibold text-[#155DFC]">Lihat riwayat pemeriksaan lengkap</summary>
                    <div class="mt-3 max-h-64 overflow-auto rounded-xl border border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500"><tr><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2">BB</th><th class="px-3 py-2">TB</th><th class="px-3 py-2">LK</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($riwayat as $r)
                                    <tr><td class="px-3 py-2">{{ optional($r->tgl_periksa)->format('d/m/Y') }}</td><td class="px-3 py-2">{{ $r->berat_badan ?? '-' }}</td><td class="px-3 py-2">{{ $r->tinggi_badan ?? '-' }}</td><td class="px-3 py-2">{{ $r->lingkar_kepala ?? '-' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada riwayat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Prediksi Risiko Stunting</h2>
                <p class="mt-2 text-base font-bold text-slate-800">{{ $prediksi['label'] ?? 'Belum tersedia' }}</p>
                <p class="mt-2 text-xs leading-5 text-slate-500">Prediksi ini hanya informasi pendukung, bukan diagnosis medis.</p>
            </div>
        </div>

        <div class="flex h-[calc(100dvh-13rem)] min-h-[480px] flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm xl:sticky xl:top-4">
            <div class="shrink-0 border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">Percakapan</h2>
                <p class="mt-1 text-xs text-slate-500">Bidan hanya dapat mengirim pesan teks. Foto dari orang tua dapat dilihat namun tidak dapat diunduh.</p>
            </div>
            <div id="bidan-chat-messages" class="min-h-0 flex-1 space-y-3 overflow-y-auto bg-slate-50/50 p-4"></div>
            <div class="shrink-0 border-t border-slate-100 bg-white p-4">
                <form id="bidan-chat-form" class="flex items-end gap-2">
                    @csrf
                    <textarea id="bidan-chat-input" rows="2" maxlength="2000" placeholder="Tulis pesan untuk orang tua... (Enter untuk kirim, Shift+Enter baris baru)" class="flex-1 resize-none rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200"></textarea>
                    <button type="submit" class="h-11 rounded-xl bg-[#155DFC] px-4 text-sm font-semibold text-white hover:bg-blue-700">Kirim</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
    const messagesEl = document.getElementById('bidan-chat-messages');
    const form = document.getElementById('bidan-chat-form');
    const input = document.getElementById('bidan-chat-input');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const sendUrl = @json(route('bidan.konsultasi.send', $konsultasi->id));
    const pollUrl = @json(route('bidan.konsultasi.messages', $konsultasi->id));
    let lastId = 0;
    let messages = @json($chatMessages);
    if(messages.length) lastId = messages[messages.length-1].id;

    function esc(s){return String(s||'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
    function render(){
        messagesEl.innerHTML = messages.map(m=>{
            const mine = m.pengirim === 'bidan';
            const isSystem = m.pengirim === 'sistem';
            const align = mine ? 'justify-end' : 'justify-start';
            const bubble = mine ? 'bg-[#155DFC] text-white' : (isSystem ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-white text-slate-700 border border-slate-200');
            const who = m.pengirim==='bidan'?'Anda':(m.pengirim==='orang_tua'?'Orang Tua':(m.pengirim==='ai'?'Asisten AI':'Sistem'));
            let body = m.isi ? `<p class="text-sm leading-6 whitespace-pre-line">${esc(m.isi)}</p>` : '';
            if(m.lampiran && m.lampiran.length){
                body += m.lampiran.map(a=>`<div class="mt-2"><img src="${esc(a.url)}" alt="Foto konsultasi" class="max-h-56 rounded-lg border border-slate-200" draggable="false" oncontextmenu="return false" style="-webkit-user-drag:none;user-select:none;"/></div>`).join('');
            }
            return `<div class="flex ${align}"><div class="max-w-[85%] rounded-2xl px-3 py-2 ${bubble}">${!mine?`<p class="mb-1 text-[11px] font-bold">${who}</p>`:''}${body}</div></div>`;
        }).join('');
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }
    render();

    async function poll(){
        try{
            const res = await fetch(pollUrl + '?after=' + lastId, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
            if(!res.ok) return;
            const data = await res.json();
            if(data.messages && data.messages.length){ messages = messages.concat(data.messages); lastId = messages[messages.length-1].id; render(); }
        }catch(e){}
    }
    setInterval(poll, 4000);

    input.addEventListener('keydown', (e)=>{
        if(e.key === 'Enter' && !e.shiftKey && !e.isComposing){
            e.preventDefault();
            if(form.requestSubmit){ form.requestSubmit(); }
            else { form.dispatchEvent(new Event('submit', {cancelable:true, bubbles:true})); }
        }
    });

    form.addEventListener('submit', async (e)=>{
        e.preventDefault();
        const text = input.value.trim();
        if(!text) return;
        const btn = form.querySelector('button[type="submit"]');
        if(btn) btn.disabled = true;
        try{
            const res = await fetch(sendUrl, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify({message:text})});
            const data = await res.json().catch(()=>null);
            if(res.ok && data && data.message){
                messages.push(data.message);
                lastId = data.message.id;
                input.value='';
                render();
            } else {
                const err = (data && (data.message || (data.errors && Object.values(data.errors).flat()[0]))) || 'Pesan gagal dikirim. Coba lagi.';
                alert(typeof err === 'string' ? err : 'Pesan gagal dikirim. Coba lagi.');
            }
        }catch(e){
            alert('Pesan gagal dikirim. Periksa koneksi lalu coba lagi.');
        } finally {
            if(btn) btn.disabled = false;
            input.focus();
        }
    });
});
</script>
@endpush
@endsection
