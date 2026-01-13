<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="site-header">
  <div class="container header-inner">
    <div class="branding">
      <?php
        // Show custom logo if set, otherwise site title/subtitle
        if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) {
            // Wrap in a centered container
            echo '<div class="logo-wrap">';
            the_custom_logo();
            echo '</div>';
        } else {
      ?>
        <div class="site-title-wrap">
          <h1 class="site-title"><?php bloginfo( 'name' ); ?></h1>
          <div class="site-subtitle"><?php bloginfo( 'description' ); ?></div>
        </div>
      <?php } ?>
    </div>

    <?php
    // Primary nav (optional) — render below the logo, centered
    if ( has_nav_menu( 'primary' ) ) {
        wp_nav_menu( array(
            'theme_location'  => 'primary',
            'container'       => 'nav',
            'container_class' => 'primary-nav',
            'menu_class'      => 'primary-menu',
            'fallback_cb'     => false,
        ) );
    }
    ?>
  </div>
</header>