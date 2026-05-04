<?php
/**
 * Yksittainen kirjoitus.
 */

get_header();
?>
<section>
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article class="page-card" id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h1><?php the_title(); ?></h1>
                <p class="post-meta"><?php echo esc_html(get_the_date()); ?> | <?php the_author(); ?></p>
                <?php if (has_post_thumbnail()) : ?>
                    <p><?php the_post_thumbnail('large'); ?></p>
                <?php endif; ?>
                <?php the_content(); ?>
            </article>
            <?php comments_template(); ?>
        <?php endwhile; ?>
    <?php endif; ?>
</section>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
