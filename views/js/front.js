/* Botones de copiar en la confirmación del pedido - josra */
(function () {
  function fallbackCopy(text) {
    var area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    var ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (e) {
      ok = false;
    }
    document.body.removeChild(area);
    return ok;
  }

  function init() {
    var box = document.querySelector('.pwm-return');
    if (!box) {
      return;
    }
    box.classList.add('pwm-js');
    box.addEventListener('click', function (event) {
      var button = event.target.closest('.pwm-copy');
      if (!button || button.disabled) {
        return;
      }
      var text = button.getAttribute('data-pwm-copy');
      var label = button.textContent;
      var done = function () {
        button.disabled = true;
        button.textContent = button.getAttribute('data-pwm-copied');
        setTimeout(function () {
          button.textContent = label;
          button.disabled = false;
        }, 1500);
      };
      var fallback = function () {
        if (fallbackCopy(text)) {
          done();
        }
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, fallback);
      } else {
        fallback();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
