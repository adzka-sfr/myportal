@extends('layouts.app', ['title' => 'Master kamar · Kelola Hunian'])

@section('content')
@include('portal.kelola_hunian._styles')

<div class="page-heading">
    <div>
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke portal</a>
        <div class="eyebrow">Data master</div>
        <h1>Master kamar</h1>
        <p class="muted">Atur daftar kamar dan fasilitas. Penghuni dan pembayaran dikelola di halaman Monitoring.</p>
    </div>
    <span class="app-icon app-icon-hunian large-icon">⌂</span>
</div>

@include('portal.kelola_hunian._nav')

<div>
    <section class="hn-panel">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
            <div><h2>Daftar kamar</h2><p>{{ $rooms->count() }} kamar terdaftar.</p></div>
            <div class="hn-header-actions">
                <button type="button" class="button button-quiet button-small" id="manage-facilities">Kelola fasilitas</button>
                <button type="button" class="button button-primary button-small" id="add-room"><span aria-hidden="true">＋</span> Tambah kamar</button>
            </div>
        </div>
        @if($rooms->isEmpty())
            <div class="empty-state compact"><h3>Belum ada kamar</h3><p>Tambahkan kamar pertama.</p></div>
        @else
            <div class="table-wrap">
                <table class="hn-table">
                    <thead><tr><th>Kamar</th><th>Lantai</th><th>Harga / bulan</th><th>Fasilitas</th><th class="align-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($rooms as $room)
                            @php
                                $payload = [
                                    'id' => $room->id,
                                    'room_number' => $room->room_number,
                                    'floor' => $room->floor,
                                    'room_type' => $room->room_type,
                                    'monthly_price' => $room->monthly_price,
                                    'notes' => $room->notes,
                                    'facility_ids' => $room->facilities->pluck('id')->all(),
                                ];
                            @endphp
                            <tr>
                                <td><strong>{{ $room->room_number }}</strong>@if($room->room_type)<br><small class="hn-empty-text">{{ $room->room_type }}</small>@endif</td>
                                <td>{{ $room->floor }}</td>
                                <td>Rp {{ number_format($room->monthly_price, 0, ',', '.') }}</td>
                                <td>
                                    @php($roomFacilities = $room->facilities->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE))
                                    @if($roomFacilities->isEmpty())
                                        <span class="hn-empty-text">—</span>
                                    @else
                                        <ul class="hn-room-fac">@foreach($roomFacilities as $facility)<li>{{ $facility->name }}</li>@endforeach</ul>
                                    @endif
                                </td>
                                <td class="align-right">
                                    <div class="row-actions">
                                        <button type="button" class="button button-quiet button-small" data-edit-room="{{ json_encode($payload) }}">Ubah</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

</div>

<dialog class="hn-dialog" id="facility-dialog">
    <div class="hn-dialog-body">
        <div><div class="eyebrow">Master kamar</div><h2>Kelola fasilitas</h2><p class="muted" style="margin:4px 0 0;font-size:.84rem">Dipilih dengan checklist saat membuat kamar.</p></div>
        @if(old('_dialog') === 'facilities' && $errors->any())
            <ul class="hn-errors">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @if($facilities->isNotEmpty())
            <ul class="hn-fac-list">
                @foreach($facilities as $facility)
                    <li>
                        <form method="POST" id="fac-form-{{ $facility->id }}" action="{{ route('apps.hunian.master.facilities.update', $facility) }}">@csrf @method('PUT')<input type="hidden" name="_dialog" value="facilities"><input name="name" value="{{ $facility->name }}" maxlength="80" required readonly aria-label="Nama fasilitas"></form>
                        <small>{{ $facility->rooms_count }} kamar</small>
                        <button type="button" class="hn-icon-btn" data-fac-toggle="fac-form-{{ $facility->id }}" aria-label="Ubah {{ $facility->name }}" title="Ubah">
                            <svg data-icon="edit" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            <svg data-icon="save" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M20 6 9 17l-5-5"/></svg>
                        </button>
                        <form method="POST" action="{{ route('apps.hunian.master.facilities.destroy', $facility) }}" style="flex:none" data-confirm="Hapus fasilitas {{ $facility->name }}? Fasilitas dilepas dari {{ $facility->rooms_count }} kamar.">@csrf @method('DELETE')<input type="hidden" name="_dialog" value="facilities"><button class="hn-icon-btn is-danger" type="submit" aria-label="Hapus {{ $facility->name }}" title="Hapus"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m6 6 1 14h10l1-14"/><path d="M10 11v5M14 11v5"/></svg></button></form>
                    </li>
                @endforeach
            </ul>
        @else
            <span class="hn-hint">Belum ada fasilitas.</span>
        @endif
        <form method="POST" action="{{ route('apps.hunian.master.facilities.store') }}" class="hn-fac-add">@csrf
            <input type="hidden" name="_dialog" value="facilities">
            <input name="name" maxlength="80" required placeholder="Fasilitas baru, mis. Water heater" aria-label="Fasilitas baru">
            <button class="button button-quiet button-small" type="submit">＋ Tambah</button>
        </form>
        <div class="hn-dialog-actions">
            <button class="button button-quiet" type="button" data-close-facilities>Tutup</button>
        </div>
    </div>
