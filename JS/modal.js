/*
 * modal.js
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Handles opening and closing modal popups
 *          on the Personal Task Tracker Dashboard.
 */

document.addEventListener('DOMContentLoaded', function() {
    // Add Task modal elements
    var addTaskModal = document.getElementById('add-task-modal');
    var openAddTask = document.getElementById('open-add-task');
    var closeAddTask = document.getElementById('close-add-task');

    // Change Password modal elements
    var changePasswordModal = document.getElementById('change-password-modal');
    var openChangePassword = document.getElementById('open-change-password');
    var closeChangePassword = document.getElementById('close-change-password');

    // Delete Account modal elements
    var deleteAccountModal = document.getElementById('delete-account-modal');
    var openDeleteAccount = document.getElementById('open-delete-account');
    var closeDeleteAccount = document.getElementById('close-delete-account');

    // Change Password iframe
    var changePasswordFrame = changePasswordModal.querySelector('.task-modal-frame');
    var changePasswordContent = changePasswordModal.querySelector('.modal-content');
    var passwordResizeObserver = null;

    // Delete Account iframe
    var deleteAccountFrame = deleteAccountModal.querySelector('.task-modal-frame');
    var deleteAccountResizeObserver = null;

    // Dynamically resize Change Password modal
    function resizeChangePasswordModal() {
        if (!changePasswordFrame || !changePasswordFrame.contentWindow) {
            return;
        }

        var iframeDocument = changePasswordFrame.contentWindow.document;
        var card = iframeDocument.querySelector('.task-form-card');

        if (!card) {
            return;
        }

        var contentHeight = Math.ceil(card.getBoundingClientRect().height + 5);

        changePasswordFrame.style.height = contentHeight + 'px';
    }

    // Dynamically resize Delete Account modal
    function resizeDeleteAccountModal() {
        if (!deleteAccountFrame || !deleteAccountFrame.contentWindow) {
            return;
        }

        var iframeDocument = deleteAccountFrame.contentWindow.document;
        var card = iframeDocument.querySelector('.task-form-card');

        if (!card) {
            return;
        }

        var contentHeight = Math.ceil(card.getBoundingClientRect().height + 5);

        deleteAccountFrame.style.height = contentHeight + 'px';
    }

    // Watch for changes to the form, including error messages
    changePasswordFrame.addEventListener('load', function() {

        if (passwordResizeObserver) {
            passwordResizeObserver.disconnect();
        }

        var iframeDocument = changePasswordFrame.contentWindow.document;
        var card = iframeDocument.querySelector('.task-form-card');

        if (!card) {
            return;
        }

        passwordResizeObserver = new ResizeObserver(function() {
            resizeChangePasswordModal();
        });

        passwordResizeObserver.observe(card);

        resizeChangePasswordModal();
    });

    // Watch for changes to the Delete Account form
    deleteAccountFrame.addEventListener('load', function() {

        if (deleteAccountResizeObserver) {
            deleteAccountResizeObserver.disconnect();
        }

        var iframeDocument = deleteAccountFrame.contentWindow.document;
        var card = iframeDocument.querySelector('.task-form-card');

        if (!card) {
            return;
        }

        deleteAccountResizeObserver = new ResizeObserver(function() {
            resizeDeleteAccountModal();
        });

        deleteAccountResizeObserver.observe(card);

        resizeDeleteAccountModal();
    });


    // Edit Task modal elements
    var editTaskModal = document.getElementById('edit-task-modal');
    var editTaskFrame = document.getElementById('edit-task-frame');
    var closeEditTask = document.getElementById('close-edit-task');
    var editButtons = document.querySelectorAll('.open-edit-task');

    // Open Add Task modal
    openAddTask.addEventListener('click', function(event) {
        event.preventDefault();
        addTaskModal.style.display = 'flex';
    });

    // Open Change Password modal
    openChangePassword.addEventListener('click', function(event) {
        event.preventDefault();
        changePasswordModal.style.display = 'flex';
    });

    // Open Delete Account modal
    openDeleteAccount.addEventListener('click', function(event) {
        event.preventDefault();
        deleteAccountModal.style.display = 'flex';
    });

    // Close Delete Account modal
    closeDeleteAccount.addEventListener('click', function() {
        deleteAccountModal.style.display = 'none';
    });

    // Close Change Password modal
    closeChangePassword.addEventListener('click', function() {
        changePasswordModal.style.display = 'none';
    });

    // Close Add Task modal
    closeAddTask.addEventListener('click', function() {
        addTaskModal.style.display = 'none';
    });

    // Open Edit Task modal
    editButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            var taskId = this.getAttribute('data-task-id');

            editTaskFrame.src = 'task_edit.php?id=' + taskId + '&modal=1';
            editTaskModal.style.display = 'flex';
        });
    });

    // Close Edit Task modal
    closeEditTask.addEventListener('click', function() {
        editTaskModal.style.display = 'none';
        editTaskFrame.src = '';
    });

    // Close either modal by clicking outside
    document.addEventListener('click', function(event) {
        if (event.target === addTaskModal) {
            addTaskModal.style.display = 'none';
        }

        if (event.target === editTaskModal) {
            editTaskModal.style.display = 'none';
            editTaskFrame.src = '';
        }

        if (event.target === changePasswordModal) {
            changePasswordModal.style.display = 'none';
        }

        if (event.target === deleteAccountModal) {
            deleteAccountModal.style.display = 'none';
        }

    });

    // Close either modal with Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            addTaskModal.style.display = 'none';
            editTaskModal.style.display = 'none';
            editTaskFrame.src = '';
            changePasswordModal.style.display = 'none';
            deleteAccountModal.style.display = 'none';
        }
    });
});