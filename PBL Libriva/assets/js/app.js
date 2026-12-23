/**
 * PBL Libriva — Interaksi UI ringan (tanpa dependensi eksternal).
 */
document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile sidebar toggle
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  const menuBtn = document.getElementById('mobileMenuBtn');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
  }

  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('open');
    });
  }
  if (overlay) {
    overlay.addEventListener('click', closeSidebar);
  }

  // 2. Alert close & auto-dismiss
  document.querySelectorAll('[data-close-alert]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });

  document.querySelectorAll('[data-auto-dismiss]').forEach(function (alert) {
    if (alert.classList.contains('alert-success')) {
      setTimeout(function () {
        alert.style.transition = 'opacity 0.35s ease';
        alert.style.opacity = '0';
        setTimeout(function () { alert.remove(); }, 350);
      }, 4500);
    }
  });

  // 3. Modal open / close
  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    const firstInput = el.querySelector('input:not([type="hidden"]), select, textarea');
    if (firstInput) {
      setTimeout(function () { firstInput.focus(); }, 60);
    }
  }

  function closeModal(el) {
    if (el) el.classList.remove('open');
  }

  document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      openModal(btn.getAttribute('data-open-modal'));
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(btn.closest('.modal-backdrop'));
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) {
        closeModal(backdrop);
      }
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.open').forEach(closeModal);
      closeSidebar();
    }
  });

  // 4. Generic delete confirmation modal
  document.querySelectorAll('[data-confirm-delete]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-id');
      const targetLabel = btn.getAttribute('data-label') || 'data ini';
      const idInput = document.getElementById('deleteTargetId');
      const labelEl = document.getElementById('deleteTargetLabel');
      if (idInput) idInput.value = targetId;
      if (labelEl) labelEl.textContent = targetLabel;
      openModal('modalHapus');
    });
  });

  // 5. Public catalog table/card view toggle (persisted in localStorage)
  const toggleBtns = document.querySelectorAll('[data-view-mode]');
  const tableView = document.getElementById('catalogTableView');
  const cardView = document.getElementById('catalogCardView');

  if (toggleBtns.length && tableView && cardView) {
    function setViewMode(mode) {
      if (mode === 'grid') {
        tableView.classList.add('hidden');
        cardView.classList.remove('hidden');
      } else {
        cardView.classList.add('hidden');
        tableView.classList.remove('hidden');
      }
      toggleBtns.forEach(function (b) {
        b.classList.toggle('active', b.getAttribute('data-view-mode') === mode);
      });
      try { localStorage.setItem('libriva_catalog_view', mode); } catch (_) {}
    }

    let saved = 'table';
    try { saved = localStorage.getItem('libriva_catalog_view') || 'table'; } catch (_) {}
    setViewMode(saved);

    toggleBtns.forEach(function (b) {
      b.addEventListener('click', function () {
        setViewMode(b.getAttribute('data-view-mode'));
      });
    });
  }

  // 6. Auto-populate default due date (+7 hari) when borrow date changes
  const tglPinjamInput = document.getElementById('tgl_pinjam_baru');
  const tglJatuhTempoInput = document.getElementById('tgl_jatuh_tempo_baru');
  if (tglPinjamInput && tglJatuhTempoInput) {
    tglPinjamInput.addEventListener('change', function () {
      if (!tglPinjamInput.value) return;
      const parts = tglPinjamInput.value.split('-').map(Number);
      const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
      dt.setUTCDate(dt.getUTCDate() + 7);
      const yyyy = dt.getUTCFullYear();
      const mm = String(dt.getUTCMonth() + 1).padStart(2, '0');
      const dd = String(dt.getUTCDate()).padStart(2, '0');
      tglJatuhTempoInput.value = yyyy + '-' + mm + '-' + dd;
      tglJatuhTempoInput.min = tglPinjamInput.value;
    });
  }

  // 7. Quick print button
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      window.print();
    });
  });

  // Expose helper for inline page scripts
  window.librivaOpenModal = openModal;
});
