<?php

if (!defined('ABSPATH')) exit;

?><article class="amr-admin-page-edit-widget amr-admin-page" data-amr-admin-page-id="edit-widget">
    <div class="amr-admin-page-heading">
        <a class="amr-admin-page-back-button" href="#/widgets/" data-amr-admin-page="widgets">
            <svg class="amr-admin-svg-arrow-back">
                <line x1="0.5" y1="4.5" x2="4.5" y2="0"></line>
                <line x1="0.5" y1="4.5" x2="4.5" y2="8.5"></line>
            </svg>
            <?php esc_html_e('Back to list', $this->textDomain); ?>
        </a>

        <h2 class="amr-admin-page-edit-widget-title-add"><?php esc_html_e('Create Widget', $this->textDomain); ?></h2>

        <h2 class="amr-admin-page-edit-widget-title-edit"><?php esc_html_e('Edit Widget', $this->textDomain); ?></h2>

        <div class="amr-admin-page-heading-subheading"><?php esc_html_e('Name your widget, adjust settings and save it. You will see the shortcode of your new widget in the widgets list. You can copy-paste it to the required place of your website.', $this->textDomain); ?></div>
    </div>

    <div class="amr-admin-divider"></div>

    <div class="amr-admin-page-edit-widget-form">
        <div class="amr-admin-page-edit-widget-form-field">
            <label>
                <span class="amr-admin-page-edit-widget-form-field-label"><?php esc_html_e('Widget name', $this->textDomain); ?></span>

                <input class="amr-admin-page-edit-widget-name-input" type="text" name="widgetName">
            </label>

            <div class="amr-admin-page-edit-widget-form-field-hint">
                <?php esc_html_e('Name your widget. The name will be displayed only in your admin panel.', $this->textDomain); ?>
            </div>
        </div>

        <div class="amr-admin-divider"></div>

        <div class="amr-admin-page-edit-widget-form-field">
            <div class="amr-admin-page-edit-widget-form-field-row">
                <div class="amr-admin-page-edit-widget-form-field-label"><?php esc_html_e('Adjust settings', $this->textDomain); ?></div>

                <div class="amr-admin-page-edit-widget-unsaved">
                    <span class="amr-admin-page-edit-widget-unsaved-label">Unsaved changes</span>
                    <div class="amr-admin-page-edit-widget-form-apply amr-admin-button-small amr-admin-button-green amr-admin-button"><?php esc_html_e('Save', $this->textDomain); ?></div>
                </div>
            </div>

            <div class="amr-admin-page-edit-widget-form-editor-clone"
                data-amr-admin-editor-settings="<?php echo htmlspecialchars(json_encode(apply_filters($this->getOptionName('editor_settings'), $this->editorSettings)), ENT_QUOTES, 'UTF-8'); ?>"
                data-amr-admin-editor-preferences="<?php echo htmlspecialchars(json_encode($this->editorPreferences), ENT_QUOTES, 'UTF-8'); ?>"
                data-amr-admin-editor-preview-url="<?php echo htmlspecialchars(json_encode($this->previewUrl), ENT_QUOTES, 'UTF-8'); ?>"
                <?php if (!empty($this->observerUrl)) { ?>
                    data-amr-admin-editor-observer-url="<?php echo htmlspecialchars(json_encode($this->observerUrl), ENT_QUOTES, 'UTF-8'); ?>"
                <?php } ?>
            ></div>
        </div>

        <div class="amr-admin-page-edit-widget-form-actions amr-admin-page-edit-widget-form-field">
            <div class="amr-admin-page-edit-widget-form-submit amr-admin-button-large amr-admin-button-green amr-admin-button"><?php esc_html_e('Save and Exit', $this->textDomain); ?></div>

            <div class="amr-admin-page-edit-widget-form-cancel amr-admin-button-large amr-admin-button-black amr-admin-button-border amr-admin-button"><?php esc_html_e('Cancel', $this->textDomain); ?></div>
        </div>
    </div>
</article>
