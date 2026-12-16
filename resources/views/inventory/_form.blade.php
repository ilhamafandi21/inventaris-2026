<form class="panel form-panel" method="POST" action="{{ $item ? route('inventory.update', $item) : route('inventory.store') }}">
    @csrf
    @if ($item)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="form-field">
            <label for="code">Kode barang <span>*</span></label>
            <input id="code" name="code" type="text" maxlength="30" value="{{ old('code', $item?->code) }}" placeholder="Contoh: INV-006" required>
            <small>Kode harus unik. Huruf akan disimpan dalam format kapital.</small>
            @error('code')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="name">Nama barang <span>*</span></label>
            <input id="name" name="name" type="text" maxlength="150" value="{{ old('name', $item?->name) }}" placeholder="Contoh: Laptop kantor" required>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="category">Kategori <span>*</span></label>
            <input id="category" name="category" type="text" maxlength="100" list="category-options" value="{{ old('category', $item?->category) }}" placeholder="Contoh: Elektronik" required>
            <datalist id="category-options">
                @foreach ($categories as $category)
                    <option value="{{ $category }}">
                @endforeach
            </datalist>
            @error('category')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="location">Lokasi <span>*</span></label>
            <input id="location" name="location" type="text" maxlength="150" value="{{ old('location', $item?->location) }}" placeholder="Contoh: Ruang Administrasi" required>
            @error('location')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="quantity">Jumlah unit <span>*</span></label>
            <input id="quantity" name="quantity" type="number" min="0" max="999999" value="{{ old('quantity', $item?->quantity ?? 1) }}" required>
            @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="condition">Kondisi <span>*</span></label>
            <select id="condition" name="condition" required>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(old('condition', $item?->condition ?? 'baik') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('condition')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="purchase_date">Tanggal pembelian</label>
            <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', $item?->purchase_date?->format('Y-m-d')) }}">
            @error('purchase_date')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field form-field-wide">
            <label for="notes">Catatan</label>
            <textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="Catatan tambahan, misalnya nomor seri atau informasi garansi...">{{ old('notes', $item?->notes) }}</textarea>
            @error('notes')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="{{ route('inventory.index') }}">Batal</a>
        <button class="button button-primary" type="submit">{{ $item ? 'Simpan perubahan' : 'Simpan barang' }}</button>
    </div>
</form>
