/**
 * SIPOSITIVE - Client Side Script
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile Sidebar Drawer
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const sidebar = document.getElementById('sipSidebar');
  const backdrop = document.getElementById('sipSidebarBackdrop');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('show');
    if (backdrop) backdrop.classList.remove('show');
  }

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      if (backdrop) backdrop.classList.toggle('show');
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  // 2. Modal Konfirmasi Hapus
  const deleteModalEl = document.getElementById('confirmDeleteModal');
  if (deleteModalEl) {
    const deleteForm = document.getElementById('confirmDeleteForm');
    const deleteTargetId = document.getElementById('confirmDeleteId');
    const deleteMessage = document.getElementById('confirmDeleteMessage');

    document.querySelectorAll('[data-delete-action]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        const actionUrl = this.getAttribute('data-delete-action') || '';
        const itemId = this.getAttribute('data-delete-id') || '';
        const itemLabel = this.getAttribute('data-delete-label') || 'data ini';

        if (deleteForm) deleteForm.setAttribute('action', actionUrl);
        if (deleteTargetId) deleteTargetId.value = itemId;
        if (deleteMessage) {
          deleteMessage.textContent = 'Apakah Anda yakin ingin menghapus "' + itemLabel + '"? Tindakan ini tidak dapat dibatalkan.';
        }

        const modal = bootstrap.Modal.getOrCreateInstance(deleteModalEl);
        modal.show();
      });
    });
  }

  // 3. Auto konversi Nilai Angka -> Nilai Huruf pada Form Nilai
  const nilaiAngkaInput = document.getElementById('nilai_angka');
  const nilaiHurufInput = document.getElementById('nilai_huruf');

  if (nilaiAngkaInput && nilaiHurufInput) {
    nilaiAngkaInput.addEventListener('input', function () {
      const val = parseInt(this.value, 10);
      if (isNaN(val)) return;

      let huruf = 'E';
      if (val >= 88) huruf = 'A';
      else if (val >= 80) huruf = 'B+';
      else if (val >= 72) huruf = 'B';
      else if (val >= 65) huruf = 'C+';
      else if (val >= 55) huruf = 'C';
      else if (val >= 40) huruf = 'D';

      nilaiHurufInput.value = huruf;
    });
  }

  // 4. Toggle "Buat Akun Baru" pada Form Tentor
  const akunSelect = document.getElementById('id_akun');
  const newAkunBox = document.getElementById('newAkunSection');
  if (akunSelect && newAkunBox) {
    function syncNewAkunVisibility() {
      const isNew = akunSelect.value === 'new';
      newAkunBox.style.display = isNew ? 'block' : 'none';
      newAkunBox.querySelectorAll('input').forEach(function (inp) {
        inp.required = isNew;
      });
    }
    akunSelect.addEventListener('change', syncNewAkunVisibility);
    syncNewAkunVisibility();
  }
});
