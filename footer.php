<?php
/**
 * Theme footer
 * Place in wp-content/themes/ambassador-theme/footer.php
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Footer background image URL (set via Customizer)
$footer_bg = get_theme_mod( 'ambassador_footer_bg', '' );
// Separator color (set via Customizer)
$sep_color = get_theme_mod( 'ambassador_footer_separator_color', '#ffffff' );
?>
<!-- decorative separator (color or small gradient) -->
<div class="footer-separator" aria-hidden="true" style="<?php echo 'background:' . esc_attr( $sep_color ) . ';'; ?>"></div>

<footer class="site-footer" role="contentinfo" <?php
    if ( $footer_bg ) {
        // Inline background-image for flexibility and to avoid extra CSS generation
        echo 'style="background-image: url(' . esc_url( $footer_bg ) . '); background-size: cover; background-position: center; background-repeat: no-repeat;"';
    }
?>>
  <div class="site-footer-overlay" aria-hidden="true"></div>
  <div class="container">
    <p>
      <?php
      // Allow editing via Customizer; fallback to default text.
      echo wp_kses_post( get_theme_mod(
        'ambassador_footer_text',
        '&copy; ' . date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . ' '
      ) );
      ?>
    </p>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>