<?php

if (!defined('ABSPATH')) exit;

?><nav class="amr-admin-menu">
    <ul class="amr-admin-menu-list">
        <?php foreach ($this->menu as $menu_item) { ?>
            <?php if (!empty($menu_item['menu_title'])) {?>
                <li class="amr-admin-menu-list-item-<?php echo esc_attr($menu_item['id']); ?> amr-admin-menu-list-item">
                    <a href="#/<?php echo esc_attr($menu_item['id']); ?>/" data-amr-admin-page="<?php echo esc_attr($menu_item['id']); ?>"<?php echo !empty($menu_item['notification']) ? ' class="amr-admin-tooltip-trigger"' : ''?>>
                        <?php echo esc_html($menu_item['menu_title']); ?>

                        <?php if (!empty($menu_item['notification'])) {?>
                            <span class="amr-admin-menu-list-item-notification"></span>

                            <span class="amr-admin-tooltip-content">
                                <span class="amr-admin-tooltip-content-inner">
                                    <?php echo esc_html($menu_item['notification']); ?>
                                </span>
                            </span>
                        <?php } ?>
                    </a>
                </li>
            <?php } ?>
        <?php } ?>
    </ul>
</nav>   