<?php
/**
 * Footer.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
</main>
<footer class="site-footer">
    <div class="site-wrap">
        <?php
        $satumetsa_privacy_url = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
        $satumetsa_business_id = trim((string) get_theme_mod('satumetsa_footer_business_id', ''));
        $satumetsa_vat_registered = trim((string) get_theme_mod('satumetsa_footer_vat_registered', ''));
        $satumetsa_copyright_text = trim((string) get_theme_mod('satumetsa_footer_copyright_text', '(c) i4ware Software. Kaikki oikeudet pidetaan.'));

        if (!$satumetsa_privacy_url) {
            $satumetsa_privacy_page = get_page_by_path('tietosuojaseloste');

            if (!$satumetsa_privacy_page instanceof WP_Post) {
                $satumetsa_privacy_page = get_page_by_path('tietosuoja');
            }

            if ($satumetsa_privacy_page instanceof WP_Post) {
                $satumetsa_privacy_url = get_permalink($satumetsa_privacy_page);
            }
        }
        ?>
        <p class="site-footer-meta">
            <?php echo esc_html__('Satumetsa', 'satumetsa'); ?>
            <span aria-hidden="true">|</span>
            <?php echo esc_html__('Tarinoita iltasatuhetkiin.', 'satumetsa'); ?>
        </p>
        <?php if ($satumetsa_privacy_url) : ?>
            <p class="site-footer-links">
                <a href="<?php echo esc_url($satumetsa_privacy_url); ?>">
                    <?php echo esc_html__('Tietosuojaseloste', 'satumetsa'); ?>
                </a>
            </p>
        <?php endif; ?>
        <?php if ($satumetsa_business_id || $satumetsa_vat_registered) : ?>
            <p class="site-footer-business-meta">
                <?php if ($satumetsa_business_id) : ?>
                    <span><?php echo esc_html__('Y-tunnus:', 'satumetsa'); ?> <?php echo esc_html($satumetsa_business_id); ?></span>
                <?php endif; ?>

                <?php if ($satumetsa_business_id && $satumetsa_vat_registered) : ?>
                    <span aria-hidden="true">|</span>
                <?php endif; ?>

                <?php if ($satumetsa_vat_registered) : ?>
                    <span><?php echo esc_html__('ALV rek.:', 'satumetsa'); ?> <?php echo esc_html($satumetsa_vat_registered); ?></span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ($satumetsa_copyright_text) : ?>
            <p class="site-footer-copyright">
                <?php echo esc_html($satumetsa_copyright_text); ?>
            </p>
        <?php endif; ?>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
