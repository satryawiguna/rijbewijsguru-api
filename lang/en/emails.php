<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used in email templates.
    |
    */

    // Email Subjects
    'subjects' => [
        'pin_code' => 'Your PIN Code',
        'two_factor' => 'Your Two-Factor Authentication Code - Rijbewijs Guru',
        'invite_student' => 'You\'re invited to start with Rijbewijs Guru! 🚗',
        'welcome' => 'Welcome to Rijbewijs Guru - Your Account is Ready! 🚗',
        'password_changed' => 'Your password has been changed - Rijbewijs Guru',
        'forgot_password_verification' => 'Verify your email for PIN Reset - Rijbewijs Guru',
        'exam_reminder' => 'Your CBR Theory Exam is Coming! 📚 :days days left',
        'slot_released' => 'Your access to Rijbewijs Guru has ended',
        'invitation_reminder' => 'Reminder: Your invitation to Rijbewijs Guru is expiring soon! 🚗',
        'partner_invitation_reminder' => 'Student reminded about pending invitation',
        'custom_subscription_submitted' => 'Custom Subscription Request Submitted',
        'custom_subscription_received' => 'New Custom Subscription Request - :code',
        'custom_subscription_approved' => 'Your Custom Subscription Request Has Been Approved',
        'custom_subscription_rejected' => 'Your Custom Subscription Request Has Been Rejected',
        'badge_earned' => '🎉 Congratulations! You earned a new badge!',
    ],

    // PIN Email
    'pin' => [
        'title' => 'Your PIN Code 🔢',
        'greeting' => 'Hello,',
        'intro' => 'Here is your personal PIN code to access your account at Rijbewijs Guru.',
        'your_pin' => 'Your PIN Code',
        'use_code' => 'Use this code to log in to your dashboard and access all your exams and practice materials.',
        'security_title' => '🔒 Security Tips:',
        'security_tips' => [
            'Never share your PIN code with anyone',
            'Store this code in a safe place',
            'If you suspect your PIN is compromised, contact our support team immediately',
        ],
    ],

    // Two-Factor Authentication Email
    'two_factor' => [
        'title' => 'Two-Factor Authentication 🔐',
        'intro' => 'We received a login attempt for your account <strong>:email</strong>. To complete your login, use the verification code below:',
        'your_code' => 'Your Verification Code',
        'valid_for' => 'This code is valid for :minutes minutes',
        'security_title' => '⚠️ Important Security Information:',
        'security_info' => [
            'This code expires in <strong>:minutes minutes</strong>',
            'Never share this code with anyone',
            'If you didn\'t request this login, secure your account immediately',
        ],
        'questions' => 'If you have any questions or concerns, please contact our support team at',
    ],

    // Forgot Password Verification Email
    'forgot_password' => [
        'title' => 'PIN Reset Verification 🔐',
        'intro' => 'You have submitted a request to reset your PIN code. To generate your new PIN, we must first verify your email address.',
        'instruction' => 'Click the button below to verify your email address and automatically receive a new PIN.',
        'button' => 'Verify & Generate New PIN',
        'important_title' => '⚠️ Important:',
        'important_points' => [
            'This verification link is valid for <strong>60 minutes</strong>',
            'After verification, you will automatically receive a new PIN code by email',
            'If you did not request a PIN reset, you can safely ignore this email',
            'Never share this link with anyone',
        ],
        'button_problem' => 'If you are having trouble with the button above, copy and paste this link into your browser:',
        'support' => 'Questions? Contact our support team at',
    ],

    // Invitation Reminder Email (to student)
    'invitation_reminder' => [
        'title' => "Don't forget your invitation! 🚗💨",
        'greeting' => 'Hello <strong>:name</strong>,',
        'intro' => 'You received an invitation from <strong>:partner</strong> 7 days ago to start with Rijbewijs Guru. Your invitation is still valid — accept it today!',
        'cta_title' => 'Haven\'t started yet?',
        'cta_text' => 'Through Rijbewijs Guru you can practice for your CBR theory exam and automatically share your progress with your driving school.',
        'button' => 'Accept invitation',
        'expires_note' => '⏳ Note: this invitation is only valid for a limited time. Accept it soon!',
        'questions' => 'Have questions? Contact <strong>:partner</strong> or email',
    ],

    // Invitation Reminder Email (to partner)
    'partner_invitation_reminder' => [
        'title' => 'Student reminded about invitation 📋',
        'greeting' => 'Hello <strong>:partner</strong>,',
        'intro' => 'We just sent a reminder to <strong>:student</strong> regarding their pending invitation for Rijbewijs Guru.',
        'details_title' => 'Details',
        'student_label' => 'Student',
        'invited_on_label' => 'Invited on',
        'expires_on_label' => 'Expires on',
        'status_label' => 'Status',
        'status_value' => 'Waiting for acceptance',
        'action_title' => 'What now?',
        'action_text' => 'If the student still does not accept the invitation, you can resend it from your dashboard to extend the expiration date.',
        'button' => 'View your students',
        'questions' => 'Have questions? Contact us at',
    ],

    // Invite Student Email
    'invite' => [
        'title' => 'You\'re invited! 🚗💨',
        'greeting' => 'Hello <strong>:name</strong>,',
        'intro' => 'Good news! <strong>:partner</strong> has invited you to start with Rijbewijs Guru. You can now practice for your CBR theory exam and share your progress with your driving school.',
        'ready_title' => 'Ready to start?',
        'ready_text' => 'Accept the invitation and start practicing right away. Your driving school can track your progress and guide you personally.',
        'button' => 'Accept invitation',
        'benefits_title' => 'What do you get with Rijbewijs Guru?',
        'benefits' => [
            'Practice with realistic CBR theory exam questions',
            'Receive personal feedback from our AI coach',
            'Track your progress and identify areas for improvement',
            'Automatically share your results with :partner',
            'Get personal guidance during your driving lessons',
        ],
        'tip' => '💡 Tip: By practicing regularly and sharing your results, :partner can better help you pass on your first try!',
        'questions' => 'Have questions? Contact <strong>:partner</strong> or email',
    ],

    // Welcome Email
    'welcome' => [
        'title' => 'Welcome to Rijbewijs Guru 🚗💨',
        'greeting' => 'Hello <strong>:name</strong>,',
        'intro' => 'Your order for <strong>:plan</strong> was successful! You can now log in to practice exams in preparation for your CBR theory exam.',
        'your_code' => 'Your Login Code',
        'access_info' => 'With this personal login code, you have access to your dashboard until <strong>:date</strong>, where you can practice exams and get coached by our unique AI.',
        'button' => 'Go to your dashboard',
        'what_now_title' => 'What can you do now?',
        'what_now' => [
            'Start practicing for your CBR theory exam right away',
            'Get personal feedback from our AI coach',
            'Track your progress and identify areas for improvement',
            'Practice with realistic exam questions',
        ],
        'tip' => '💡 Tip: Start with the basic exams to test your knowledge, then work your way up to the more difficult ones. Our AI coach will help you every step of the way!',
        'questions' => 'Have questions? Contact us at',
        'or_visit' => 'or visit our',
        'faq_page' => 'FAQ page',
    ],

    // Password Changed Email
    'password_changed' => [
        'title' => 'Password Changed ✓',
        'intro' => 'This is to confirm that the password for your account <strong>:email</strong> at Rijbewijs Guru has been successfully changed.',
        'success_title' => '✓ Your password has been successfully updated',
        'changed_on' => 'Changed on: <strong>:date (CET)</strong>',
        'what_this_means_title' => 'ℹ️ What does this mean?',
        'what_this_means' => [
            'If <strong>you</strong> made this change, no further action is needed',
            'You can now log in with your new password',
            'Your account is safe and up-to-date',
        ],
        'not_you_title' => '⚠️ Didn\'t do this yourself?',
        'not_you_text' => 'If you did <strong>not</strong> request this password change, please contact our support team <strong>immediately</strong> or reset your password again to secure your account.',
        'questions' => 'Questions or concerns? Contact us at',
        'or_visit' => 'or visit our',
        'faq_page' => 'FAQ page',
    ],

    // Exam Reminder Email
    'exam_reminder' => [
        'title' => 'Your Exam is Coming! 📚',
        'intro' => 'In just <strong style="color:#21AFE3;">:days days</strong>, it\'s time! On <strong>:date</strong> you will take your CBR theory exam. Here is an overview of your current progress and performance.',
        'success_rate_title' => 'Your Pass Probability',
        'based_on' => 'Based on :total practice exams',
        'exams_passed' => 'Exams Passed',
        'total_exams' => 'Total Practice Exams',
        'weak_categories_title' => '⚠️ Points of Attention',
        'focus_on' => 'Focus on these categories:',
        'performance_title' => '📊 Your Performance per Category',
        'correct' => 'correct',
        'tips_title' => '💡 Tips for the final days:',
        'tips' => [
            'Practice daily, but don\'t overdo it - your brain needs rest too',
            'Focus extra on your weak categories',
            'Take at least one full practice exam under exam conditions',
            'Get enough sleep the night before your exam',
            'Stay calm and confident - you\'re well prepared!',
        ],
        'button' => 'Continue practicing',
        'support' => 'Questions? Contact our support team at',
    ],

    // Student Slot Released Email
    'slot_released' => [
        'title' => 'Your access has ended',
        'greeting' => 'Hello <strong>:name</strong>,',
        'intro' => 'We want to let you know that <strong>:partner</strong> has ended your access to Rijbewijs Guru on <strong>:date</strong>.',
        'no_access' => 'You can no longer take practice exams offered through :partner. If you think this is a mistake, please contact your driving school.',
        'keep_practicing_title' => 'Want to keep practicing?',
        'keep_practicing_intro' => 'You can always get your own subscription to maintain access to all features of Rijbewijs Guru:',
        'features' => [
            'Unlimited practice with exam questions',
            'Personal AI coach feedback',
            'Progress reports and statistics',
            'Access to all categories and exams',
        ],
        'button' => 'View our plans',
        'tip' => '💡 Tip: With your own subscription, you\'ll always have access to your progress and can continue practicing at your own pace!',
        'questions' => 'Have questions? Contact <strong>:partner</strong> or email',
    ],

    // Common Email Elements
    'common' => [
        'support_email' => 'info@rijbewijsguru.nl',
        'from_name' => 'Rijbewijs Guru',
        'footer_text' => 'You are receiving this email because you have an account at Rijbewijs Guru.',
        'unsubscribe' => 'Unsubscribe from these emails',
    ],

    // Custom Subscription Request Submitted Email
    'custom_subscription_submitted' => [
        'title' => 'Custom Subscription Request Received ✅',
        'intro' => 'Thank you for requesting a custom B2B subscription with Rijbewijs Guru!',
        'request_reference' => 'Request Reference',
        'details' => 'We have received your request for <strong>:slots slots</strong> for <strong>:partner</strong>.',
        'review' => 'Our team will review your request as soon as possible and contact you via email.',
        'button' => 'Contact Us',
        'what_next_title' => 'What happens now?',
        'what_next' => [
            'Our team will review your request',
            'You will receive a confirmation with the price and details',
            'Once approved, you can get started right away',
        ],
        'tip' => '💡 Tip: Save your request reference (:code) for any future questions.',
    ],

    // Custom Subscription Request Received Email (Admin)
    'custom_subscription_received' => [
        'title' => 'New Custom Subscription Request 📋',
        'intro' => 'A new custom B2B subscription request has been received.',
        'request_code' => 'Request Code',
        'partner_name' => 'Partner Name',
        'kvk' => 'KVK Number',
        'email' => 'Email',
        'requested_slots' => 'Requested Slots',
        'notes' => 'Notes',
        'button' => 'View Request in Admin Panel',
        'footer' => 'Log in to the admin panel to review and approve this request.',
    ],

    // Custom Subscription Approved Email
    'custom_subscription_approved' => [
        'title' => 'Your Custom Subscription is Approved! 🎉',
        'intro' => 'Good news! Your custom B2B subscription request has been approved.',
        'request_code' => 'Request Code',
        'partner_name' => 'Partner Name',
        'approved_slots' => 'Approved Slots',
        'price' => 'Price',
        'details' => 'You can now go to the billing page to complete your payment and get started right away with your custom subscription.',
        'button' => 'Go to Billing Page',
        'next_steps_title' => 'Next Steps',
        'next_steps' => [
            'Click the button above to go to the billing page',
            'Complete your payment to activate your subscription',
            'Start managing your students right away',
        ],
        'note' => '💡 Note: Your subscription will only be activated after the payment is completed.',
    ],

    // Custom Subscription Rejected Email
    'custom_subscription_rejected' => [
        'title' => 'Your Custom Subscription Request Has Been Rejected',
        'intro' => 'Unfortunately, we are unable to approve your custom B2B subscription request at this time.',
        'request_code' => 'Request Code',
        'partner_name' => 'Partner Name',
        'rejection_reason' => 'Reason for rejection',
        'details' => 'If you have any questions about this decision or would like to discuss the situation, please feel free to contact us.',
        'button' => 'Contact Us',
        'contact_info_title' => 'Contact Information',
        'contact_info' => [
            'For questions or comments, you can contact us at:',
            'Email: support@rijbewijsguru.nl',
            'We are always ready to help you',
        ],
        'note' => '💡 You can always submit a new request if circumstances change.',
    ],

    'badge_earned' => [
        'title' => 'Congratulations! You earned a new badge!',
        'greeting' => 'Great job, :name!',
        'badge_name_label' => 'Badge Earned',
        'keep_going' => 'Keep up the great work and complete more exams to earn even more badges!',
        'view_badges' => 'View Your Badges',
        'tip_title' => 'Tip:',
        'tip_text' => 'Try completing exams in different categories to earn more badges and track your progress!',
        'support' => 'Questions? Contact us at',
    ],

];