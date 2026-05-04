<?php
/**
 * Etusivu.
 */

get_header();
?>
<section class="hero" aria-label="Etusivun esittely">
    <h1><?php echo esc_html__('Tervetuloa satumetsään', 'satumetsa'); ?></h1>
    <p>
        <?php echo esc_html__('Tasta blogista loytyy lempeita iltasatuja, taianomaisia hahmoja ja hyvan mielen tarinoita kaikenikaisille lapsille.', 'satumetsa'); ?>
    </p>
    <a class="cta-link" href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/')); ?>">
        <?php echo esc_html__('Lue uusimmat sadut', 'satumetsa'); ?>
    </a>
</section>

<section>
    <?php
    $satumetsa_front_page_id = (int) get_option('page_on_front');
    if ($satumetsa_front_page_id > 0) :
        $satumetsa_front_page = get_post($satumetsa_front_page_id);
        if ($satumetsa_front_page instanceof WP_Post && $satumetsa_front_page->post_content !== '') :
            ?>
            <article class="page-card" id="post-<?php echo esc_attr($satumetsa_front_page_id); ?>">
                <h2><?php echo esc_html(get_the_title($satumetsa_front_page_id)); ?></h2>
                <?php echo wp_kses_post(apply_filters('the_content', $satumetsa_front_page->post_content)); ?>
            </article>
            <?php
        endif;
    endif;
    ?>

    <?php
    $satumetsa_latest = new WP_Query([
        'post_type'      => 'post',
        'posts_per_page' => 5,
    ]);

    if ($satumetsa_latest->have_posts()) :
        while ($satumetsa_latest->have_posts()) :
            $satumetsa_latest->the_post();
            ?>
            <article class="post-card" id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                <p class="post-meta">
                    <?php echo esc_html(get_the_date()); ?> | <?php the_category(', '); ?>
                </p>
                <?php the_excerpt(); ?>
                <a class="read-more" href="<?php the_permalink(); ?>"><?php echo esc_html__('Jatka satuun', 'satumetsa'); ?></a>
            </article>
            <?php
        endwhile;
        wp_reset_postdata();
    endif;
    ?>
</section>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
