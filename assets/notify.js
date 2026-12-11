/* Custom SweetAlert2 Wrapper — Dauroh Syaikh Dr. Amin Al Anshori
   Matches Tailwind stone/zinc + emerald-800 design system.
   Zero native window.alert / window.confirm usage.
*/
(function (global) {
  'use strict';

  // Inject clean custom styling for SweetAlert2 popups
  (function injectStyles() {
    if (document.getElementById('dauroh-swal-style')) return;
    const style = document.createElement('style');
    style.id = 'dauroh-swal-style';
    style.textContent = `
      .dauroh-swal-popup {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        border: 1px solid #e7e5e4 !important;
        border-radius: 14px !important;
        padding: 1.5rem 1.5rem 1.35rem !important;
        box-shadow: 0 18px 40px -12px rgba(24, 24, 27, 0.18) !important;
      }
      .dauroh-swal-title {
        font-size: 1.125rem !important;
        font-weight: 700 !important;
        color: #18181b !important;
        letter-spacing: -0.01em !important;
      }
      .dauroh-swal-html {
        font-size: 0.875rem !important;
        color: #52525b !important;
        line-height: 1.55 !important;
      }
      .dauroh-swal-confirm {
        background-color: #065f46 !important;
        color: #ffffff !important;
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        border-radius: 8px !important;
        padding: 0.625rem 1.25rem !important;
        min-height: 42px !important;
        box-shadow: none !important;
      }
      .dauroh-swal-confirm:hover {
        background-color: #064e3b !important;
      }
      .dauroh-swal-danger {
        background-color: #b91c1c !important;
        color: #ffffff !important;
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        border-radius: 8px !important;
        padding: 0.625rem 1.25rem !important;
        min-height: 42px !important;
        box-shadow: none !important;
      }
      .dauroh-swal-danger:hover {
        background-color: #991b1b !important;
      }
      .dauroh-swal-cancel {
        background-color: #ffffff !important;
        color: #3f3f46 !important;
        border: 1px solid #d6d3d1 !important;
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        border-radius: 8px !important;
        padding: 0.625rem 1.25rem !important;
        min-height: 42px !important;
        box-shadow: none !important;
      }
      .dauroh-swal-cancel:hover {
        background-color: #f5f5f4 !important;
      }
      .dauroh-swal-actions {
        gap: 0.5rem !important;
        margin-top: 1.25rem !important;
      }
      .dauroh-swal-toast {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        border: 1px solid #e7e5e4 !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 25px -5px rgba(24, 24, 27, 0.12) !important;
      }
    `;
    document.head.appendChild(style);
  })();

  const baseCustomClass = {
    popup: 'dauroh-swal-popup',
    title: 'dauroh-swal-title',
    htmlContainer: 'dauroh-swal-html',
    confirmButton: 'dauroh-swal-confirm',
    cancelButton: 'dauroh-swal-cancel',
    actions: 'dauroh-swal-actions',
  };

  function hasSwal() {
    return typeof global.Swal !== 'undefined' && typeof global.Swal.fire === 'function';
  }

  function success(title, text) {
    if (!hasSwal()) return Promise.resolve({ isConfirmed: true });
    return global.Swal.fire({
      icon: 'success',
      iconColor: '#065f46',
      title: title || 'Berhasil',
      text: text || '',
      confirmButtonText: 'Tutup',
      buttonsStyling: false,
      customClass: baseCustomClass,
    });
  }

  function error(title, text) {
    if (!hasSwal()) return Promise.resolve({ isConfirmed: true });
    return global.Swal.fire({
      icon: 'error',
      iconColor: '#b91c1c',
      title: title || 'Terjadi Kesalahan',
      text: text || '',
      confirmButtonText: 'Mengerti',
      buttonsStyling: false,
      customClass: baseCustomClass,
    });
  }

  function warning(title, text) {
    if (!hasSwal()) return Promise.resolve({ isConfirmed: true });
    return global.Swal.fire({
      icon: 'warning',
      iconColor: '#b45309',
      title: title || 'Perhatian',
      text: text || '',
      confirmButtonText: 'Baik',
      buttonsStyling: false,
      customClass: baseCustomClass,
    });
  }

  async function confirmDelete(options) {
    const opts = options || {};
    if (!hasSwal()) return false;
    const res = await global.Swal.fire({
      icon: 'warning',
      iconColor: '#b91c1c',
      title: opts.title || 'Hapus Data?',
      text: opts.text || 'Data yang dihapus tidak dapat dikembalikan.',
      showCancelButton: true,
      confirmButtonText: opts.confirmText || 'Ya, Hapus',
      cancelButtonText: opts.cancelText || 'Batal',
      reverseButtons: true,
      focusCancel: true,
      buttonsStyling: false,
      customClass: Object.assign({}, baseCustomClass, {
        confirmButton: 'dauroh-swal-danger',
      }),
    });
    return Boolean(res.isConfirmed);
  }

  async function confirmAction(options) {
    const opts = options || {};
    if (!hasSwal()) return false;
    const res = await global.Swal.fire({
      icon: opts.icon || 'question',
      iconColor: '#065f46',
      title: opts.title || 'Konfirmasi',
      text: opts.text || '',
      showCancelButton: true,
      confirmButtonText: opts.confirmText || 'Ya, Lanjutkan',
      cancelButtonText: opts.cancelText || 'Batal',
      reverseButtons: true,
      buttonsStyling: false,
      customClass: baseCustomClass,
    });
    return Boolean(res.isConfirmed);
  }

  function toast(icon, title) {
    if (!hasSwal()) return Promise.resolve();
    const colorMap = {
      success: '#065f46',
      error: '#b91c1c',
      warning: '#b45309',
      info: '#065f46',
    };
    return global.Swal.fire({
      toast: true,
      position: 'top-end',
      icon: icon || 'success',
      iconColor: colorMap[icon] || '#065f46',
      title: title || '',
      showConfirmButton: false,
      timer: 2600,
      timerProgressBar: true,
      customClass: {
        popup: 'dauroh-swal-toast',
      },
    });
  }

  global.DaurohAlert = {
    success,
    error,
    warning,
    confirmDelete,
    confirmAction,
    toast,
  };
})(window);
