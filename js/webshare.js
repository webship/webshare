/**
 * @file
 * Webshare: copy-link button and the native "Share…" button.
 */
((Drupal, once) => {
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
   * Tells sighted and screen reader users the link was copied.
   *
   * @param {HTMLElement} button
   *   The copy button.
   */
  function announceCopied(button) {
    const bar = button.closest('.webshare-block');
    const status = bar ? bar.querySelector('[data-webshare-status]') : null;
    if (status) {
      status.textContent = Drupal.t('Link copied');
    }
    button.classList.add('webshare--copied');
    button.addEventListener(
      'blur',
      () => {
        button.classList.remove('webshare--copied');
        if (status) {
          status.textContent = '';
        }
      },
      { once: true },
    );
  }

  Drupal.behaviors.webshare = {
    attach(context) {
      once('webshare-copy-url', '.webshare-copy-url', context).forEach(
        (button) => {
          button.addEventListener('click', async (event) => {
            event.preventDefault();
            const url = button.dataset.clipboard || window.location.href;
            if (await copyText(url)) {
              announceCopied(button);
            }
          });
        },
      );

      // The native share button shows only where the browser can share.
      if (typeof navigator.share !== 'function') {
        return;
      }
      once('webshare-native', '.webshare-native', context).forEach((item) => {
        const bar = item.closest('.webshare-block');
        const button = item.querySelector('button');
        item.hidden = false;
        button.addEventListener('click', async () => {
          const data = {
            url: (bar && bar.dataset.webshareUrl) || window.location.href,
          };
          const title = (bar && bar.dataset.webshareTitle) || document.title;
          if (title) {
            data.title = title;
          }
          try {
            await navigator.share(data);
          } catch (e) {
            // Closing the share sheet is not an error.
          }
        });
      });
    },
  };
})(Drupal, once);
