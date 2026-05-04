<?php
/**
 * Oletussivupohja.
 */

get_header();
?>
<section>
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article class="post-card" id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                <p class="post-meta"><?php echo esc_html(get_the_date()); ?> | <?php the_author(); ?></p>
                <?php the_excerpt(); ?>
                <a class="read-more" href="<?php the_permalink(); ?>"><?php echo esc_html__('Jatka lukemista', 'satumetsa'); ?></a>
            </article>
        <?php endwhile; ?>

        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <article class="page-card">
            <h1><?php echo esc_html__('Satuja ei loytynyt', 'satumetsa'); ?></h1>
            <p><?php echo esc_html__('Julkaise ensimmainen satukertomus ja se ilmestyy tahan.', 'satumetsa'); ?></p>
        </article>
    <?php endif; ?>
</section>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
