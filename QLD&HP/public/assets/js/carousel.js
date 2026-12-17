document.querySelectorAll('.app-logo, .login-logo').forEach(function (logo) {
  if (logo.dataset.carouselReady === 'true') return;

  const carousel = document.createElement('div');
  carousel.className = logo.classList.contains('login-logo') ? 'logo-carousel login-carousel' : 'logo-carousel';
  carousel.setAttribute('aria-label', 'Logo trường');

  for (let index = 0; index < 3; index++) {
    const slide = document.createElement('div');
    slide.className = 'logo-slide' + (index === 0 ? ' active' : '');

    const image = logo.cloneNode(true);
    image.dataset.carouselReady = 'true';
    slide.appendChild(image);
    carousel.appendChild(slide);
  }

  const dots = document.createElement('div');
  dots.className = 'carousel-dots';
  const slides = carousel.querySelectorAll('.logo-slide');

  function showSlide(index) {
    slides.forEach(function (slide, slideIndex) {
      slide.classList.toggle('active', slideIndex === index);
    });
    dots.querySelectorAll('.carousel-dot').forEach(function (dot, dotIndex) {
      dot.classList.toggle('active', dotIndex === index);
    });
  }

  slides.forEach(function (_, index) {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = 'carousel-dot' + (index === 0 ? ' active' : '');
    dot.setAttribute('aria-label', 'Hiển thị logo ' + (index + 1));
    dot.addEventListener('click', function () { showSlide(index); });
    dots.appendChild(dot);
  });

  carousel.appendChild(dots);
  logo.replaceWith(carousel);

  let current = 0;
  window.setInterval(function () {
    current = (current + 1) % slides.length;
    showSlide(current);
  }, 3500);
});
