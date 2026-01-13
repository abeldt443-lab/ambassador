<?php get_header(); ?>
<main class="site-main">
  <div class="container">
      <article class="shop-full">
          <h1><?php the_title(); ?></h1>
          <div class="shop-desc"><?php the_content(); ?></div>
          <?php $phone = get_post_meta( get_the_ID(), '_shop_phone', true ); ?>
          <?php if ( $phone ): ?>
              <p>Phone: <a href="tel:<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $phone ); ?></a></p>
          <?php endif; ?>
          <p><a href="<?php echo esc_url( get_post_type_archive_link( 'shop' ) ); ?>">Back to shops</a></p>
      </article>
  </div>
</main>
<?php get_footer(); ?>