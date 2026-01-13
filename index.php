<?php get_header(); ?>
<main class="site-main">
  <div class="container">
      <?php
      // Prefer a user-managed WordPress menu (Floor Menu) for home page links.
      if ( has_nav_menu( 'floor_menu' ) ) {
          // Output the menu with the same styling class used previously
          wp_nav_menu( array(
              'theme_location' => 'floor_menu',
              'container'      => 'div',
              'container_class'=> 'floor-tabs',
              'menu_class'     => 'floor-tabs-list',
              'depth'          => 1,
          ) );
      } elseif ( shortcode_exists( 'ambassador_mall' ) ) {
          // Fallback to plugin shortcode if no menu is assigned
          echo do_shortcode( '[ambassador_mall]' );
      } else {
          // Final fallback: list floor taxonomy terms
          $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
          if ( ! empty( $terms ) ) {
              echo '<div class="floor-tabs">';
              foreach ( $terms as $t ) {
                  echo '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
              }
              echo '</div>';
          }
      }

      if ( is_home() || is_front_page() ) {
          echo '<h2>Welcome to Ambassador Shopping Mall</h2>';
          echo '<p>Use the tabs above to explore shops by floor.</p>';
      }
      ?>
  </div>
</main>
<?php get_footer(); ?>