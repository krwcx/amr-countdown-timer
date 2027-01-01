<?php

if (!defined('ABSPATH')) exit;

?><header class="amr-admin-header">
    <div class="amr-admin-header-main">
        <div class="amr-admin-header-main-title"><?php echo esc_html($this->pluginName . ' Plugin'); ?></div>

        <a class="amr-admin-header-main-logo" href="<?php echo esc_url(admin_url('admin.php?page=' . $this->slug)); ?>" title="<?php echo esc_attr($this->pluginName . ' Plugin'); ?>">
            <img src="<?php echo esc_url(plugins_url('assets/img/logo.svg', $this->pluginFile)); ?>" width="48" height="48" alt="<?php echo esc_attr($this->pluginName . ' Plugin'); ?>">
        </a>

        <div class="amr-admin-header-main-version">
            <span class="amr-admin-tooltip-trigger">
                <span class="amr-admin-header-main-version-text"><?php /* translators: %s: version */ printf(esc_html__('Version %s', $this->textDomain), esc_html($this->version)); ?></span>
            </span>
        </div>
    </div>
</header>
