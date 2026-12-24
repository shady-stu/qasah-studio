<?php

return [
    'errors' => [
        'validation' => 'Please correct the highlighted fields.',
        'bad_request' => 'The request is invalid.',
        'unauthenticated' => 'Please sign in to continue.',
        'forbidden' => 'You do not have permission to perform this action.',
        'not_found' => 'The requested resource was not found.',
        'method_not_allowed' => 'This request method is not supported.',
        'rate_limited' => 'Too many requests. Please try again later.',
        'csrf_mismatch' => 'Your session expired. Refresh the page and try again.',
        'unsupported_media_type' => 'The file type or request format is not supported.',
        'server_error' => 'An unexpected error occurred. Please try again.',
        'slot_unavailable' => 'Someone just booked this time. Please choose another slot.',
        'slot_not_bookable' => 'This time is not available for booking.',
        'invalid_status_transition' => 'The status cannot be changed this way.',
        'media_in_use' => 'This image cannot be deleted because it is currently in use.',
        'dependency_conflict' => 'This item cannot be changed because other records depend on it.',
        'system_page_protected' => 'Core system pages cannot be deleted.',
        'default_period_protected' => 'The default schedule period cannot be deleted or disabled.',
        'last_admin_protected' => 'The last active admin cannot be deactivated or deleted.',
        'self_action_not_allowed' => 'You cannot perform this action on your own account.',
        'generic' => 'The request could not be completed.',
    ],
    'auth' => [
        'failed' => 'These credentials do not match our records.',
        'success' => 'Signed in successfully.',
        'logged_out' => 'Signed out.',
        'unauthenticated' => 'Please sign in to continue.',
        'account_disabled' => 'This account is disabled. Contact an administrator.',
    ],
    'common' => [
        'created' => 'Created successfully.',
        'saved' => 'Saved successfully.',
        'updated' => 'Updated successfully.',
        'deleted' => 'Deleted successfully.',
        'not_found' => 'The requested resource was not found.',
    ],
    'booking' => [
        'created' => 'Your booking has been received. We will confirm it by phone or WhatsApp.',
        'not_found' => 'No booking was found with this reference.',
        'cancelled' => 'Booking cancelled and the slot released.',
        'confirmed' => 'Booking confirmed.',
        'completed' => 'Booking completed.',
        'status_updated' => 'Booking status updated.',
    ],
    'contact' => [
        'received' => 'We received your message. We will get back to you soon.',
    ],
    'reviews' => [
        'received' => 'Thanks! Your review was received and will be published after team moderation.',
        'moderated' => 'Review status updated.',
    ],
    'media' => [
        'uploaded' => 'Image uploaded successfully.',
        'deleted' => 'Image deleted.',
    ],
    'inquiry' => [
        'updated' => 'Inquiry updated.',
    ],
    'ai' => [
        'generated' => 'Suggestions generated. Review and edit them before saving — nothing is saved or published automatically.',
        'limit_exceeded' => 'You reached the AI assistant usage limit. Please try again later.',
        'generation_failed' => 'The AI assistant is temporarily unavailable. Try again or continue writing manually.',
        'refused' => 'A suggestion could not be generated for this request. Adjust your input and try again.',
        'not_configured' => 'The AI assistant is not configured on the server. Add a provider API key first.',
    ],
];
