document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.student-autocomplete').forEach(function (container) {
    const input = container.querySelector('.student-autocomplete__input');
    const idField = container.querySelector('.student-autocomplete__id');
    const list = container.querySelector('.student-autocomplete__list');
    const endpoint = container.dataset.endpoint;
    let debounceTimer = null;
    let requestController = null;

    function options() {
      return Array.from(list.querySelectorAll('.student-autocomplete__option'));
    }

    function choose(option) {
      input.value = option.dataset.label;
      idField.value = option.dataset.id;
      input.setCustomValidity('');
      list.hidden = true;
    }

    function showEmptyMessage(message) {
      list.replaceChildren();
      const empty = document.createElement('div');
      empty.className = 'student-autocomplete__empty';
      empty.textContent = message;
      list.appendChild(empty);
      list.hidden = false;
    }

    function render(students) {
      list.replaceChildren();
      if (students.length === 0) {
        showEmptyMessage('Không tìm thấy sinh viên.');
        return;
      }

      students.forEach(function (student) {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'student-autocomplete__option';
        option.setAttribute('role', 'option');
        option.dataset.id = String(student.id);
        option.dataset.label = student.ma_sv + ' – ' + student.ho_ten;
        option.textContent = option.dataset.label + (student.ma_lop ? ' · ' + student.ma_lop : '');
        list.appendChild(option);
      });
      list.hidden = false;
    }

    function search(query) {
      requestController = new AbortController();
      const url = new URL(endpoint, window.location.href);
      url.searchParams.set('q', query);
      url.searchParams.set('limit', '20');

      fetch(url, {
        headers: { Accept: 'application/json' },
        signal: requestController.signal,
      }).then(function (response) {
        if (!response.ok) {
          throw new Error('Student search failed with HTTP ' + response.status);
        }
        return response.json();
      }).then(function (payload) {
        if (input.value.trim() !== query) return;
        if (!payload.success || !Array.isArray(payload.data)) {
          throw new Error('Student search returned an invalid response.');
        }
        render(payload.data);
      }).catch(function (error) {
        if (error.name === 'AbortError') return;
        console.error(error);
        if (input.value.trim() === query) {
          list.hidden = true;
          input.setCustomValidity('Không tải được gợi ý sinh viên. Vui lòng nhập lại từ khóa để thử lại.');
        }
      });
    }

    input.addEventListener('input', function () {
      const query = input.value.trim();
      idField.value = '';
      input.setCustomValidity('');
      list.hidden = true;
      window.clearTimeout(debounceTimer);
      if (requestController) requestController.abort();

      if (query === '') return;
      showEmptyMessage('Đang tìm sinh viên...');
      debounceTimer = window.setTimeout(function () {
        search(query);
      }, 250);
    });

    list.addEventListener('click', function (event) {
      const option = event.target.closest('.student-autocomplete__option');
      if (!option) return;
      choose(option);
    });

    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        list.hidden = true;
      } else if (event.key === 'ArrowDown' && !list.hidden) {
        event.preventDefault();
        const firstOption = options()[0];
        if (firstOption) firstOption.focus();
      }
    });

    list.addEventListener('keydown', function (event) {
      const currentOption = event.target.closest('.student-autocomplete__option');
      if (!currentOption) return;
      const availableOptions = options();
      const currentIndex = availableOptions.indexOf(currentOption);
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const direction = event.key === 'ArrowDown' ? 1 : -1;
        const nextOption = availableOptions[currentIndex + direction];
        if (nextOption) nextOption.focus();
        else if (direction < 0) input.focus();
      } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        choose(currentOption);
        input.focus();
      } else if (event.key === 'Escape') {
        list.hidden = true;
        input.focus();
      }
    });

    const form = input.closest('form');
    if (form) {
      form.addEventListener('submit', function (event) {
        if (!idField.value) {
          event.preventDefault();
          if (!input.validationMessage) {
            input.setCustomValidity('Hãy chọn một sinh viên từ danh sách gợi ý.');
          }
          input.reportValidity();
        }
      });
    }
  });
});
