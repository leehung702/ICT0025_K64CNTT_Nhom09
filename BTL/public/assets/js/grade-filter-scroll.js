document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('grade-filter-form');
  const results = document.getElementById('danh-sach-diem');
  if (!form || !results) return;

  form.addEventListener('submit', function () {
    sessionStorage.setItem('grade-filter-submitted', '1');
  });

  const params = new URLSearchParams(window.location.search);
  const hasFilter = ['q', 'hp', 'lop', 'tt', 'hk', 'nh'].some(function (key) {
    return params.get(key) !== null && params.get(key) !== '';
  });
  const submitted = sessionStorage.getItem('grade-filter-submitted') === '1';

  if (hasFilter || submitted) {
    sessionStorage.removeItem('grade-filter-submitted');
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        const top = results.getBoundingClientRect().top + window.pageYOffset - 16;
        window.scrollTo({ top: top, behavior: 'auto' });
      });
    });
  }
});
