(function () {
  var activeController = null;

  function initGallery() {
    document.querySelectorAll('[data-blog-custom-gallery-lightbox="fallback"]').forEach(function (grid) {
      if (grid.dataset.galleryInitialized === 'true') {
        return;
      }

      var links = Array.prototype.slice.call(grid.querySelectorAll('[data-blog-custom-gallery-fallback]'));
      var lightbox = grid.parentElement.querySelector('.blog-custom-gallery-lightbox');
      if (!links.length || !lightbox) {
        return;
      }

      var image = lightbox.querySelector('img');
      var caption = lightbox.querySelector('figcaption');
      var closeButton = lightbox.querySelector('.blog-custom-gallery-lightbox-close');
      var previousButton = lightbox.querySelector('.blog-custom-gallery-lightbox-prev');
      var nextButton = lightbox.querySelector('.blog-custom-gallery-lightbox-next');
      var currentIndex = 0;
      var lastFocus = null;
      var touchStartX = 0;

      function show(index) {
        currentIndex = (index + links.length) % links.length;
        var link = links[currentIndex];
        var thumbnail = link.querySelector('img');
        image.src = link.href;
        image.alt = thumbnail ? thumbnail.alt : '';
        caption.textContent = link.getAttribute('aria-label') || '';
      }

      function open(index) {
        lastFocus = document.activeElement;
        show(index);
        lightbox.hidden = false;
        document.documentElement.classList.add('blog-custom-gallery-lightbox-open');
        activeController = { close: close, show: show, getIndex: function () { return currentIndex; } };
        closeButton.focus();
      }

      function close(restoreFocus) {
        lightbox.hidden = true;
        image.removeAttribute('src');
        document.documentElement.classList.remove('blog-custom-gallery-lightbox-open');
        activeController = null;
        if (restoreFocus !== false && lastFocus && document.contains(lastFocus)) {
          lastFocus.focus();
        }
      }

      links.forEach(function (link, index) {
        link.addEventListener('click', function (event) {
          event.preventDefault();
          open(index);
        });
      });

      closeButton.addEventListener('click', close);
      previousButton.addEventListener('click', function () { show(currentIndex - 1); });
      nextButton.addEventListener('click', function () { show(currentIndex + 1); });
      lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox) {
          close();
        }
      });
      lightbox.addEventListener('touchstart', function (event) {
        touchStartX = event.changedTouches[0].clientX;
      }, { passive: true });
      lightbox.addEventListener('touchend', function (event) {
        var distance = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(distance) > 45) {
          show(currentIndex + (distance < 0 ? 1 : -1));
        }
      }, { passive: true });
      grid.dataset.galleryInitialized = 'true';
    });
  }

  document.addEventListener('keydown', function (event) {
    if (!activeController) {
      return;
    }
    if (event.key === 'Escape') {
      activeController.close();
    } else if (event.key === 'ArrowLeft') {
      activeController.show(activeController.getIndex() - 1);
    } else if (event.key === 'ArrowRight') {
      activeController.show(activeController.getIndex() + 1);
    }
  });

  document.addEventListener('DOMContentLoaded', initGallery);
  document.addEventListener('pjax:complete', function () {
    if (activeController) {
      activeController.close(false);
    }
    initGallery();
  });
})();
