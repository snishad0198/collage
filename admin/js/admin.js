/**
 * Admin Console Interactive Engine - Nishad Inter College
 */

document.addEventListener('DOMContentLoaded', () => {
  initAdminSidebar();
  initTableSearch();
  initImagePreviews();
  initDeleteConfirmations();
});

function initAdminSidebar() {
  const toggleBtn = document.getElementById('adminSidebarToggle');
  const sidebar = document.querySelector('.admin-sidebar');
  const overlay = document.getElementById('adminSidebarOverlay');

  if (!toggleBtn || !sidebar) return;

  function openSidebar() {
    sidebar.classList.add('open');
    if (overlay) overlay.classList.add('active');
    toggleBtn.setAttribute('aria-expanded', 'true');
  }

  function closeSidebar() {
    sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('active');
    toggleBtn.setAttribute('aria-expanded', 'false');
  }

  toggleBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    if (sidebar.classList.contains('open')) {
      closeSidebar();
    } else {
      openSidebar();
    }
  });

  if (overlay) {
    overlay.addEventListener('click', closeSidebar);
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) {
      closeSidebar();
    }
  });
}

function initTableSearch() {
  const searchInput = document.getElementById('tableSearchInput');
  const table = document.querySelector('.admin-table tbody');
  if (searchInput && table) {
    searchInput.addEventListener('input', () => {
      const term = searchInput.value.toLowerCase().trim();
      const rows = table.querySelectorAll('tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
      });
    });
  }
}

function initImagePreviews() {
  const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
  fileInputs.forEach(input => {
    input.addEventListener('change', () => {
      const previewTargetId = input.getAttribute('data-preview');
      const previewImg = document.getElementById(previewTargetId);
      if (previewImg && input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
          previewImg.src = e.target.result;
          previewImg.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
      }
    });
  });
}

function initDeleteConfirmations() {
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure you want to continue?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('a[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
}
