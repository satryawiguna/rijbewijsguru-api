<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Messages
    |--------------------------------------------------------------------------
    |
    | De volgende taalregels worden gebruikt in de hele applicatie voor
    | verschillende berichten die we aan de gebruiker moeten tonen.
    |
    */

    // Authenticatie Berichten
    'auth' => [
        'logged_out' => 'Succesvol uitgelogd',
        'login_successful' => 'Inloggen geslaagd',
        'email_verified' => 'E-mailadres succesvol geverifieerd.',
        'email_already_verified' => 'E-mailadres is al geverifieerd.',
        'invalid_verification_link' => 'Ongeldige verificatielink.',
        'user_not_found' => 'Gebruiker niet gevonden.',
        'verification_email_sent' => 'Verificatiemail is verzonden. Controleer je e-mail om te verifiëren en een nieuwe pincode te genereren.',
        'password_reset_link_sent' => 'De link om je wachtwoord opnieuw in te stellen is naar je e-mailadres verzonden.',
        'password_reset_success' => 'Wachtwoord is succesvol opnieuw ingesteld.',
        'verification_code_sent' => 'Er is een verificatiecode naar je e-mailadres verzonden.',
        'validation_failed' => 'De ingevulde gegevens zijn onjuist',
        'login_initiation_error' => 'Er is een fout opgetreden bij het inloggen',
        'verification_error' => 'Er is een fout opgetreden tijdens de verificatie',
        'verification_failed' => 'Verificatie mislukt',
        'failed_to_create_subscription' => 'Aanmaken van abonnement mislukt: :error',
    ],

    // Gebruikersberichten
    'user' => [
        'not_found' => 'Gebruiker niet gevonden',
        'created' => 'Gebruiker succesvol aangemaakt',
        'updated' => 'Gebruiker succesvol bijgewerkt',
        'deleted' => 'Gebruiker succesvol verwijderd',
        'failed_to_create' => 'Aanmaken van gebruiker mislukt',
        'failed_to_update' => 'Bijwerken van gebruiker mislukt',
        'failed_to_delete' => 'Verwijderen van gebruiker mislukt',
        'cannot_delete_own_account' => 'Je kunt je eigen account niet verwijderen',
    ],

    // Categorieberichten
    'category' => [
        'not_found' => 'Categorie niet gevonden',
        'created' => 'Categorie succesvol aangemaakt',
        'updated' => 'Categorie succesvol bijgewerkt',
        'deleted' => 'Categorie succesvol verwijderd',
    ],

    // Examenberichten
    'exam' => [
        'not_found' => 'Examen niet gevonden',
        'created' => 'Examen succesvol aangemaakt',
        'updated' => 'Examen succesvol bijgewerkt',
        'deleted' => 'Examen succesvol verwijderd',
        'started' => 'Examen succesvol gestart',
        'finished' => 'Examen succesvol afgerond',
        'result_retrieved' => 'Examenresultaat succesvol opgehaald',
        'start_error' => 'Er is een fout opgetreden bij het starten van het examen: :error',
        'finish_error' => 'Er is een fout opgetreden bij het afronden van het examen: :error',
        'result_error' => 'Er is een fout opgetreden bij het ophalen van het examenresultaat: :error',
    ],

    // Oefeningenberichten
    'exercise' => [
        'started' => 'Oefening succesvol gestart',
        'start_error' => 'Er is een fout opgetreden bij het starten van de oefening: :error',
    ],

    // Antwoordberichten
    'answer' => [
        'submitted' => 'Antwoord succesvol ingediend',
        'retrieved' => 'Leerlingantwoord succesvol opgehaald',
        'submit_error' => 'Er is een fout opgetreden bij het indienen van het antwoord: :error',
        'retrieve_error' => 'Er is een fout opgetreden bij het ophalen van het leerlingantwoord: :error',
    ],

    // Planberichten
    'plan' => [
        'not_found' => 'Plan niet gevonden',
    ],

    // Abonnementsberichten
    'subscription' => [
        'retrieved' => 'Abonnement succesvol opgehaald',
        'subscriptions_retrieved' => 'Abonnementen succesvol opgehaald',
        'failed_to_retrieve' => 'Ophalen van abonnement mislukt',
        'failed_to_retrieve_subscriptions' => 'Ophalen van abonnementen mislukt',
        'not_found' => 'Abonnement niet gevonden',
        'already_status' => 'Abonnement is al :status',
        'cancellation_initiated' => 'Annulering van het abonnement is in gang gezet. De status wordt bijgewerkt via een webhook.',
        'failed_to_cancel' => 'Annuleren van abonnement mislukt',
        'no_stripe_subscription' => 'Kan abonnement niet annuleren: Geen actief Stripe-abonnement gevonden',
        'stripe_cancel_failed' => 'Annuleren van abonnement op Stripe mislukt',
        'no_active_subscription' => 'Geen actief abonnement gevonden. Sluit eerst een abonnement af.',
        'b2b_plan_required' => 'Alleen B2B-abonnees kunnen leerlingen uitnodigen. Upgrade je abonnement naar een B2B-abonnement.',
    ],

    // Factuurberichten
    'invoice' => [
        'not_found' => 'Factuur niet gevonden',
        'already_paid' => 'Factuur is al betaald',
        'payment_url_renewed' => 'Betalings-URL succesvol vernieuwd',
        'failed_to_renew_payment_url' => 'Vernieuwen van betalings-URL mislukt',
    ],

    // Betalingsberichten
    'payment' => [
        'intent_created' => 'Betalingsintentie succesvol aangemaakt',
        'failed_to_create_intent' => 'Aanmaken van betalingsintentie mislukt',
        'failed_to_get_details' => 'Ophalen van betalingsgegevens mislukt',
        'failed_to_check_status' => 'Controleren van betalingsstatus mislukt',
        'failed_to_get_history' => 'Ophalen van betalingsgeschiedenis mislukt',
    ],

    // Partner Student Berichten (Variabele naam blijft 'partner_student' voor de code)
    'partner_student' => [
        'invitation_sent' => 'Uitnodiging succesvol verzonden',
        'invitation_accepted' => 'Uitnodiging succesvol geaccepteerd',
        'invitation_not_found' => 'Uitnodiging niet gevonden.',
        'student_already_invited' => 'Deze leerling is al uitgenodigd of actief in je account.',
        'invitation_expired' => 'Deze uitnodiging is verlopen. Neem contact op met de partner voor een nieuwe uitnodiging.',
        'invitation_already_accepted' => 'Deze uitnodiging is al geaccepteerd.',
        'invitation_suspended' => 'Deze uitnodiging is opgeschort door de partner.',
        'partner_no_subscription' => 'Partner heeft geen actief abonnement. Neem contact op met de partner.',
        'no_available_slots' => 'Geen beschikbare leerlingplekken. De partner heeft de leerlingenlimiet bereikt. Neem contact op met de partner.',
        'no_slots_upgrade_needed' => 'Geen beschikbare leerlingplekken. Upgrade je abonnement of maak een bestaande leerlingplek vrij.',
        'slot_released' => 'Leerlingplek succesvol vrijgegeven',
        'slot_already_suspended' => 'Deze leerlingplek is al opgeschort.',
        'cannot_suspend_yet' => 'Kan deze leerling nog niet opschorten. Je moet nog :days dag(en) wachten voordat je deze leerling kunt opschorten.',
        'not_found' => 'Partner-leerling relatie niet gevonden.',
        'not_authorized_to_release' => 'Je bent niet bevoegd om deze leerlingplek vrij te geven.',
        'student_not_associated' => 'Leerling niet gevonden of niet gekoppeld aan deze partner.',
        'failed_to_send_invitation' => 'Verzenden van uitnodiging mislukt: :error',
        'failed_to_release_slot' => 'Vrijgeven van leerlingplek mislukt: :error',
        'failed_to_retrieve_performance' => 'Ophalen van leerlingprestaties mislukt: :error',
        'failed_to_accept_invitation' => 'Accepteren van uitnodiging mislukt: :error',
    ],

    // Profielberichten
    'profile' => [
        'updated' => 'Profiel succesvol bijgewerkt',
        'locale_updated' => 'Taal succesvol aangepast',
        'failed_to_update' => 'Bijwerken van profiel mislukt: :error',
        'failed_to_update_locale' => 'Aanpassen van taal mislukt: :error',
        'partner_profile_not_found' => 'Partnerprofiel niet gevonden. Maak eerst een profiel aan.',
    ],

    // Dashboard Berichten
    'dashboard' => [
        'failed_to_retrieve_statistics' => 'Ophalen van dashboardstatistieken mislukt: :error',
        'failed_to_retrieve_history' => 'Ophalen van partnergeschiedenis mislukt: :error',
        'progress_notification_updated' => 'Voortgangsmeldingsinstellingen succesvol bijgewerkt',
        'failed_to_update_progress_notification' => 'Bijwerken van voortgangsmeldingsinstellingen mislukt: :error',
    ],

    // Importberichten
    'import' => [
        'no_data_found' => 'Geen gegevens gevonden in het bestand of ongeldig formaat.',
        'success' => ':message succesvol geïmporteerd.',
        'failed' => 'Import mislukt. Controleer de fouten.',
        'error' => 'Import mislukt: :error',
        'template_not_found' => 'Sjabloonbestand niet gevonden. Neem contact op met de beheerder.',
        'image_uploaded' => 'Afbeelding succesvol geüpload.',
        'image_upload_failed' => 'Uploaden van afbeelding mislukt: :error',
    ],

    // Algemene Berichten
    'unauthorized' => 'Niet geautoriseerd',
    'validation_failed' => 'De ingevulde gegevens zijn onjuist',

];