/**
 * Pusat Pelayanan Pengaduan Sosial - JavaScript
 */

// Utility Functions
const App = {
  // Show loading spinner
  showLoading: function (message = "Memuat...") {
    const overlay = document.createElement("div");
    overlay.className = "loading-overlay";
    overlay.innerHTML = `
            <div class="loading-content">
                <div class="spinner"></div>
                <p>${message}</p>
            </div>
        `;
    document.body.appendChild(overlay);
    return overlay;
  },

  // Hide loading spinner
  hideLoading: function (overlay) {
    if (overlay && overlay.parentNode) {
      overlay.parentNode.removeChild(overlay);
    }
  },

  // Show toast notification
  showToast: function (message, type = "info") {
    const toast = document.createElement("div");
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
            <div class="toast-icon">${this.getToastIcon(type)}</div>
            <div class="toast-message">${message}</div>
            <button class="toast-close" onclick="this.parentElement.remove()">×</button>
        `;

    // Add styles if not exist
    if (!document.getElementById("toast-styles")) {
      const styles = document.createElement("style");
      styles.id = "toast-styles";
      styles.textContent = `
                .loading-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0,0,0,0.7);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                }
                .loading-content {
                    background: white;
                    padding: 40px;
                    border-radius: 16px;
                    text-align: center;
                }
                .spinner {
                    width: 50px;
                    height: 50px;
                    border: 4px solid #E0E0E0;
                    border-top-color: #FBC02D;
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                    margin: 0 auto 20px;
                }
                @keyframes spin {
                    to { transform: rotate(360deg); }
                }
                .toast {
                    position: fixed;
                    top: 100px;
                    right: 30px;
                    background: white;
                    padding: 16px 20px;
                    border-radius: 10px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    z-index: 9999;
                    animation: slideIn 0.3s ease;
                    min-width: 300px;
                }
                .toast.success { border-left: 4px solid #FBC02D; }
                .toast.error { border-left: 4px solid #D32F2F; }
                .toast.warning { border-left: 4px solid #F57C00; }
                .toast.info { border-left: 4px solid #0288D1; }
                .toast-icon { font-size: 24px; }
                .toast-message { flex: 1; }
                .toast-close {
                    background: none;
                    border: none;
                    font-size: 20px;
                    cursor: pointer;
                    color: #9E9E9E;
                }
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
      document.head.appendChild(styles);
    }

    document.body.appendChild(toast);

    // Auto remove after 5 seconds
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 5000);
  },

  getToastIcon: function (type) {
    const icons = {
      success: "✓",
      error: "✕",
      warning: "⚠",
      info: "ℹ",
    };
    return icons[type] || icons.info;
  },

  // Show modal
  showModal: function (modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add("active");
      document.body.style.overflow = "hidden";
    }
  },

  // Hide modal
  hideModal: function (modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.remove("active");
      document.body.style.overflow = "";
    }
  },

  // Format date
  formatDate: function (dateString) {
    const options = {
      year: "numeric",
      month: "long",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    };
    return new Date(dateString).toLocaleDateString("id-ID", options);
  },

  // Format status
  formatStatus: function (status) {
    const statusMap = {
      diterima: { text: "Diterima", class: "diterima" },
      diproses: { text: "Diproses", class: "diproses" },
      diteruskan: { text: "Diteruskan", class: "diteruskan" },
      selesai: { text: "Selesai", class: "selesai" },
    };
    return statusMap[status] || { text: status, class: "" };
  },

  // Validate form
  validateForm: function (form) {
    let isValid = true;
    const inputs = form.querySelectorAll("input, select, textarea");

    inputs.forEach((input) => {
      if (input.required && !input.value.trim()) {
        isValid = false;
        input.style.borderColor = "#D32F2F";
      } else {
        input.style.borderColor = "#E0E0E0";
      }
    });

    return isValid;
  },

  // AJAX request
  ajax: function (options) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open(options.method || "GET", options.url);
      xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

      xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
          try {
            const response = JSON.parse(xhr.responseText);
            resolve(response);
          } catch (e) {
            resolve(xhr.responseText);
          }
        } else {
          reject(new Error(`HTTP Error: ${xhr.status}`));
        }
      };

      xhr.onerror = function () {
        reject(new Error("Network Error"));
      };

      if (options.data) {
        xhr.send(options.data);
      } else {
        xhr.send();
      }
    });
  },
};

