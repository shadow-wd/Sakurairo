(function () {
  if (window.blogCustomGalleryLightbox) {
    window.blogCustomGalleryLightbox.init();
    return;
  }

  var activeController = null;
  var controllers = [];
  var scrollLock = null;

  function lockPage() {
    if (scrollLock) {
      return;
    }

    var body = document.body;
    var root = document.documentElement;
    scrollLock = {
      x: window.scrollX || window.pageXOffset || 0,
      y: window.scrollY || window.pageYOffset || 0,
      rootOverflow: root.style.overflow,
      bodyPosition: body.style.position,
      bodyTop: body.style.top,
      bodyLeft: body.style.left,
      bodyRight: body.style.right,
      bodyWidth: body.style.width,
      bodyOverflow: body.style.overflow
    };

    root.classList.add('blog-custom-gallery-lightbox-open');
    body.classList.add('blog-custom-gallery-lightbox-open');
    root.style.overflow = 'hidden';
    body.style.position = 'fixed';
    body.style.top = '-' + scrollLock.y + 'px';
    body.style.left = '-' + scrollLock.x + 'px';
    body.style.right = '0';
    body.style.width = '100%';
    body.style.overflow = 'hidden';
  }

  function unlockPage() {
    if (!scrollLock) {
      return;
    }

    var body = document.body;
    var root = document.documentElement;
    var position = scrollLock;
    scrollLock = null;

    root.classList.remove('blog-custom-gallery-lightbox-open');
    body.classList.remove('blog-custom-gallery-lightbox-open');
    root.style.overflow = position.rootOverflow;
    body.style.position = position.bodyPosition;
    body.style.top = position.bodyTop;
    body.style.left = position.bodyLeft;
    body.style.right = position.bodyRight;
    body.style.width = position.bodyWidth;
    body.style.overflow = position.bodyOverflow;
    window.scrollTo(position.x, position.y);
  }

  function cleanControllers() {
    controllers = controllers.filter(function (controller) {
      if (document.contains(controller.grid)) {
        return true;
      }
      if (controller.lightbox.parentNode) {
        controller.lightbox.parentNode.removeChild(controller.lightbox);
      }
      return false;
    });
  }

  function initGallery() {
    cleanControllers();
    document.querySelectorAll('.sakurairo-gallery-page.blog-custom-gallery-content').forEach(function (galleryPage) {
      galleryPage.querySelectorAll('[data-blog-custom-gallery-lightbox="fallback"]').forEach(function (grid) {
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
        var controller = null;

        lightbox.dataset.blogCustomGalleryDetached = 'true';
        document.body.appendChild(lightbox);

        function show(index) {
          currentIndex = (index + links.length) % links.length;
          var link = links[currentIndex];
          var thumbnail = link.querySelector('img');
          var captionText = (link.getAttribute('data-caption') || '').trim();
          image.src = link.href;
          image.alt = thumbnail ? thumbnail.alt : '';
          caption.textContent = captionText;
          caption.hidden = captionText === '';
        }

        function open(index) {
          if (activeController && activeController !== controller) {
            activeController.close(false);
          }
          lastFocus = document.activeElement;
          show(index);
          lockPage();
          lightbox.hidden = false;
          activeController = controller;
          closeButton.focus({ preventScroll: true });
        }

        function close(restoreFocus) {
          lightbox.hidden = true;
          image.removeAttribute('src');
          if (activeController === controller) {
            activeController = null;
            unlockPage();
          }
          if (restoreFocus !== false && lastFocus && document.contains(lastFocus)) {
            lastFocus.focus({ preventScroll: true });
          }
        }

        controller = {
          grid: grid,
          lightbox: lightbox,
          close: close,
          show: show,
          getIndex: function () { return currentIndex; }
        };
        controllers.push(controller);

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

  window.blogCustomGalleryLightbox = {
    init: initGallery,
    close: function () {
      if (activeController) {
        activeController.close(false);
      }
    }
  };

  document.addEventListener('DOMContentLoaded', initGallery);
  document.addEventListener('pjax:send', function () {
    if (activeController) {
      activeController.close(false);
    }
  });
  document.addEventListener('pjax:complete', function () {
    if (activeController) {
      activeController.close(false);
    }
    initGallery();
  });
})();
