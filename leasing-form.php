/**
 * Plugin Name: Lighthouse Leasing Forms
 * Description: Simple POST-based leasing forms (DE + FR + IT), no AJAX. Shortcodes: [leasing_form_de], [leasing_form_fr], [leasing_form_it]
 * Version: 1.3.8
 * Requires at least: 5.2
 * Requires PHP: 7.2
 * Author: Freelancer Habib
 * Author URI: http://freelancer.com/u/csehabiburr183
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * SETTINGS PAGE
 */
add_action('admin_menu', function () {
    add_options_page(
        'Lighthouse Leasing Forms',
        'Lighthouse Forms',
        'manage_options',
        'lighthouse-leasing-forms',
        'llf_render_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('llf_options_group', 'llf_to_email');
    register_setting('llf_options_group', 'llf_success_de');
    register_setting('llf_options_group', 'llf_success_fr');
    register_setting('llf_options_group', 'llf_success_it');
});

function llf_render_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $default_to   = 'aa@lighthouse.zuerich,hirehabibur@gmail.com';
    $default_s_de = 'Ihr Formular wurde erfolgreich übermittelt.';
    $default_s_fr = 'Votre formulaire a été soumis avec succès.';
    $default_s_it = 'Il modulo è stato inviato con successo.';
    ?>
    <div class="wrap">
        <h1>Lighthouse Leasing Forms</h1>
        <form method="post" action="options.php">
            <?php settings_fields('llf_options_group'); ?>
            <?php do_settings_sections('llf_options_group'); ?>

            <table class="form-table">
                <tr valign="top">
                    <th scope="row">To Email Address(es)</th>
                    <td>
                        <input type="text" name="llf_to_email"
                               value="<?php echo esc_attr(get_option('llf_to_email', $default_to)); ?>"
                               class="regular-text" />
                        <p class="description">Comma separated. Example:
                            aa@lighthouse.zuerich, hirehabibur@gmail.com</p>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Success message (German)</th>
                    <td>
                        <input type="text" name="llf_success_de"
                               value="<?php echo esc_attr(get_option('llf_success_de', $default_s_de)); ?>"
                               class="regular-text" />
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Success message (French)</th>
                    <td>
                        <input type="text" name="llf_success_fr"
                               value="<?php echo esc_attr(get_option('llf_success_fr', $default_s_fr)); ?>"
                               class="regular-text" />
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Success message (Italian)</th>
                    <td>
                        <input type="text" name="llf_success_it"
                               value="<?php echo esc_attr(get_option('llf_success_it', $default_s_it)); ?>"
                               class="regular-text" />
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/**
 * FRONTEND CSS (your styles)
 */
add_action('wp_head', function () {
    ?>
    <style>
        /* ---- FORM FIELD SPACING ---- */
        .llf-form-wrapper .elementor-field-group {
            margin-bottom: 20px !important;
        }
		
		@media(min-width:768px){
			.llf-form-wrapper .fn {
			padding-right: 10px !important;
		}
		.llf-form-wrapper .ln {
			padding-left: 10px !important;
		}
		}
		
		/* Input Field */
		.llf-form-wrapper input{
			border-radius: 0 !important;
			border: 2px solid #69727dc2 !important;
		}

        /* ---- BUTTON NORMAL ---- */
        .llf-form-wrapper .elementor-button {
            background: #ffffff !important;
            border: 2px solid #000000 !important;
            color: #000000 !important;
            font-family: 'Montserrat', sans-serif !important;
            font-weight: 700 !important;
            padding: 12px 28px !important;
            border-radius: 6px !important;
            transition: all 0.25s ease !important;
        }

        /* ---- BUTTON HOVER ---- */
        .llf-form-wrapper .elementor-button:hover {
            background: #000000 !important;
            color: #ffffff !important;
            border-color: #000000 !important;
        }

        /* ---- BUTTON WRAPPER ---- */
        .llf-form-wrapper .e-form__buttons {
            display: flex;
            justify-content: flex-start;
        }

        /* ---- FORM LABEL STYLE (TITLE ABOVE INPUT) ---- */
        .llf-form-wrapper .elementor-field-label {
            font-family: 'Montserrat', sans-serif !important;
            font-weight: 700 !important;
            font-size: 18px !important;
            color: #000000 !important;
            margin-bottom: 6px !important;
            display: block;
        }

        /* Success message style */
        .llf-success-message {
            margin-top: 7px;
            font-size: 14px;
            color: #008000;
            display: flex;
            align-items: center;
        }

        .llf-success-message::before {
            content: "✓";
            margin-right: 6px;
            font-weight: 700;
        }
    </style>
    <?php
});

/**
 * CORE: handle form submit + render
 */
function llf_handle_and_render_form(string $lang): string
{
    $allowed_langs = ['de', 'fr', 'it'];
    if (!in_array($lang, $allowed_langs, true)) {
        $lang = 'de';
    }

    // labels per language (used in form AND e-mail)
    $labels = [
        'de' => [
            'first'  => 'Vorname',
            'last'   => 'Nachname',
            'email'  => 'E-Mail',
            'phone'  => 'Handynummer',
            'button' => 'Anfrage absenden',
        ],
        'fr' => [
            'first'  => 'Prénom',
            'last'   => 'Nom de famille',
            'email'  => 'E-Mail',
            'phone'  => 'numéro de portable',
            'button' => 'Envoyer une demande',
        ],
        'it' => [
            'first'  => 'Nome',
            'last'   => 'Cognome',
            'email'  => 'E-mail',
            'phone'  => 'Numero di cellulare',
            'button' => 'Invia richiesta',
        ],
    ];

    $option_to   = get_option('llf_to_email', 'aa@lighthouse.zuerich,hirehabibur@gmail.com');
    $option_s_de = get_option('llf_success_de', 'Ihr Formular wurde erfolgreich übermittelt.');
    $option_s_fr = get_option('llf_success_fr', 'Votre formulaire a été soumis avec succès.');
    $option_s_it = get_option('llf_success_it', 'Il modulo è stato inviato con successo.');

    $success_texts = [
        'de' => $option_s_de,
        'fr' => $option_s_fr,
        'it' => $option_s_it,
    ];

    $success = false;

    // handle POST (non-AJAX)
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['llf_form_lang'], $_POST['llf_form_nonce'])
        && $_POST['llf_form_lang'] === $lang
        && wp_verify_nonce($_POST['llf_form_nonce'], 'llf_form_' . $lang)
    ) {
        $first = sanitize_text_field($_POST['llf_first_name'] ?? '');
        $last  = sanitize_text_field($_POST['llf_last_name'] ?? '');
        $email = sanitize_text_field($_POST['llf_email'] ?? '');
        $phone = sanitize_text_field($_POST['llf_phone'] ?? '');

        $to_emails = array_filter(array_map('trim', explode(',', $option_to)));

        $subject = 'New message from Auto Leasing von Lighthouse AG';

        $headers   = [];
        $headers[] = 'From: Lighthouse AG <email@leasingohnebank.ch>';
        if (!empty($email) && is_email($email)) {
            $headers[] = 'Reply-To: ' . $email;
        }

        $labels_lang = $labels[$lang];

        // email body in language labels
        $body  = "Neue Leasinganfrage ({$lang})\n\n";
        $body .= $labels_lang['first'] . ': ' . $first . "\n";
        $body .= $labels_lang['last']  . ': ' . $last  . "\n";
        $body .= $labels_lang['email'] . ': ' . $email . "\n";
        $body .= $labels_lang['phone'] . ': ' . $phone . "\n";

        if (!empty($to_emails)) {
            wp_mail($to_emails, $subject, $body, $headers);
        }

        $success = true;
    }

    $labels_lang     = $labels[$lang];
    $success_message = $success_texts[$lang];

    ob_start();
    ?>

    <div class="llf-form-wrapper">
        <form class="elementor-form" method="post" action="">
            <input type="hidden" name="llf_form_lang" value="<?php echo esc_attr($lang); ?>">
            <input type="hidden" name="llf_form_nonce"
                   value="<?php echo esc_attr(wp_create_nonce('llf_form_' . $lang)); ?>">

            <div class="elementor-form-fields-wrapper elementor-labels-above">

                <div class="elementor-field-group elementor-column elementor-col-50 fn">
                    <label class="elementor-field-label">
                        <?php echo esc_html($labels_lang['first']); ?> <span style="color:red">*</span>
                    </label>
                    <input type="text"
                           name="llf_first_name"
                           class="elementor-field elementor-size-lg elementor-field-textual"
                           placeholder="<?php echo esc_attr($labels_lang['first']); ?>"
                           required>
                </div>

                <div class="elementor-field-group elementor-column elementor-col-50 ln">
                    <label class="elementor-field-label">
                        <?php echo esc_html($labels_lang['last']); ?> <span style="color:red">*</span>
                    </label>
                    <input type="text"
                           name="llf_last_name"
                           class="elementor-field elementor-size-lg elementor-field-textual"
                           placeholder="<?php echo esc_attr($labels_lang['last']); ?>"
                           required>
                </div>

                <div class="elementor-field-group elementor-column elementor-col-100">
                    <label class="elementor-field-label">
                        <?php echo esc_html($labels_lang['email']); ?> <span style="color:red">*</span>
                    </label>
                    <input type="email"
                           name="llf_email"
                           class="elementor-field elementor-size-lg elementor-field-textual"
                           placeholder="<?php echo esc_attr($labels_lang['email']); ?>"
                           required>
                </div>

                <div class="elementor-field-group elementor-column elementor-col-100">
                    <label class="elementor-field-label">
                        <?php echo esc_html($labels_lang['phone']); ?>
                    </label>
                    <input type="text"
                           name="llf_phone"
                           class="elementor-field elementor-size-lg elementor-field-textual"
                           placeholder="<?php echo esc_attr($labels_lang['phone']); ?>">
                </div>

                <div class="elementor-field-group elementor-column elementor-col-100 e-form__buttons">
                    <button class="elementor-button elementor-size-lg" type="submit">
                        <span class="elementor-button-content-wrapper">
                            <span class="elementor-button-text">
                                <?php echo esc_html($labels_lang['button']); ?>
                            </span>
                        </span>
                    </button>
                </div>
            </div>
        </form>

        <?php if ($success): ?>
            <div class="llf-success-message">
                <?php echo esc_html($success_message); ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Shortcodes
 */
add_shortcode('leasing_form_de', function () {
    return llf_handle_and_render_form('de');
});

add_shortcode('leasing_form_fr', function () {
    return llf_handle_and_render_form('fr');
});

add_shortcode('leasing_form_it', function () {
    return llf_handle_and_render_form('it');
});