// Mobile Menu Toggle
document.addEventListener("DOMContentLoaded", function () {
  const mobileMenuBtn = document.querySelector(".mobile-menu-btn");
  const sidebar = document.querySelector(".sidebar");

  if (mobileMenuBtn && sidebar) {
    mobileMenuBtn.addEventListener("click", function () {
      sidebar.classList.toggle("active");
    });
  }

  // Close modal when clicking overlay
  document.querySelectorAll(".modal-overlay").forEach((overlay) => {
    overlay.addEventListener("click", function (e) {
      if (e.target === this) {
        this.classList.remove("active");
        document.body.style.overflow = "";
      }
    });
  });

  // Close modal on Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal-overlay.active").forEach((modal) => {
        modal.classList.remove("active");
      });
      document.body.style.overflow = "";
    }
  });

  // Smooth scroll for anchor links
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      const targetId = this.getAttribute("href");
      if (targetId !== "#") {
        e.preventDefault();
        const target = document.querySelector(targetId);
        if (target) {
          target.scrollIntoView({
            behavior: "smooth",
            block: "start",
          });
        }
      }
    });
  });

  // Animate elements on scroll
  const observerOptions = {
    threshold: 0.1,
    rootMargin: "0px 0px -50px 0px",
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("animate-in");
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  document.querySelectorAll(".about-card, .role-card, .service-card, .flow-step").forEach((el) => {
    el.style.opacity = "0";
    el.style.transform = "translateY(20px)";
    el.style.transition = "all 0.6s ease";
    observer.observe(el);
  });

  // Add animation styles
  const animationStyles = document.createElement("style");
  animationStyles.textContent = `
        .animate-in {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
    `;
  document.head.appendChild(animationStyles);
});

// Form validation enhancements
document.addEventListener("DOMContentLoaded", function () {
  const forms = document.querySelectorAll("form");

  forms.forEach((form) => {
    const inputs = form.querySelectorAll("input, select, textarea");

    inputs.forEach((input) => {
      input.addEventListener("blur", function () {
        if (this.required && !this.value.trim()) {
          this.style.borderColor = "#D32F2F";
          this.classList.add("error");
        } else {
          this.style.borderColor = "#E0E0E0";
          this.classList.remove("error");
        }
      });

      input.addEventListener("focus", function () {
        this.style.borderColor = "#FBC02D";
      });
    });

    form.addEventListener("submit", function (e) {
      if (!App.validateForm(this)) {
        e.preventDefault();
        App.showToast("Mohon lengkapi semua field yang diperlukan", "error");
      }
    });
  });
});

// Complaint status color coding
function getStatusColor(status) {
  const colors = {
    diterima: "#1565C0",
    diproses: "#E65100",
    diteruskan: "#C2185B",
    selesai: "#FBC02D",
  };
  return colors[status] || "#757575";
}

// Generate random ID
function generateId(length = 8) {
  const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
  let result = "";
  for (let i = 0; i < length; i++) {
    result += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return result;
}

// Export data to CSV
function exportToCSV(data, filename) {
  const headers = Object.keys(data[0]);
  const csvContent = [headers.join(","), ...data.map((row) => headers.map((header) => `"${row[header] || ""}"`).join(","))].join("\n");

  const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
  const link = document.createElement("a");
  link.href = URL.createObjectURL(blob);
  link.download = filename;
  link.click();
}

// Print functionality
function printElement(elementId) {
  const element = document.getElementById(elementId);
  if (element) {
    const printWindow = window.open("", "_blank");
    printWindow.document.write(`
            <html>
            <head>
                <title>Cetak Dokumen</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    @media print {
                        body { -webkit-print-color-adjust: exact; }
                    }
                </style>
            </head>
            <body>
                ${element.innerHTML}
            </body>
            </html>
        `);
    printWindow.document.close();
    printWindow.print();
  }
}
