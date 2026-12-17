function initializeActionUi() {
  const sidebar = document.querySelector('.app-sidebar, .student-portal-nav');
  const sidebarToggle = document.querySelector('.sidebar-toggle');
  if (sidebar && sidebarToggle) {
    const collapsedKey = 'sidebar-collapsed';
    let collapsed = false;
    try {
      collapsed = window.localStorage.getItem(collapsedKey) === 'true';
    } catch {}
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle.setAttribute('aria-label', collapsed ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng');
    sidebarToggle.title = collapsed ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng';

    sidebarToggle.addEventListener('click', function () {
      const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
      try {
        window.localStorage.setItem(collapsedKey, String(isCollapsed));
      } catch {}
      sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
      sidebarToggle.setAttribute('aria-label', isCollapsed ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng');
      sidebarToggle.title = isCollapsed ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng';
    });
  }

  const fixedPageHeader = document.querySelector('.fixed-page-header');
  if (fixedPageHeader) {
    function syncFixedHeaderOffset() {
      document.documentElement.style.setProperty('--fixed-header-height', Math.ceil(fixedPageHeader.getBoundingClientRect().height) + 'px');
    }

    syncFixedHeaderOffset();
    if (window.ResizeObserver) new ResizeObserver(syncFixedHeaderOffset).observe(fixedPageHeader);
    window.addEventListener('resize', syncFixedHeaderOffset);
  }

  const inputExamples = {
    username: 'Ví dụ: admin',
    password: 'Nhập mật khẩu',
    ma_sv: 'Ví dụ: SV001',
    ho_ten: 'Ví dụ: Nguyễn Minh Anh',
    ngay_sinh: 'Chọn ngày sinh',
    ma_hp: 'Ví dụ: WEB101',
    ten_hp: 'Ví dụ: Thiết kế Web',
    so_tin_chi: 'Ví dụ: 3',
    diem_qt: 'Ví dụ: 8.5',
    diem_thi: 'Ví dụ: 7.5',
    q: 'Nhập mã hoặc tên sinh viên',
    hk: 'Ví dụ: 1'
  };
  Object.keys(inputExamples).forEach(function (name) {
    document.querySelectorAll('[name="' + name + '"]:not([type="hidden"])').forEach(function (field) {
      if (!field.hasAttribute('placeholder')) field.setAttribute('placeholder', inputExamples[name]);
    });
  });

  const modal = document.createElement('div');
  modal.className = 'action-modal';
  modal.setAttribute('aria-hidden', 'true');
  modal.innerHTML = `
    <div class="action-modal__backdrop" data-modal-cancel></div>
    <div class="action-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="actionModalTitle">
      <div class="action-modal__icon">!</div>
      <h2 id="actionModalTitle">Xác nhận thao tác</h2>
      <p id="actionModalMessage"></p>
      <div class="action-modal__actions">
        <button type="button" class="btn" data-modal-cancel>Hủy</button>
        <button type="button" class="btn danger" id="actionModalConfirm">Xác nhận</button>
      </div>
    </div>`;
  document.body.appendChild(modal);

  let pendingAction = null;
  const message = modal.querySelector('#actionModalMessage');
  const confirmButton = modal.querySelector('#actionModalConfirm');

  function closeModal() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    pendingAction = null;
  }

  function openModal(text, action) {
    message.textContent = text;
    pendingAction = action;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    confirmButton.focus();
  }

  function showTrashToast(text, success) {
    document.querySelectorAll('.trash-ajax-toast').forEach(function (toast) {
      toast.remove();
    });
    const toast = document.createElement('div');
    toast.className = 'alert ' + (success ? 'ok' : 'err') + ' toast trash-ajax-toast';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', success ? 'polite' : 'assertive');
    toast.textContent = text;
    document.body.appendChild(toast);
    window.setTimeout(function () { toast.remove(); }, 4200);
  }

  async function submitTrashForm(form, submitter) {
    const originalText = submitter ? submitter.textContent : '';
    if (submitter) {
      submitter.disabled = true;
      submitter.textContent = 'Đang xử lý...';
    }

    try {
      const response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không thể thực hiện thao tác.');
      }

      const row = form.closest('tr');
      const section = form.closest('.trash-section');
      if (row && section) {
        row.remove();
        const counter = section.querySelector('.trash-count');
        if (counter) counter.textContent = String(Math.max(0, Number(counter.textContent) - 1));

        const tableBody = section.querySelector('tbody');
        const remainingRows = Array.from(tableBody.querySelectorAll('tr')).filter(function (tableRow) {
          return !tableRow.querySelector('.trash-empty');
        });
        if (!remainingRows.length) {
          const emptyRow = document.createElement('tr');
          const emptyCell = document.createElement('td');
          emptyCell.className = 'trash-empty';
          emptyCell.colSpan = section.querySelectorAll('thead th').length;
          emptyCell.textContent = section.dataset.emptyMessage || 'Không còn mục nào trong thùng rác.';
          emptyRow.appendChild(emptyCell);
          tableBody.appendChild(emptyRow);
        }
      }
      showTrashToast(result.message, true);
    } catch (error) {
      showTrashToast(error.message || 'Không thể kết nối máy chủ.', false);
    } finally {
      if (submitter && submitter.isConnected) {
        submitter.disabled = false;
        submitter.textContent = originalText;
      }
    }
  }

  modal.querySelectorAll('[data-modal-cancel]').forEach(function (element) {
    element.addEventListener('click', closeModal);
  });

  confirmButton.addEventListener('click', function () {
    if (pendingAction) pendingAction();
    closeModal();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });

  function bindForm(form, explicitText) {
    if (form.dataset.modalBound === 'true') return;
    form.dataset.modalBound = 'true';
    form.addEventListener('submit', function (event) {
      if (form.dataset.confirmed === 'true') {
        form.dataset.confirmed = 'false';
        if (form.dataset.ajaxTrash === 'true') {
          event.preventDefault();
          submitTrashForm(form, event.submitter);
        }
        return;
      }
      if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
      event.preventDefault();
      const submitter = event.submitter;
      let text = explicitText || (submitter && submitter.dataset.confirm);
      if (!text) {
        const label = (submitter && submitter.textContent.trim()) || 'thao tác này';
        text = 'Bạn có chắc muốn ' + label.charAt(0).toLowerCase() + label.slice(1) + '?';
      }
      openModal(text, function () {
        form.dataset.confirmed = 'true';
        if (submitter) {
          form.requestSubmit(submitter);
        } else {
          form.requestSubmit();
        }
      });
    });
  }

  document.querySelectorAll('.trash-page .trash-actions form').forEach(function (form) {
    form.dataset.ajaxTrash = 'true';
  });

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    bindForm(form, form.dataset.confirm);
  });

  document.querySelectorAll('form:not([data-confirm])').forEach(function (form) {
    if (form.closest('.login-card')) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() === 'post') bindForm(form, '');
  });

  document.querySelectorAll('a[data-confirm].btn, a[data-confirm].function-btn').forEach(function (element) {
    if (element.dataset.modalBound === 'true') return;
    element.dataset.modalBound = 'true';
    element.addEventListener('click', function (event) {
      event.preventDefault();
      openModal(element.dataset.confirm, function () {
        window.location.href = element.href;
      });
    });
  });

  document.querySelectorAll('.user-actions a[href*="logout"]').forEach(function (element) {
    if (element.dataset.modalBound === 'true') return;
    element.dataset.modalBound = 'true';
    element.addEventListener('click', function (event) {
      event.preventDefault();
      openModal('Bạn có chắc muốn đăng xuất?', function () {
        window.location.href = element.href;
      });
    });
  });

  document.querySelectorAll('.ops a.btn[data-confirm]').forEach(function (element) {
    if (element.dataset.modalBound === 'true') return;
    element.dataset.modalBound = 'true';
    element.addEventListener('click', function (event) {
      event.preventDefault();
      openModal(element.dataset.confirm, function () { window.location.href = element.href; });
    });
  });

  document.querySelectorAll('.alert.ok, .alert.err').forEach(function (alert) {
    alert.classList.add('toast');
    window.setTimeout(function () {
      alert.classList.add('toast-hide');
      window.setTimeout(function () { alert.remove(); }, 350);
    }, 4200);
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeActionUi);
} else {
  initializeActionUi();
}
