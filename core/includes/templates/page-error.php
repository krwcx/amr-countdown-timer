<?php

if (!defined('ABSPATH')) exit;

?><article class="amr-admin-page-error amr-admin-page" data-amr-admin-page-id="error">
    <h1><?php esc_html_e('Oops, something went wrong', $this->textDomain); ?></h1>

    <p class="amr-admin-page-error-message">
        <?php esc_html_e('Unfortunately, there is no such page.', $this->textDomain); ?>
    </p>

    <a class="amr-admin-page-error-button amr-admin-button-large amr-admin-button-green amr-admin-button" href="#/widgets/" data-amr-admin-page="widgets"><?php esc_html_e('Back to Home', $this->textDomain); ?></a>
</article>