</dialog>

@include('portal.kelola_hunian._form')

<script>
(function () {
    var dialog = document.getElementById('room-dialog');
    var form = document.getElementById('room-form');
    var method = document.getElementById('room-method');
    var editId = document.getElementById('room-edit-id');
    var title = document.getElementById('room-title');
    var storeUrl = @json(route('apps.hunian.master.rooms.store'));
    var updateUrl = @json(route('apps.hunian.master.rooms.update', ['room' => '__ID__']));
    var destroyUrl = @json(route('apps.hunian.master.rooms.destroy', ['room' => '__ID__']));
    var deleteForm = document.getElementById('room-delete-form');
    var deleteBtn = document.getElementById('room-delete');
    var facDialog = document.getElementById('facility-dialog');

    function setDelete(id, number) {
        deleteBtn.hidden = !id;
        if (!id) return;
        deleteForm.action = destroyUrl.replace('__ID__', id);
        deleteForm.dataset.confirm = 'Hapus kamar ' + number + '? Riwayat penghuninya ikut terhapus, log dan data pembayaran tetap tersimpan.';
    }

    function fill(r) {
        ['room_number', 'floor', 'room_type', 'monthly_price', 'notes'].forEach(function (k) { form.elements[k].value = r[k] == null ? '' : r[k]; });
        var ids = (r.facility_ids || []).map(String);
        form.querySelectorAll('input[name="facilities[]"]').forEach(function (c) { c.checked = ids.indexOf(c.value) !== -1; });
    }

    function open(room) {
        form.action = room ? updateUrl.replace('__ID__', room.id) : storeUrl;
        method.disabled = !room;
        editId.value = room ? room.id : '';
        title.textContent = room ? 'Ubah kamar ' + room.room_number : 'Tambah kamar';
        fill(room || { floor: 1, monthly_price: 0 });
        setDelete(room && room.id, room && room.room_number);
        dialog.showModal();
    }

    function resetFacRow(btn, editing) {
        var input = document.getElementById(btn.dataset.facToggle).elements.name;
        input.readOnly = !editing;
        if (!editing) input.value = input.defaultValue;
        btn.classList.toggle('is-save', editing);
        btn.title = editing ? 'Simpan' : 'Ubah';
        btn.querySelector('[data-icon=edit]').hidden = editing;
        btn.querySelector('[data-icon=save]').hidden = !editing;
        return input;
    }

    document.querySelectorAll('[data-fac-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var facForm = document.getElementById(btn.dataset.facToggle);
            if (facForm.elements.name.readOnly) {
                var input = resetFacRow(btn, true);
                input.focus();
                input.select();
            } else {
                facForm.requestSubmit();
            }
        });
    });
    document.getElementById('manage-facilities').addEventListener('click', function () { facDialog.showModal(); });
    document.querySelector('[data-close-facilities]').addEventListener('click', function () { facDialog.close(); });
    facDialog.addEventListener('click', function (e) { if (e.target === facDialog) facDialog.close(); });
    facDialog.addEventListener('close', function () {
        document.querySelectorAll('[data-fac-toggle]').forEach(function (btn) { resetFacRow(btn, false); });
    });

    document.getElementById('add-room').addEventListener('click', function () { open(null); });
    document.querySelectorAll('[data-edit-room]').forEach(function (btn) {
        btn.addEventListener('click', function () { open(JSON.parse(btn.dataset.editRoom)); });
    });
    document.querySelector('[data-close-dialog]').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });

    // Buka kembali dialog beserta isian lama saat validasi gagal.
    @if($errors->any() && old('_dialog') === 'room')
        var id = editId.value;
        form.action = id ? updateUrl.replace('__ID__', id) : storeUrl;
        method.disabled = !id;
        title.textContent = id ? 'Ubah kamar' : 'Tambah kamar';
        setDelete(id, form.elements.room_number.value);
        dialog.showModal();
    @endif

    @if(old('_dialog') === 'facilities' || session('reopen') === 'facilities')
        facDialog.showModal();
    @endif
})();
</script>
@endsection
