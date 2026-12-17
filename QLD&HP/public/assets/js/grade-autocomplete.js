document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.student-autocomplete').forEach(function (container) {
    const input = container.querySelector('.student-autocomplete__input');
    const idField = container.querySelector('.student-autocomplete__id');
    const list = container.querySelector('.student-autocomplete__list');
    const options = Array.from(list.querySelectorAll('.student-autocomplete__option'));

    function filterOptions(clearSelection) {
      const query = input.value.trim().toLocaleLowerCase('vi');
      let matches = 0;
      options.forEach(function (option) {
        const visible = query !== '' && option.dataset.search.toLocaleLowerCase('vi').includes(query);
        option.hidden = !visible;
        if (visible) matches++;
      });
      list.hidden = matches === 0;
      if (clearSelection) {
        idField.value = '';
        input.setCustomValidity('');
      }
    }

    input.addEventListener('input', function () { filterOptions(true); });

    options.forEach(function (option) {
      option.addEventListener('mousedown', function (event) {
        event.preventDefault();
        input.value = option.textContent.trim();
        idField.value = option.dataset.id;
        input.setCustomValidity('');
        list.hidden = true;
      });
    });

    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        list.hidden = true;
      } else if (event.key === 'ArrowDown' && !list.hidden) {
        event.preventDefault();
        const firstOption = options.find(function (option) { return !option.hidden; });
        if (firstOption) firstOption.focus();
      }
    });

    options.forEach(function (option, index) {
      option.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
          event.preventDefault();
          const direction = event.key === 'ArrowDown' ? 1 : -1;
          let nextIndex = index + direction;
          while (nextIndex >= 0 && nextIndex < options.length && options[nextIndex].hidden) {
            nextIndex += direction;
          }
          if (options[nextIndex]) options[nextIndex].focus();
          else if (direction < 0) input.focus();
        } else if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          option.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
          input.focus();
        } else if (event.key === 'Escape') {
          list.hidden = true;
          input.focus();
        }
      });
    });

    input.closest('form').addEventListener('submit', function (event) {
      if (!idField.value) {
        event.preventDefault();
        input.setCustomValidity('Hãy chọn một sinh viên từ danh sách gợi ý.');
        input.reportValidity();
      }
    });
  });
});
