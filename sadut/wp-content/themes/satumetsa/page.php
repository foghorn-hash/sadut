<?php
/**
 * Sivut (Page).
 */

get_header();
?>
<section>
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article class="page-card" id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h1><?php the_title(); ?></h1>
                <?php if (has_post_thumbnail()) : ?>
                    <p><?php the_post_thumbnail('large'); ?></p>
                <?php endif; ?>
                <?php the_content(); ?>
            </article>
            <?php comments_template(); ?>
        <?php endwhile; ?>
    <?php else : ?>
        <article class="page-card">
            <h1><?php echo esc_html__('Sivua ei loytynyt', 'satumetsa'); ?></h1>
            <p><?php echo esc_html__('Pyydettya sivua ei voitu nayttaa.', 'satumetsa'); ?></p>
        </article>
    <?php endif; ?>
</section>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
