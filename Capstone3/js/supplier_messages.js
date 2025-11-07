// Supplier Messages JavaScript - Uses common.js and message_utils.js utilities
document.addEventListener('DOMContentLoaded', function() {
    // Message selection is handled by message_utils.js
    initializeReplyFunctionality();
    initializeFormValidation();
    initializeDeliveryForm();
    initializeModalEnhancements();
    initializeEnhancedAnimations();
    
    const dashboardScript = document.createElement("script");
    dashboardScript.src = "js/dashboard.js";
    document.head.appendChild(dashboardScript);
});

// Initialize Reply Functionality
function initializeReplyFunctionality() {
    // Use shared utility from message_utils.js
    MessageUtils.initializeReplyButtons('receiver_id', 'message');
}

// Initialize Form Validation
function initializeFormValidation() {
    // Character counter is handled by message_utils.js
    MessageUtils.initializeCharacterCounter('message', 'charCount', 200);

    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!FormValidation.validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

// Initialize Delivery Form
function initializeDeliveryForm() {
    // This function will be called from the main page's JavaScript
    // to set up the delivery form functionality
    console.log('Delivery form functionality initialized');
}

// Initialize Modal Enhancements
function initializeModalEnhancements() {
    ModalUtils.initializeModalEnhancements();
    document.querySelectorAll('.modal').forEach(modal => {
        ModalUtils.clearFormOnModalHide(modal.id);
    });
}

// Initialize Enhanced Animations
function initializeEnhancedAnimations() {
    // Enhanced form animations
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
            }
        });
    });

    // Enhanced tab switching with animations
    const tabButtons = document.querySelectorAll('[data-bs-toggle="tab"]');
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = document.querySelector(this.getAttribute('data-bs-target'));
            if (targetTab) {
                targetTab.style.opacity = '0.5';
                targetTab.style.transform = 'translateY(10px)';
                setTimeout(() => {
                    targetTab.style.transition = 'all 0.3s ease';
                    targetTab.style.opacity = '1';
                    targetTab.style.transform = 'translateY(0)';
                }, 150);
            }
        });
    });

    // Use shared animation helpers
    AnimationHelpers.animateMessageItems('.message-item');
    AnimationHelpers.addMessageItemHover('.message-item');
    AnimationHelpers.addButtonHover('.btn');
    AnimationHelpers.addFormFieldFocus('.form-control, .form-select', 'rgba(78, 115, 223, 0.3)');
    AnimationHelpers.addReplyButtonEffects('.reply-btn');
    AnimationHelpers.addCheckboxSelection('.message-checkbox-input');
    AnimationHelpers.animateEmptyState('.empty-state');
    AnimationHelpers.addTransitionStyles();
}

// Export functions for global use
window.SupplierMessages = {
    showNotification: NotificationUtils.showNotification,
    setButtonLoading: ButtonUtils.setLoading,
    formatCurrency: FormatUtils.formatCurrency,
    formatNumber: FormatUtils.formatNumber,
    debounce: debounce,
    validateForm: FormValidation.validateForm,
    validateField: FormValidation.validateField
};

