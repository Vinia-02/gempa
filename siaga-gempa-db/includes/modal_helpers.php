<?php
/** Pembuka & penutup modal sisi-server. $closeUrl = link penutup (menghapus parameter modal). */
function modal_open(string $closeUrl, string $extraClass = ''): string {
  return '<div class="modal-backdrop"><div class="modal '.e($extraClass).'"><a class="modal-close" href="'.e($closeUrl).'" aria-label="Tutup">'.icon('close').'</a>';
}
function modal_close(): string { return '</div></div>'; }
