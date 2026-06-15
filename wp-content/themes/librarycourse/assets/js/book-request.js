/**
 * Book Request page interactions
 * - AJAX "ủng hộ" (vote) on a request card
 * - Smooth scroll from hero CTA to the request form
 *
 * Expects a global `bookReqData` object localized via wp_localize_script:
 *   { ajaxUrl: '...', nonce: '...', loginUrl: '...' }
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    initVoteButtons();
    initSmoothAnchors();
  });

  function initVoteButtons() {
    var buttons = document.querySelectorAll('.bookreq-like[data-post-id]');

    buttons.forEach(function (button) {
      button.addEventListener('click', function () {
        if (button.disabled) {
          return;
        }

        if (!window.bookReqData || !window.bookReqData.isLoggedIn) {
          if (window.bookReqData && window.bookReqData.loginUrl) {
            window.location.href = window.bookReqData.loginUrl;
          }
          return;
        }

        var postId = button.getAttribute('data-post-id');
        button.disabled = true;
        button.classList.add('is-loading');

        var formData = new URLSearchParams();
        formData.append('action', 'bookreq_vote');
        formData.append('post_id', postId);
        formData.append('nonce', window.bookReqData.nonce);

        fetch(window.bookReqData.ajaxUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: formData.toString(),
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (data) {
            button.classList.remove('is-loading');

            if (data.success) {
              var countEl = button.querySelector('.like-count');
              if (countEl) {
                countEl.textContent = data.data.count;
              }
              button.classList.add('liked');
              button.setAttribute('title', 'Bạn đã ủng hộ đề xuất này');
            } else {
              button.disabled = false;
              if (data.data && data.data.message) {
                window.alert(data.data.message);
              }
            }
          })
          .catch(function () {
            button.disabled = false;
            button.classList.remove('is-loading');
            window.alert('Không thể kết nối tới máy chủ. Vui lòng thử lại.');
          });
      });
    });
  }

  function initSmoothAnchors() {
    var links = document.querySelectorAll('.bookreq-page a[href^="#"]');

    links.forEach(function (link) {
      link.addEventListener('click', function (event) {
        var targetId = link.getAttribute('href').slice(1);
        var target = document.getElementById(targetId);

        if (target) {
          event.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  }
})();