document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.hero-carousel').forEach(function (carousel) {
    const slides = Array.from(carousel.querySelectorAll('.hero-slide'));
    const dotsContainer = carousel.querySelector('.hero-dots');
    if (!slides.length || !dotsContainer) return;

    let current = slides.findIndex(function (slide) {
      return slide.classList.contains('active');
    });
    if (current < 0) current = 0;

    function show(index) {
      slides.forEach(function (slide, slideIndex) {
        slide.classList.toggle('active', slideIndex === index);
      });
      dotsContainer.querySelectorAll('.hero-dot').forEach(function (dot, dotIndex) {
        dot.classList.toggle('active', dotIndex === index);
      });
      current = index;
    }

    slides.forEach(function (_, index) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'hero-dot' + (index === current ? ' active' : '');
      dot.setAttribute('aria-label', 'Hiển thị nội dung tiêu đề ' + (index + 1));
      dot.addEventListener('click', function () { show(index); });
      dotsContainer.appendChild(dot);
    });

    window.setInterval(function () {
      show((current + 1) % slides.length);
    }, 4000);

    carousel.addEventListener('mouseenter', function () {
      carousel.dataset.hovered = 'true';
    });
  });
});
