/**
 * Shared Message Utilities
 * Eliminates duplication between supplier_messages.js and supply_chain.js
 */

const MessageUtils = {
    /**
     * Initialize message selection functionality
     */
    initializeMessageSelection: function() {
        let selectionMode = false;

        window.toggleMessageSelection = function() {
            selectionMode = !selectionMode;
            const checkboxes = document.querySelectorAll('.message-checkbox');
            const selectBtn = document.getElementById('selectMessagesBtn');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            const messageList = document.querySelector('.message-list');
            
            if (selectionMode) {
                checkboxes.forEach(checkbox => checkbox.style.display = 'block');
                if (selectBtn) {
                    selectBtn.innerHTML = '<i class="bi bi-x-square"></i> Cancel Selection';
                    selectBtn.className = 'btn btn-secondary btn-sm';
                }
                if (messageList) {
                    messageList.classList.add('selection-mode-active');
                }
            } else {
                checkboxes.forEach(checkbox => {
                    checkbox.style.display = 'none';
                    const input = checkbox.querySelector('input');
                    if (input) input.checked = false;
                });
                if (selectBtn) {
                    selectBtn.innerHTML = '<i class="bi bi-check-square"></i> Select Messages';
                    selectBtn.className = 'btn btn-warning btn-sm';
                }
                if (deleteSelectedBtn) {
                    deleteSelectedBtn.style.display = 'none';
                }
                if (messageList) {
                    messageList.classList.remove('selection-mode-active');
                }
            }
            MessageUtils.updateDeleteButton();
        };

        MessageUtils.updateDeleteButton();

        // Add event listeners to checkboxes
        document.querySelectorAll('.message-checkbox-input').forEach(checkbox => {
            checkbox.addEventListener('change', MessageUtils.updateDeleteButton);
        });

        // Update delete selected modal when opened
        const deleteSelectedModal = document.getElementById('deleteSelectedModal');
        if (deleteSelectedModal) {
            deleteSelectedModal.addEventListener('show.bs.modal', function () {
                const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
                const selectedCount = document.getElementById('selectedCount');
                const selectedMessagesInputs = document.getElementById('selectedMessagesInputs');
                
                if (selectedCount) selectedCount.textContent = checkedBoxes.length;
                
                if (selectedMessagesInputs) {
                    selectedMessagesInputs.innerHTML = '';
                    
                    checkedBoxes.forEach(checkbox => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'selected_messages[]';
                        input.value = checkbox.value;
                        selectedMessagesInputs.appendChild(input);
                    });
                }
            });
        }
    },

    /**
     * Update delete button visibility based on selected messages
     */
    updateDeleteButton: function() {
        const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
        const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
        const selectedCount = document.getElementById('selectedCount');
        
        if (checkedBoxes.length > 0) {
            if (deleteSelectedBtn) deleteSelectedBtn.style.display = 'inline-block';
            if (selectedCount) selectedCount.textContent = checkedBoxes.length;
        } else {
            if (deleteSelectedBtn) deleteSelectedBtn.style.display = 'none';
        }
    },

    /**
     * Initialize character counter for textarea
     * @param {string} textareaId Textarea element ID
     * @param {string} counterId Counter element ID
     * @param {number} maxLength Maximum length
     */
    initializeCharacterCounter: function(textareaId, counterId, maxLength = 200) {
        const textarea = document.getElementById(textareaId);
        const counter = document.getElementById(counterId);
        
        if (textarea && counter) {
            textarea.addEventListener('input', function() {
                const currentLength = this.value.length;
                counter.textContent = currentLength;
                counter.style.color = currentLength > (maxLength * 0.9) ? '#e74a3b' : 
                                     (currentLength > (maxLength * 0.75) ? '#f6c23e' : '#1cc88a');
            });
        }
    },

    /**
     * Initialize reply button functionality
     * @param {string} receiverSelectId Receiver select element ID
     * @param {string} messageTextareaId Message textarea element ID
     */
    initializeReplyButtons: function(receiverSelectId, messageTextareaId) {
        const replyButtons = document.querySelectorAll('.reply-btn');
        const receiverSelect = document.getElementById(receiverSelectId);
        const messageTextarea = document.getElementById(messageTextareaId);

        replyButtons.forEach(button => {
            button.addEventListener('click', function () {
                const senderId = this.getAttribute('data-sender-id') || this.getAttribute('data-supplier-id');

                if (receiverSelect && senderId) {
                    receiverSelect.value = senderId;
                }

                if (messageTextarea) {
                    messageTextarea.value = '';
                    messageTextarea.focus();
                }
            });
        });
    }
};

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MessageUtils;
}

