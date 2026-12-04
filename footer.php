<?php
/**
 * Pie de página.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="lap-footer">
	<div class="lap-container lap-footer__grid">
		<div class="lap-footer__brand">
			<div class="lap-logo"><?php echo lp_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<p>Soluciones de impresión digital y publicidad exterior para empresas y emprendedores de Putumayo.</p>
		</div>
		<div>
			<h2 class="lap-footer__title">Navegación</h2>
			<?php lp_render_menu( has_nav_menu( 'footer' ) ? 'footer' : 'primary', 'lap-footer__list' ); ?>
		</div>
		<div>
			<h2 class="lap-footer__title">Contacto</h2>
			<ul class="lap-footer__list lap-footer__contact">
				<li>
					<span class="lap-footer__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 21s7-5.1 7-11a7 7 0 1 0-14 0c0 5.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
					</span>
					<span><?php echo esc_html( lp_opt( 'direccion' ) ); ?></span>
				</li>
				<li>
					<span class="lap-footer__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6.6 3h-2A1.6 1.6 0 0 0 3 4.6C3 13.1 10.9 21 19.4 21a1.6 1.6 0 0 0 1.6-1.6v-2a1.6 1.6 0 0 0-1.3-1.6l-2.7-.5a1.6 1.6 0 0 0-1.5.5l-1.2 1.2a13.5 13.5 0 0 1-4.8-4.8l1.2-1.2a1.6 1.6 0 0 0 .5-1.5l-.5-2.7A1.6 1.6 0 0 0 6.6 3z"/></svg>
					</span>
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', lp_opt( 'telefono' ) ) ); ?>"><?php echo esc_html( lp_opt( 'telefono' ) ); ?></a>
				</li>
				<li>
					<span class="lap-footer__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3 21l1.9-5.7A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.7 8.4c.2-.5.5-.5.7-.5h.5c.2 0 .4 0 .6.5l.7 1.6c.1.2 0 .4-.1.5l-.5.6c-.1.2-.2.3 0 .6.5.8 1.2 1.5 2 2 .3.2.4.1.6 0l.6-.7c.2-.2.3-.2.5-.1l1.5.7c.2.1.4.2.4.3 0 .2 0 1-.4 1.4-.4.4-1 .7-1.7.7-1 0-2.4-.4-4-1.8-1.6-1.6-2-2.9-2-3.9 0-.7.4-1.4.8-1.8z"/></svg>
					</span>
					<a href="<?php echo esc_url( lp_wa_link() ); ?>" target="_blank" rel="noopener">WhatsApp: <?php echo esc_html( lp_wa_pretty() ); ?></a>
				</li>
				<li>
					<span class="lap-footer__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
					</span>
					<a href="mailto:<?php echo esc_attr( lp_opt( 'correo' ) ); ?>"><?php echo esc_html( lp_opt( 'correo' ) ); ?></a>
				</li>
			</ul>
		</div>
	</div>
	<div class="lap-container lap-footer__bottom">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. Todos los derechos reservados.</span>
		<?php if ( function_exists( 'get_privacy_policy_url' ) && get_privacy_policy_url() ) : ?>
			<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Política de privacidad</a>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
