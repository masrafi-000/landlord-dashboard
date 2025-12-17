<?php
/**
 * Minimal Tenant Integrity footer — used instead of theme footer.
 * Calls wp_footer() then closes html tags.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
    </main> <!-- #ti-main -->
    <footer class="ti-minimal-footer" role="contentinfo" style="display:none;">
        <?php /* Minimal footer kept hidden; content is provided by dashboard templates */ ?>
    </footer>
    <?php wp_footer(); ?>
</div> <!-- .ti-root -->
</body>
</html>
