<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Messages
    |--------------------------------------------------------------------------
    |
    | The following language lines are used throughout the application for
    | various messages that we need to display to the user.
    |
    */

    // Authentication Messages
    'auth' => [
        'logged_out' => 'Logged out successfully.',
        'login_successful' => 'Login successful.',
        'email_verified' => 'Email verified successfully.',
        'email_already_verified' => 'Email has already been verified.',
        'invalid_verification_link' => 'Invalid verification link.',
        'user_not_found' => 'User not found.',
        'verification_email_sent' => 'A verification email has been sent. Please check your email to verify and generate a new PIN.',
        'password_reset_link_sent' => 'A password reset link has been sent to your email address.',
        'password_reset_success' => 'Password has been reset successfully.',
        'verification_code_sent' => 'A verification code has been sent to your email address.',
        'validation_failed' => 'Validation failed.',
        'login_initiation_error' => 'An error occurred during login initiation.',
        'verification_error' => 'An error occurred during verification.',
        'verification_failed' => 'Verification failed.',
        'failed_to_create_subscription' => 'Failed to create subscription: :error',
    ],

    // User Messages
    'user' => [
        'not_found' => 'User not found.',
        'created' => 'User created successfully.',
        'updated' => 'User updated successfully.',
        'deleted' => 'User deleted successfully.',
        'failed_to_create' => 'Failed to create user.',
        'failed_to_update' => 'Failed to update user.',
        'failed_to_delete' => 'Failed to delete user.',
        'cannot_delete_own_account' => 'You cannot delete your own account.',
    ],

    // Category Messages
    'category' => [
        'not_found' => 'Category not found.',
        'created' => 'Category created successfully.',
        'updated' => 'Category updated successfully.',
        'deleted' => 'Category deleted successfully.',
    ],

    // Exam Messages
    'exam' => [
        'not_found' => 'Exam not found.',
        'created' => 'Exam created successfully.',
        'updated' => 'Exam updated successfully.',
        'deleted' => 'Exam deleted successfully.',
        'started' => 'Exam started successfully.',
        'finished' => 'Exam finished successfully.',
        'result_retrieved' => 'Exam result retrieved successfully.',
        'start_error' => 'An error occurred while starting the exam: :error',
        'finish_error' => 'An error occurred while finishing the exam: :error',
        'result_error' => 'An error occurred while retrieving the exam result: :error',
    ],

    // Exercise Messages
    'exercise' => [
        'started' => 'Exercise started successfully.',
        'start_error' => 'An error occurred while starting the exercise: :error',
    ],

    // Answer Messages
    'answer' => [
        'submitted' => 'Answer submitted successfully.',
        'retrieved' => 'Student answer retrieved successfully.',
        'submit_error' => 'An error occurred while submitting the answer: :error',
        'retrieve_error' => 'An error occurred while retrieving the student answer: :error',
    ],

    // Plan Messages
    'plan' => [
        'not_found' => 'Plan not found.',
    ],

    // Subscription Messages
    'subscription' => [
        'retrieved' => 'Subscription retrieved successfully.',
        'subscriptions_retrieved' => 'Subscriptions retrieved successfully.',
        'failed_to_retrieve' => 'Failed to retrieve subscription.',
        'failed_to_retrieve_subscriptions' => 'Failed to retrieve subscriptions.',
        'not_found' => 'Subscription not found.',
        'already_status' => 'Subscription is already :status.',
        'cancellation_initiated' => 'Subscription cancellation has been initiated. The status will be updated via webhook.',
        'failed_to_cancel' => 'Failed to cancel subscription.',
        'no_stripe_subscription' => 'Cannot cancel subscription: No active Stripe subscription found.',
        'stripe_cancel_failed' => 'Failed to cancel subscription on Stripe.',
        'no_active_subscription' => 'No active subscription found. Please subscribe to a plan first.',
        'b2b_plan_required' => 'Only B2B plan subscribers can invite students. Please upgrade to a B2B plan.',
    ],

    // Invoice Messages
    'invoice' => [
        'not_found' => 'Invoice not found.',
        'already_paid' => 'Invoice is already paid.',
        'payment_url_renewed' => 'Payment URL renewed successfully.',
        'failed_to_renew_payment_url' => 'Failed to renew payment URL.',
    ],

    // Payment Messages
    'payment' => [
        'intent_created' => 'Payment intent created successfully.',
        'failed_to_create_intent' => 'Failed to create payment intent.',
        'failed_to_get_details' => 'Failed to get payment details.',
        'failed_to_check_status' => 'Failed to check payment status.',
        'failed_to_get_history' => 'Failed to get payment history.',
    ],

    // Partner Student Messages
    'partner_student' => [
        'invitation_sent' => 'Invitation sent successfully.',
        'invitation_accepted' => 'Invitation accepted successfully.',
        'invitation_not_found' => 'Invitation not found.',
        'student_already_invited' => 'This student has already been invited or is active in your account.',
        'invitation_expired' => 'This invitation has expired. Please contact the partner for a new invitation.',
        'invitation_already_accepted' => 'This invitation has already been accepted.',
        'invitation_suspended' => 'This invitation has been suspended by the partner.',
        'partner_no_subscription' => 'Partner does not have an active subscription. Please contact the partner.',
        'no_available_slots' => 'No available slots. The partner has reached their student limit. Please contact the partner.',
        'no_slots_upgrade_needed' => 'No available slots. Please upgrade your subscription or release an existing slot.',
        'slot_released' => 'Student slot successfully released.',
        'slot_already_suspended' => 'This student slot is already suspended.',
        'cannot_suspend_yet' => 'Cannot suspend this student yet. You must wait :days more day(s).',
        'not_found' => 'Partner student relationship not found.',
        'not_authorized_to_release' => 'You are not authorized to release this student slot.',
        'student_not_associated' => 'Student not found or not associated with this partner.',
        'failed_to_send_invitation' => 'Failed to send invitation: :error',
        'failed_to_release_slot' => 'Failed to release student slot: :error',
        'failed_to_retrieve_performance' => 'Failed to retrieve student performance: :error',
        'failed_to_accept_invitation' => 'Failed to accept invitation: :error',
    ],

    // Profile Messages
    'profile' => [
        'updated' => 'Profile updated successfully.',
        'locale_updated' => 'Language updated successfully.',
        'failed_to_update' => 'Failed to update profile: :error',
        'failed_to_update_locale' => 'Failed to update language: :error',
        'partner_profile_not_found' => 'Partner profile not found. Please create a profile first.',
    ],

    // Dashboard Messages
    'dashboard' => [
        'failed_to_retrieve_statistics' => 'Failed to retrieve dashboard statistics: :error',
        'failed_to_retrieve_history' => 'Failed to retrieve partner history: :error',
        'progress_notification_updated' => 'Progress notification settings updated successfully.',
        'failed_to_update_progress_notification' => 'Failed to update progress notification settings: :error',
    ],

    // Import Messages
    'import' => [
        'no_data_found' => 'No data found in the file or invalid format.',
        'success' => ':message imported successfully.',
        'failed' => 'Import failed. Please check the errors.',
        'error' => 'Import failed: :error',
        'template_not_found' => 'Template file not found. Please contact the administrator.',
        'image_uploaded' => 'Image uploaded successfully.',
        'image_upload_failed' => 'Image upload failed: :error',
    ],

    // General Messages
    'unauthorized' => 'Unauthorized.',
    'validation_failed' => 'Validation failed.',

];