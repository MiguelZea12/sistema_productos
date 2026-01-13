// ==================== UTILIDADES GLOBALES ====================

class Toast {
    static show(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `alert alert-${type}`;
        toast.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 10000; min-width: 300px; animation: slideDown 0.3s ease;';
        
        const icon = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        }[type] || 'fa-info-circle';
        
        toast.innerHTML = `
            <i class="fas ${icon}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'fadeOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

class Loading {
    static show() {
        if (document.getElementById('loading-overlay')) return;
        
        const overlay = document.createElement('div');
        overlay.id = 'loading-overlay';
        overlay.className = 'loading-overlay';
        overlay.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(overlay);
    }
    
    static hide() {
        const overlay = document.getElementById('loading-overlay');
        if (overlay) overlay.remove();
    }
}

class Modal {
    constructor(options) {
        this.title = options.title || '';
        this.body = options.body || '';
        this.onConfirm = options.onConfirm || (() => {});
        this.confirmText = options.confirmText || 'Confirmar';
        this.cancelText = options.cancelText || 'Cancelar';
        this.showCancel = options.showCancel !== false;
        this.size = options.size || 'normal'; // 'normal' o 'large'
        
        this.create();
    }
    
    create() {
        this.overlay = document.createElement('div');
        this.overlay.className = 'modal-overlay';
        
        this.overlay.innerHTML = `
            <div class="modal ${this.size === 'large' ? 'large' : ''}">
                <div class="modal-header">
                    <h3 class="modal-title">${this.title}</h3>
                    <button class="btn btn-icon btn-secondary" onclick="this.closest('.modal-overlay').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    ${this.body}
                </div>
                <div class="modal-footer">
                    ${this.showCancel ? `<button class="btn btn-secondary" data-action="cancel">
                        ${this.cancelText}
                    </button>` : ''}
                    <button class="btn btn-primary" data-action="confirm">
                        ${this.confirmText}
                    </button>
                </div>
            </div>
        `;
        
        const cancelBtn = this.overlay.querySelector('[data-action="cancel"]');
        const confirmBtn = this.overlay.querySelector('[data-action="confirm"]');
        
        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => this.close());
        }
        
        confirmBtn.addEventListener('click', () => {
            this.onConfirm();
            this.close();
        });
        
        this.overlay.addEventListener('click', (e) => {
            if (e.target === this.overlay) this.close();
        });
        
        document.body.appendChild(this.overlay);
    }
    
    close() {
        this.overlay.remove();
    }
}

// ==================== API HELPER ====================

class API {
    static async post(url, data) {
        try {
            Loading.show();
            
            const formData = new URLSearchParams();
            Object.keys(data).forEach(key => {
                formData.append(key, data[key]);
            });
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData
            });
            
            const result = await response.json();
            Loading.hide();
            
            return result;
        } catch (error) {
            Loading.hide();
            Toast.show('Error de conexión: ' + error.message, 'error');
            return { success: false, message: error.message };
        }
    }
}

// ==================== VALIDACIÓN DE FORMULARIOS ====================

class FormValidator {
    static validate(form) {
        const inputs = form.querySelectorAll('[required]');
        let isValid = true;
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                input.style.borderColor = 'var(--danger)';
                
                setTimeout(() => {
                    input.style.borderColor = '';
                }, 2000);
            }
        });
        
        return isValid;
    }
}

// ==================== SIDEBAR TOGGLE (MOBILE) ====================
// El código del sidebar está en topbar.php para evitar duplicación

// ==================== ANIMACIÓN DE ENTRADA ====================

const observeElements = () => {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'slideUp 0.5s ease';
            }
        });
    });
    
    document.querySelectorAll('.card').forEach(card => {
        observer.observe(card);
    });
};

document.addEventListener('DOMContentLoaded', observeElements);

// ==================== KEYBOARD SHORTCUTS ====================

document.addEventListener('keydown', (e) => {
    // Ctrl/Cmd + K = Focus en búsqueda
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('input[type="text"]');
        if (searchInput) searchInput.focus();
    }
});
