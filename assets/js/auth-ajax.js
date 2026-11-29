/**
 * SKYWEB.AZ — Auth AJAX helper.
 *
 * Problem it fixes: a PHP warning/HTML page or a 403 response used to make
 * `response.json()` throw, and the UI showed the misleading
 * "Şəbəkə xətası" toast instead of the real server message.
 *
 * Now:
 *  - absolute endpoint URL (no relative-path surprises on mobile browsers),
 *  - explicit same-origin credentials (CSRF cookie is always sent),
 *  - 15s timeout with AbortController (mobile networks can hang),
 *  - non-JSON bodies are parsed as stripped text and surfaced,
 *  - HTTP errors keep the server's localized message.
 */
(function () {
  'use strict';

  function makeError(type, status, detail, json) {
    var err = new Error(type);
    err.authType = type;
    err.status = status || 0;
    err.detail = detail || '';
    err.json = json || null;
    return err;
  }

  function stripHtml(text) {
    return String(text || '')
      .replace(/<br\s*\/?>/gi, ' ')
      .replace(/<[^>]*>/g, ' ')
      .replace(/&nbsp;/g, ' ')
      .replace(/\s+/g, ' ')
      .trim()
      .slice(0, 240);
  }

  window.skyAuthPost = async function skyAuthPost(url, formData, timeoutMs) {
    var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var ms = Number(timeoutMs) > 0 ? Number(timeoutMs) : 15000;
    var timer = controller ? setTimeout(function () { controller.abort(); }, ms) : null;

    var response;
    var text;
    try {
      var options = {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      };
      if (controller) options.signal = controller.signal;
      response = await fetch(url, options);
      text = await response.text();
    } catch (err) {
      if (controller && err && err.name === 'AbortError') {
        throw makeError('NETWORK_TIMEOUT', 0, '');
      }
      throw makeError('NETWORK', 0, '');
    } finally {
      if (timer) clearTimeout(timer);
    }

    var json = null;
    try {
      json = JSON.parse(text);
    } catch (e) {
      // Server returned HTML / PHP warning / empty body instead of JSON.
      var detail = stripHtml(text);
      throw makeError('BAD_RESPONSE', response.status, detail || ('HTTP ' + response.status));
    }

    if (!response.ok) {
      var msg = (json && json.message) ? json.message : ('HTTP ' + response.status);
      throw makeError('HTTP_ERROR', response.status, msg, json);
    }
    return json;
  };

  /**
   * Error → user-facing message. Server messages are already localized.
   * Only genuine transport failures fall back to the network message.
   */
  window.skyAuthError = function skyAuthError(error, networkFallback) {
    if (error && error.json && error.json.message) return error.json.message;
    if (error && error.detail) return error.detail;
    return networkFallback || 'Şəbəkə xətası baş verdi. Yenidən cəhd edin.';
  };
})();
