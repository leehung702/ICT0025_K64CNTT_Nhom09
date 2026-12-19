(function () {
  'use strict';

  function isSupported(file) {
    return file && /\.(csv|xls|xlsx)$/i.test(file.name || '');
  }

  function setFile(input, file) {
    if (!isSupported(file) || typeof DataTransfer === 'undefined') return false;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  }

  document.querySelectorAll('[data-file-drop]').forEach(function (dropZone) {
    const input = dropZone.querySelector('input[type="file"][name="student_csv"]');
    const picker = dropZone.querySelector('.file-picker input[type="file"]');
    const name = dropZone.querySelector('[data-file-name]');
    if (!input || !picker) return;

    function updateName(file) {
      name.textContent = file ? file.name : 'Chưa chọn tệp';
      dropZone.classList.toggle('has-file', Boolean(file));
    }

    input.addEventListener('change', function () {
      updateName(input.files && input.files[0]);
    });
    picker.addEventListener('change', function () {
      const file = picker.files && picker.files[0];
      if (file && !setFile(input, file)) {
        updateName(null);
        window.alert('Chỉ nhận file .csv, .xls hoặc .xlsx.');
        picker.value = '';
      }
      picker.value = '';
    });

    ['dragenter', 'dragover'].forEach(function (eventName) {
      dropZone.addEventListener(eventName, function (event) {
        event.preventDefault();
        dropZone.classList.add('is-dragging');
      });
    });
    ['dragleave', 'dragend', 'drop'].forEach(function (eventName) {
      dropZone.addEventListener(eventName, function (event) {
        event.preventDefault();
        dropZone.classList.remove('is-dragging');
      });
    });
    dropZone.addEventListener('drop', function (event) {
      const file = event.dataTransfer && event.dataTransfer.files[0];
      if (!file || !setFile(input, file)) {
        window.alert('Chỉ nhận file .csv, .xls hoặc .xlsx.');
        return;
      }
      updateName(file);
    });
  });
}());
