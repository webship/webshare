/**
 * @file
 * Webshare: copy link, More button, Share button menu and the native share.
 *
 * Feature detection only, never the user agent. When the browser can share
 * the URL (navigator.canShare), the bar gets webshare--can-share: on phones it
 * shows the Share button first with the few platforms of mobile_platforms.
 */
((Drupal, once) => {
  /**
   * The narrow-screen media query of a bar, from its breakpoint.
   *
   * @param {HTMLElement} bar
   *   The share bar.
   *
   * @return {MediaQueryList}
   *   The query; the floating bar default is 992 px.
   */
  function narrowQuery(bar) {
    const breakpoint = Number(bar.dataset.webshareBreakpoint) || 992;
    return window.matchMedia(`(max-width: ${breakpoint - 0.02}px)`);
  }

  /**
   * Copies text to the clipboard.
   *
   * @param {string} text
   *   The text to copy.
   *
   * @return {Promise<boolean>}
   *   Whether the text was copied.
   */
  async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(text);
        return true;
      } catch (e) {
        // Fall through to the legacy way.
      }
    }
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    let copied = false;
    try {
      copied = document.execCommand('copy');
    } catch (e) {
      copied = false;
    }
    document.body.removeChild(textarea);
    return copied;
  }

  /**
   * Shows and announces a short message.
   *
   * @param {HTMLElement} bar
   *   The share bar.
   * @param {string} message
   *   The message.
   */
  function announce(bar, message) {
    const status = bar.querySelector('[data-webshare-status]');
    if (!status) {
      return;
    }
    status.textContent = message;
    clearTimeout(status.webshareTimer);
    status.webshareTimer = setTimeout(() => {
      status.textContent = '';
    }, 2500);
  }

  /**
   * Whether the browser can share this URL with the native share sheet.
   *
   * @param {string} url
   *   The URL.
   *
   * @return {boolean}
   *   TRUE when navigator.share can take it.
   */
  function canShare(url) {
    try {
      return (
        typeof navigator.share === 'function' &&
        typeof navigator.canShare === 'function' &&
        navigator.canShare({ url })
      );
    } catch (e) {
      return false;
    }
  }

  /**
   * Opens the native share sheet. Closing it is not an error.
   *
   * @param {HTMLElement} bar
   *   The share bar.
   */
  async function nativeShare(bar) {
    const data = { url: bar.dataset.webshareUrl || window.location.href };
    const title = bar.dataset.webshareTitle || document.title;
    if (title) {
      data.title = title;
    }
    if (bar.dataset.webshareText) {
      data.text = bar.dataset.webshareText;
    }
    try {
      await navigator.share(data);
    } catch (e) {
      // AbortError: the visitor closed the share sheet.
    }
  }

  /**
   * Opens or closes the menu of a Share button.
   *
   * @param {HTMLElement} bar
   *   The share bar.
   * @param {boolean} open
   *   Whether to open it.
   * @param {boolean} focusToggle
   *   Whether to move the focus back to the Share button.
   */
  function setMenu(bar, open, focusToggle) {
    const toggle = bar.querySelector('.webshare__toggle');
    const panel = bar.querySelector('.webshare__panel');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    bar.classList.remove('webshare--up');
    if (open) {
      // Open upwards when the menu does not fit below the button.
      const room = toggle.getBoundingClientRect();
      const { height } = panel.getBoundingClientRect();
      if (room.bottom + height > window.innerHeight && room.top > height) {
        bar.classList.add('webshare--up');
      }
      const first = panel.querySelector(
        '.webshare__item:not([hidden]) .webshare__button',
      );
      if (first) {
        first.focus();
      }
    } else if (focusToggle) {
      toggle.focus();
    }
  }

  /**
   * Copies the link when the copy button is pressed.
   *
   * @param {HTMLElement} bar
   *   The share bar.
   * @param {HTMLElement} button
   *   The copy button.
   * @param {string} url
   *   The URL of the page.
   */
  function bindCopy(bar, button, url) {
    button.addEventListener('click', async (event) => {
      event.preventDefault();
      if (await copyText(button.dataset.clipboard || url)) {
        announce(bar, Drupal.t('Copied'));
      }
    });
  }

  /**
   * Opens a share link in a small window, when the browser allows it.
   *
   * @param {HTMLAnchorElement} link
   *   The share link.
   */
  function bindPopup(link) {
    link.addEventListener('click', (event) => {
      const popup = window.open(
        link.href,
        'webshare',
        'popup,width=600,height=540',
      );
      if (popup) {
        popup.opener = null;
        event.preventDefault();
      }
    });
  }

  Drupal.behaviors.webshare = {
    attach(context) {
      once('webshare', '.webshare-block', context).forEach((bar) => {
        bar.classList.add('webshare--js');
        const url = bar.dataset.webshareUrl || window.location.href;
        const sharing = canShare(url);
        const narrow = narrowQuery(bar);

        if (sharing) {
          bar.classList.add('webshare--can-share');
          const native = bar.querySelector('.webshare-native');
          if (native) {
            native.hidden = false;
            native
              .querySelector('button')
              .addEventListener('click', () => nativeShare(bar));
          }
        }

        bar
          .querySelectorAll('.webshare-copy-url')
          .forEach((button) => bindCopy(bar, button, url));

        // Links set to open in a small window; when the browser blocks it,
        // the link opens as usual.
        bar.querySelectorAll('a[data-webshare-popup]').forEach(bindPopup);

        // The More button shows the platforms behind it.
        const more = bar.querySelector('.webshare__more');
        const moreList = bar.querySelector('.webshare__list--more');
        if (more && moreList) {
          // Closed in the markup already; these keep older markup working.
          more.closest('.webshare__item').hidden = false;
          moreList.hidden = true;
          more.addEventListener('click', () => {
            const open = more.getAttribute('aria-expanded') !== 'true';
            more.setAttribute('aria-expanded', open ? 'true' : 'false');
            moreList.hidden = !open;
            bar.classList.toggle('webshare--more-open', open);
          });
        }

        // The round Share button of the floating bar on narrow screens opens
        // the share sheet when the browser can share, otherwise the links.
        const fab = bar.querySelector('.webshare__fab');
        if (fab) {
          fab.addEventListener('click', () => {
            if (sharing) {
              nativeShare(bar);
              return;
            }
            const open = !bar.classList.contains('webshare--open');
            bar.classList.toggle('webshare--open', open);
            fab.setAttribute('aria-expanded', open ? 'true' : 'false');
          });
          bar.addEventListener('keydown', (event) => {
            if (
              event.key === 'Escape' &&
              bar.classList.contains('webshare--open')
            ) {
              bar.classList.remove('webshare--open');
              fab.setAttribute('aria-expanded', 'false');
              fab.focus();
            }
          });
        }

        // The Share button opens the share sheet on phones that can share,
        // otherwise its menu.
        const toggle = bar.querySelector('.webshare__toggle');
        if (toggle) {
          setMenu(bar, false, false);
          toggle.addEventListener('click', () => {
            if (sharing && narrow.matches) {
              nativeShare(bar);
              return;
            }
            setMenu(
              bar,
              toggle.getAttribute('aria-expanded') !== 'true',
              false,
            );
          });
          bar.addEventListener('keydown', (event) => {
            if (
              event.key === 'Escape' &&
              toggle.getAttribute('aria-expanded') === 'true'
            ) {
              setMenu(bar, false, true);
            }
          });
          document.addEventListener('click', (event) => {
            if (
              !bar.contains(event.target) &&
              toggle.getAttribute('aria-expanded') === 'true'
            ) {
              setMenu(bar, false, false);
            }
          });
        }
      });
    },
  };
})(Drupal, once);
