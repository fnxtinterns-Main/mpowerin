(() => {
  const carousel = document.querySelector('[data-home-banner]');
  if (!carousel) return;

  const slides = Array.from(carousel.querySelectorAll('[data-home-banner-slide]'));
  const previousButton = carousel.querySelector('[data-banner-previous]');
  const nextButton = carousel.querySelector('[data-banner-next]');
  const currentLabel = carousel.querySelector('[data-banner-current]');
  const liveStatus = carousel.querySelector('[data-banner-status]');

  if (slides.length < 2 || !previousButton || !nextButton || !currentLabel || !liveStatus) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let currentIndex = 0;
  let pointerIsOver = false;
  let focusIsWithin = false;
  let timer = null;

  const stopRotation = () => {
    if (timer !== null) {
      window.clearInterval(timer);
      timer = null;
    }
  };

  const updateRotation = () => {
    stopRotation();
    if (!reducedMotion.matches && !pointerIsOver && !focusIsWithin && !document.hidden) {
      timer = window.setInterval(() => showSlide(currentIndex + 1, false), 5000);
    }
  };

  const showSlide = (index, announce) => {
    currentIndex = (index + slides.length) % slides.length;

    slides.forEach((slide, slideIndex) => {
      const active = slideIndex === currentIndex;
      slide.classList.toggle('is-active', active);
      slide.setAttribute('aria-hidden', active ? 'false' : 'true');

      if (active) {
        const image = slide.querySelector('img[data-src]');
        if (image) {
          image.src = image.dataset.src;
          image.removeAttribute('data-src');
        }
      }
    });

    currentLabel.textContent = String(currentIndex + 1).padStart(2, '0');
    if (announce) liveStatus.textContent = `Slide ${currentIndex + 1} of ${slides.length}`;
    updateRotation();
  };

  previousButton.addEventListener('click', () => showSlide(currentIndex - 1, true));
  nextButton.addEventListener('click', () => showSlide(currentIndex + 1, true));
  carousel.addEventListener('mouseenter', () => {
    pointerIsOver = true;
    stopRotation();
  });
  carousel.addEventListener('mouseleave', () => {
    pointerIsOver = false;
    updateRotation();
  });
  carousel.addEventListener('focusin', () => {
    focusIsWithin = true;
    stopRotation();
  });
  carousel.addEventListener('focusout', event => {
    focusIsWithin = carousel.contains(event.relatedTarget);
    if (!focusIsWithin) updateRotation();
  });
  document.addEventListener('visibilitychange', updateRotation);

  if (typeof reducedMotion.addEventListener === 'function') {
    reducedMotion.addEventListener('change', updateRotation);
  }

  carousel.classList.add('is-enhanced');
  updateRotation();
})();
