<?php
/**
 * Isian jadwal dan keperluan, dipakai form pengajuan dan form edit.
 */
$inputClass = 'mt-2 w-full rounded-lg border border-line bg-white px-3 py-2 text-sm focus:border-teal focus:outline-none';
?>
<div>
    <label for="tgl_pinjam" class="block text-sm font-medium">Tanggal pinjam</label>
    <input id="tgl_pinjam" name="tgl_pinjam" type="date" required
           min="<?= e(date('Y-m-d')) ?>" class="<?= e($inputClass) ?>">
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="jam_mulai" class="block text-sm font-medium">Jam mulai</label>
        <input id="jam_mulai" name="jam_mulai" type="time" required class="<?= e($inputClass) ?>">
    </div>
    <div>
        <label for="jam_selesai" class="block text-sm font-medium">Jam selesai</label>
        <input id="jam_selesai" name="jam_selesai" type="time" required class="<?= e($inputClass) ?>">
    </div>
</div>

<div>
    <label for="keperluan" class="block text-sm font-medium">Keperluan</label>
    <textarea id="keperluan" name="keperluan" rows="3" maxlength="255" required
              class="<?= e($inputClass) ?>"></textarea>
</div>
