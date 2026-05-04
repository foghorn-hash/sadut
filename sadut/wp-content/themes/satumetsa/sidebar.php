<?php
/**
 * Sivupalkki.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<aside aria-label="Sivupalkki">
    <?php if (is_active_sidebar('sidebar-1')) : ?>
        <?php dynamic_sidebar('sidebar-1'); ?>
    <?php else : ?>
        <section class="widget">
            <h2 class="widget-title"><?php echo esc_html__('Tietoa blogista', 'satumetsa'); ?></h2>
            <p><?php echo esc_html__('Tama on satublogi, josta loytyy iltasatuja ja lukuhetkia pienille seikkailijoille.', 'satumetsa'); ?></p>
        </section>
        <section class="widget">
            <h2 class="widget-title"><?php echo esc_html__('Vinkki vanhemmille', 'satumetsa'); ?></h2>
            <p><?php echo esc_html__('Lue satu rauhalliseen tahtiin ja anna lapsen valita seuraava tarina.', 'satumetsa'); ?></p>
        </section>
    <?php endif; ?>
</aside>
