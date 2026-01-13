<?php get_header(); ?>
<main class="site-main">
  <div class="container">
      <h2><?php single_term_title(); ?></h2>
      <?php
      $term = get_queried_object();
      $args = array(
          'post_type' => 'shop',
          'tax_query' => array(
              array(
                  'taxonomy' => 'floor',
                  'field' => 'term_id',
                  'terms' => $term->term_id,
              ),
          ),
          'posts_per_page' => -1,
          'post_status' => 'publish',
      );
      $q = new WP_Query( $args );
      if ( $q->have_posts() ) {
          echo '<div class="shop-grid">';
          while ( $q->have_posts() ) {
              $q->the_post();
              $phone = get_post_meta( get_the_ID(), '_shop_phone', true );
              $phone_html = $phone ? '<a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a>' : '';

              // Get featured image (shop logo) robustly
              $thumb_id = get_post_thumbnail_id( get_the_ID() );
              $thumb = '';
              if ( $thumb_id ) {
                  $thumb = wp_get_attachment_image( $thumb_id, array(96,96), false, array( 'class' => 'shop-logo' ) );
              }
              ?>
              <article class="shop-card">
                  <?php if ( $thumb ): ?>
                      <div class="shop-logo"><?php echo $thumb; ?></div>
                  <?php endif; ?>

                  <div class="shop-content">
                      <h3 class="shop-name"><?php the_title(); ?></h3>
                      <div class="shop-desc"><?php the_excerpt(); ?></div>
                      <?php if ( $phone_html ): ?>
                          <div class="shop-phone"><?php echo $phone_html; ?></div>
                      <?php endif; ?>
                  </div>
              </article>
              <?php
          }
          echo '</div>';
          wp_reset_postdata();
      } else {
          echo '<p>No shops found on this floor.</p>';
      }
      ?>
  </div>
</main>
<?php get_footer(); ?>