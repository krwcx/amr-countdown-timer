<?php

if (!defined('ABSPATH')) exit;

?><article class="amr-admin-page-welcome amr-admin-page" data-amr-admin-page-id="welcome">
    <h1><?php /* translators: %s: Plugin Name */ printf(esc_html__('Welcome to %s', $this->textDomain), $this->pluginName); ?></h1>

    <p class="amr-admin-page-welcome-subheading">
        <?php echo esc_html($this->description); ?><br>
        <strong><?php esc_html_e('Let’s create your first widget!', $this->textDomain); ?></strong>
    </p>

    <a class="amr-admin-page-welcome-button amr-admin-button-large amr-admin-button-green amr-admin-button" href="#/add-widget/" data-amr-admin-page="add-widget"><?php esc_html_e('Create widget', $this->textDomain); ?></a>
</article>