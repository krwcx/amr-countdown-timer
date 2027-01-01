<?php

if (!defined('ABSPATH')) exit;

?><article class="amr-admin-page-preferences amr-admin-page" data-amr-admin-page-id="preferences">
	<div class="amr-admin-page-heading">
		<h2><?php esc_html_e('Preferences', $this->textDomain); ?></h2>

		<div class="amr-admin-page-heading-subheading">
			<?php esc_html_e('These settings will be applied to each widget of the plugin.', $this->textDomain); ?>
		</div>
    </div>

    <div class="amr-admin-divider"></div>

	<div class="amr-admin-page-preferences-form" data-nonce="<?php echo wp_create_nonce($this->getOptionName('update_preferences_nonce')); ?>">
        <div class="amr-admin-page-preferences-option-css amr-admin-page-preferences-option">
            <div class="amr-admin-page-preferences-option-info">
                <h4 class="amr-admin-page-preferences-option-info-name">
                    <?php esc_html_e('Custom CSS', $this->textDomain); ?>
                </h4>

                <div class="amr-admin-caption">
                    <?php esc_html_e('Here you can set the plugin\'s custom styles. The code will be added to each page with the widget.', $this->textDomain); ?>
                </div>
            </div>

            <div class="amr-admin-page-preferences-option-input-container">
                <div class="amr-admin-page-preferences-option-editor">
                    <div class="amr-admin-page-preferences-option-editor-code" id="amrPreferencesSnippetCSS"><?php echo htmlspecialchars($preferences_custom_css)?></div>
                </div>

                <div class="amr-admin-page-preferences-option-save-container">
                    <a href="#" class="amr-admin-page-preferences-option-css-save amr-admin-page-preferences-option-save amr-admin-button-green amr-admin-button">
                        <span class="amr-admin-page-preferences-option-save-label"><?php esc_html_e('Save', $this->textDomain); ?></span>

                        <span class="amr-admin-page-preferences-option-save-loader"></span>
                    </a>

                    <span class="amr-admin-page-preferences-option-save-success">
                        <span class="amr-admin-icon-check-green-small amr-admin-icon"></span><span class="amr-admin-page-preferences-option-save-success-label"><?php esc_html_e('Done!', $this->textDomain); ?></span>
                    </span>

                    <span class="amr-admin-page-preferences-option-save-error"></span>
                </div>
            </div>
        </div>

        <div class="amr-admin-divider"></div>

        <div class="amr-admin-page-preferences-option-js amr-admin-page-preferences-option">
            <div class="amr-admin-page-preferences-option-info">
                <h4 class="amr-admin-page-preferences-option-info-name">
                    <?php esc_html_e('Custom JavaScript', $this->textDomain); ?>
                </h4>

                <div class="amr-admin-caption">
                    <?php esc_html_e('Here you can set the plugin\'s custom javascript code. The code will be added to each page with the widget.', $this->textDomain); ?>
                </div>
            </div>
            
            <div class="amr-admin-page-preferences-option-input-container">
                <div class="amr-admin-page-preferences-option-editor">
                    <div class="amr-admin-page-preferences-option-editor-code" id="amrPreferencesSnippetJS"><?php echo htmlspecialchars($preferences_custom_js) ?></div>
                </div>

                <div class="amr-admin-page-preferences-option-save-container">
                    <a href="#" class="amr-admin-page-preferences-option-js-save amr-admin-page-preferences-option-save amr-admin-button-green amr-admin-button">
                        <span class="amr-admin-page-preferences-option-save-label"><?php esc_html_e('Save', $this->textDomain); ?></span>

                        <span class="amr-admin-page-preferences-option-save-loader"></span>
                    </a>

                    <span class="amr-admin-page-preferences-option-save-success">
                        <span class="amr-admin-icon-check-green-small amr-admin-icon"></span><span class="amr-admin-page-preferences-option-save-success-label"><?php esc_html_e('Done!', $this->textDomain); ?></span>
                    </span>

                    <span class="amr-admin-page-preferences-option-save-error"></span>
                </div>
            </div>
        </div>

        <?php if(current_user_can('manage_options')) { ?>
            <div class="amr-admin-divider"></div>

            <div class="amr-admin-page-preferences-option-roles amr-admin-page-preferences-option">
                <div class="amr-admin-page-preferences-option-info">
                    <h4 class="amr-admin-page-preferences-option-info-name">
                        <?php esc_html_e('Who can access the plugin', $this->textDomain); ?>
                    </h4>

                    <div class="amr-admin-caption">
                        <?php esc_html_e('Here you can set the minimal permissions role that can access the plugin.', $this->textDomain); ?>
                    </div>
                </div>
                
                <div class="amr-admin-page-preferences-option-input-container">
                    <div class="amr-admin-page-preferences-option-input-select-container">
                        <select class="amr-admin-page-preferences-option-input-select" name="preferences_access_role">
                            <option value="admin" <?php echo ($preferences_access_role === 'admin') ? 'selected' : ''?>><?php esc_html_e('Admin', $this->textDomain); ?></option>
                            <option value="editor" <?php echo ($preferences_access_role === 'editor') ? 'selected' : ''?>><?php esc_html_e('Editor', $this->textDomain); ?></option>
                            <option value="author" <?php echo ($preferences_access_role === 'author') ? 'selected' : ''?>><?php esc_html_e('Author', $this->textDomain); ?></option>
                        </select>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</article>