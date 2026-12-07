(() => {
  const carousel = document.querySelector('[data-home-banner]');
  if (!carousel) return;

  const slides = Array.from(carousel.querySelectorAll('[data-home-banner-slide]'));
  const previousButton = carousel.querySelector('[data-banner-previous]');
  const nextButton = carousel.querySelector('[data-banner-next]');
  const toggleButton = carousel.querySelector('[data-banner-toggle]');
  const currentLabel = carousel.querySelector('[data-banner-current]');
  const liveStatus = carousel.querySelector('[data-banner-status]');
  const pauseIcon = carousel.querySelector('[data-banner-pause-icon]');
  const playIcon = carousel.querySelector('[data-banner-play-icon]');
  const toggleLabel = carousel.querySelector('[data-banner-toggle-label]');

  if (slides.length < 2 || !previousButton || !nextButton || !toggleButton || !currentLabel || !liveStatus) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let currentIndex = 0;
  let manuallyPaused = reducedMotion.matches;
  let pointerIsOver = false;
  let timer = null;

  const stopRotation = () => {
    if (timer !== null) {
      window.clearInterval(timer);
      timer = null;
    }
  };

  const updateToggle = () => {
    const shouldPause = !manuallyPaused;
    toggleButton.setAttribute('aria-label', shouldPause ? 'Pause automatic banner rotation' : 'Play automatic banner rotation');
    toggleLabel.textContent = shouldPause ? 'Pause' : 'Play';
    pauseIcon.hidden = !shouldPause;
    playIcon.hidden = shouldPause;
  };

  const updateRotation = () => {
    stopRotation();
    if (!manuallyPaused && !pointerIsOver && !document.hidden) {
      timer = window.setInterval(() => showSlide(currentIndex + 1, false), 6000);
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
  toggleButton.addEventListener('click', () => {
    manuallyPaused = !manuallyPaused;
    updateToggle();
    updateRotation();
  });
  carousel.addEventListener('mouseenter', () => {
    pointerIsOver = true;
    stopRotation();
  });
  carousel.addEventListener('mouseleave', () => {
    pointerIsOver = false;
    updateRotation();
  });
  document.addEventListener('visibilitychange', updateRotation);

  if (typeof reducedMotion.addEventListener === 'function') {
    reducedMotion.addEventListener('change', event => {
      if (event.matches) manuallyPaused = true;
      updateToggle();
      updateRotation();
    });
  }

  carousel.classList.add('is-enhanced');
  updateToggle();
  updateRotation();
})();
