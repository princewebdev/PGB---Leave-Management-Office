
jQuery(document).ready(function($) {
    
    // Submit Leave Request Form
    $('#pgb-leave-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $('#submit-leave-btn');
        var $message = $('#pgb-message');
        
        // Validate dates
        var startDate = new Date($('#start_date').val());
        var endDate = new Date($('#end_date').val());
        
        if (endDate < startDate) {
            showMessage($message, 'error', 'End date must be after start date');
            return;
        }
        
        // Disable button and show loading
        $submitBtn.prop('disabled', true).addClass('loading');
        
        var formData = {
            action: 'pgb_submit_leave',
            nonce: pgbPortal.nonce,
            leave_type: $('#leave_type').val(),
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val(),
            reason: $('#reason').val()
        };
        
        $.ajax({
            url: pgbPortal.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showMessage($message, 'success', response.message);
                    $form[0].reset();
                    
                    // Redirect to My Leaves after 2 seconds
                    setTimeout(function() {
                        window.location.href = 'admin.php?page=pgb-portal';
                    }, 2000);
                } else {
                    showMessage($message, 'error', response.message);
                }
            },
            error: function(xhr, status, error) {
                showMessage($message, 'error', 'An error occurred. Please try again.');
                console.error('AJAX Error:', error);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).removeClass('loading');
            }
        });
    });
    
    // Show Full Reason
    $(document).on('click', '.pgb-show-full-reason', function(e) {
        e.preventDefault();
        var $button = $(this);
        var $fullReason = $button.siblings('.pgb-full-reason');
        
        if ($fullReason.is(':visible')) {
            $fullReason.slideUp();
            $button.text('Show more');
        } else {
            $fullReason.slideDown();
            $button.text('Show less');
        }
    });
    
    // Approve Leave Request
    $(document).on('click', '.pgb-approve-btn', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to approve this leave request?')) {
            return;
        }
        
        var $button = $(this);
        var requestId = $button.data('request-id');
        var $row = $button.closest('tr');
        
        $button.prop('disabled', true).addClass('loading');
        
        $.ajax({
            url: pgbPortal.ajaxUrl,
            type: 'POST',
            data: {
                action: 'pgb_approve_leave',
                nonce: pgbPortal.nonce,
                request_id: requestId
            },
            success: function(response) {
                if (response.success) {
                    showMessage($('#pgb-list-message'), 'success', response.message);
                    
                    // Update the row
                    $row.find('.pgb-status-badge')
                        .removeClass('pgb-status-pending')
                        .addClass('pgb-status-approved')
                        .text('Approved');
                    
                    // Remove action buttons
                    $row.find('.pgb-approve-btn, .pgb-reject-btn').remove();
                    $row.find('td:last').html('<span style="color: #999;">-</span>');
                    
                    // Scroll to message
                    $('html, body').animate({
                        scrollTop: $('#pgb-list-message').offset().top - 100
                    }, 500);
                } else {
                    showMessage($('#pgb-list-message'), 'error', response.message);
                }
            },
            error: function(xhr, status, error) {
                showMessage($('#pgb-list-message'), 'error', 'An error occurred. Please try again.');
                console.error('AJAX Error:', error);
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
            }
        });
    });
    
    // Reject Leave Request - Open Modal
    $(document).on('click', '.pgb-reject-btn', function(e) {
        e.preventDefault();
        
        var requestId = $(this).data('request-id');
        $('#reject-request-id').val(requestId);
        $('#pgb-reject-modal').fadeIn(200);
    });
    
    // Close Modal
    $('.pgb-modal-close, .pgb-modal-close-btn').on('click', function() {
        $('#pgb-reject-modal').fadeOut(200);
        $('#pgb-reject-form')[0].reset();
    });
    
    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if ($(e.target).is('#pgb-reject-modal')) {
            $('#pgb-reject-modal').fadeOut(200);
            $('#pgb-reject-form')[0].reset();
        }
    });
    
    // Submit Rejection Form
    $('#pgb-reject-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var requestId = $('#reject-request-id').val();
        var reason = $('#rejection-reason').val();
        var $row = $('tr[data-request-id="' + requestId + '"]');
        
        if (!reason.trim()) {
            alert('Please provide a reason for rejection');
            return;
        }
        
        $.ajax({
            url: pgbPortal.ajaxUrl,
            type: 'POST',
            data: {
                action: 'pgb_reject_leave',
                nonce: pgbPortal.nonce,
                request_id: requestId,
                reason: reason
            },
            success: function(response) {
                if (response.success) {
                    // Close modal
                    $('#pgb-reject-modal').fadeOut(200);
                    $form[0].reset();
                    
                    showMessage($('#pgb-list-message'), 'success', response.message);
                    
                    // Update the row
                    $row.find('.pgb-status-badge')
                        .removeClass('pgb-status-pending')
                        .addClass('pgb-status-rejected')
                        .text('Rejected');
                    
                    // Add rejection reason
                    var reasonHtml = '<br><small class="pgb-rejection-reason">Reason: ' + 
                                    escapeHtml(reason) + '</small>';
                    $row.find('.pgb-status-badge').after(reasonHtml);
                    
                    // Remove action buttons
                    $row.find('.pgb-approve-btn, .pgb-reject-btn').remove();
                    $row.find('td:last').html('<span style="color: #999;">-</span>');
                    
                    // Scroll to message
                    $('html, body').animate({
                        scrollTop: $('#pgb-list-message').offset().top - 100
                    }, 500);
                } else {
                    showMessage($('#pgb-list-message'), 'error', response.message);
                    $('#pgb-reject-modal').fadeOut(200);
                }
            },
            error: function(xhr, status, error) {
                showMessage($('#pgb-list-message'), 'error', 'An error occurred. Please try again.');
                $('#pgb-reject-modal').fadeOut(200);
                console.error('AJAX Error:', error);
            }
        });
    });
    
    // Helper function to show messages
    function showMessage($element, type, message) {
        $element
            .removeClass('success error')
            .addClass(type)
            .html(message)
            .slideDown()
            .delay(5000)
            .slideUp();
    }
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Auto-hide messages after 5 seconds
    if ($('#pgb-message:visible, #pgb-list-message:visible').length) {
        setTimeout(function() {
            $('#pgb-message, #pgb-list-message').slideUp();
        }, 5000);
    }
    
    // Set minimum date for date inputs to today
    var today = new Date().toISOString().split('T')[0];
    $('#start_date, #end_date').attr('min', today);
    
    // Update end date minimum when start date changes
    $('#start_date').on('change', function() {
        var startDate = $(this).val();
        $('#end_date').attr('min', startDate);
        
        // Clear end date if it's before the new start date
        var endDate = $('#end_date').val();
        if (endDate && endDate < startDate) {
            $('#end_date').val('');
        }
    });
});
