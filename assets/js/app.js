/**
 * SIPOSITIVE - Client Side Script
 */

// Script ini dimuat setelah konten halaman. Kartu di bawah layar menunggu guliran.
function animateCards() {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const cards = document.querySelectorAll('.sip-content .sip-stat-card, .sip-content .sip-card');
  const observer = 'IntersectionObserver' in window
    ? new IntersectionObserver(entries => {
        for (const entry of entries) {
          if (!entry.isIntersecting) continue;
          entry.target.classList.add('sip-enter');
          observer.unobserve(entry.target);
        }
      })
    : null;

  let delay = 40;
  for (const card of cards) {
    const bounds = card.getBoundingClientRect();
    if (observer && (bounds.top >= window.innerHeight || bounds.bottom <= 0)) {
      observer.observe(card);
      continue;
    }

    card.style.setProperty('--sip-enter-delay', delay + 'ms');
    card.classList.add('sip-enter');
    delay = Math.min(delay + 40, 240);
  }
}

animateCards();

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-flash-alert]').forEach(alert => {
    function dismissWhenIdle() {
      if (!alert.isConnected) return;

      if (alert.matches(':hover, :focus-within')) {
        window.setTimeout(dismissWhenIdle, 5000);
        return;
      }

      if (window.bootstrap?.Alert) {
        window.bootstrap.Alert.getOrCreateInstance(alert).close();
      } else {
        alert.remove();
      }
    }

    window.setTimeout(dismissWhenIdle, 5000);
  });

  // Menu aksi mengikuti tombol tanpa terpotong area gulir tabel.
  document.querySelectorAll('.table-responsive [data-bs-toggle="dropdown"]').forEach(button => {
    window.bootstrap?.Dropdown.getOrCreateInstance(button, {
      boundary: 'viewport',
      popperConfig: { strategy: 'fixed' }
    });

    // Transform saat kartu masuk dapat mengubah acuan posisi menu fixed.
    button.addEventListener('show.bs.dropdown', () => {
      const card = button.closest('.sip-enter');
      card?.getAnimations().forEach(animation => {
        if (animation.animationName === 'sip-enter') animation.finish();
      });
    });
  });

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
